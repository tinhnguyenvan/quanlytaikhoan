<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Item;
use App\Models\Share;
use App\Models\User;
use App\Support\Email;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class VaultTest extends TestCase
{
    use RefreshDatabase;

    private const OWNER = 'chu.vidu@gmail.com';

    private const GUEST = 'linh.vidu@gmail.com';

    private function user(string $email): User
    {
        return User::create(['email' => $email, 'email_key' => Email::key($email), 'name' => $email]);
    }

    private function item(array $fields = ['ip' => '203.0.113.1', 'pass' => 'mat-khau-that'], string $type = 'vps'): Item
    {
        $company = Company::firstOrCreate(['name' => 'An Phát']);
        $item = (new Item(['company_id' => $company->id, 'type' => $type, 'name' => 'Web']))->fillFields($fields);
        $item->save();

        return $item;
    }

    private function share(Item $item, string $email = self::GUEST): void
    {
        Share::create(['item_id' => $item->id, 'email' => $email, 'email_key' => Email::key($email)]);
    }

    private function unlocked(User $user): static
    {
        return $this->actingAs($user)->withSession(['unlocked_until' => now()->addMinutes(5)->getTimestamp()]);
    }

    private function google(string $email, bool $verified = true, string $id = '1'): void
    {
        Socialite::fake('google', (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'name' => 'Tên', 'email' => $email]));
    }

    public function test_google_login_lets_in_only_owner_and_shared_gmail(): void
    {
        $this->google('nguoila@gmail.com');
        $this->get('/auth/google/callback')->assertRedirect('/')->assertSessionHas('login_error');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->google(self::OWNER, verified: false);
        $this->get('/auth/google/callback')->assertSessionHas('login_error');
        $this->assertGuest();

        $this->share($this->item());
        $this->google('LinhViDu@gmail.com', id: '2'); // Gmail bỏ qua dấu chấm và chữ hoa
        $this->get('/auth/google/callback');
        $this->assertAuthenticated();
    }

    public function test_owner_login_and_google_account_is_pinned(): void
    {
        $this->google(self::OWNER);
        $this->get('/auth/google/callback');
        $this->assertAuthenticated();
        $this->post('/logout')->assertNoContent();
        $this->assertGuest();

        $this->google(self::OWNER, id: '999');
        $this->get('/auth/google/callback')->assertSessionHas('login_error');
        $this->assertGuest();
    }

    public function test_everything_needs_login(): void
    {
        $this->getJson('/data')->assertUnauthorized();
        $this->getJson('/data/items/1/secrets')->assertUnauthorized();
        $this->get('/data')->assertStatus(401);
        $this->get('/')->assertOk()->assertHeader('Content-Security-Policy');
    }

    public function test_secrets_are_encrypted_and_never_in_the_list(): void
    {
        $item = $this->item();
        $raw = DB::table('items')->first();
        $this->assertStringNotContainsString('mat-khau-that', json_encode($raw));

        $this->actingAs($this->user(self::OWNER))->getJson('/data')->assertOk()
            ->assertJsonPath('items.0.v.ip', '203.0.113.1')->assertJsonPath('items.0.has_secret', true)
            ->assertDontSee('mat-khau-that');
        $this->getJson("/data/items/{$item->id}/secrets")->assertStatus(423);
    }

    public function test_pin_opens_secrets_then_expires(): void
    {
        $item = $this->item();
        $this->actingAs($this->user(self::OWNER));
        $this->postJson('/data/pin', ['pin' => '1234'])->assertUnprocessable();
        $this->postJson('/data/pin', ['pin' => '7777'])->assertUnprocessable();
        $this->postJson('/data/pin', ['pin' => '4826'])->assertOk();
        $this->postJson('/data/lock')->assertNoContent();
        $this->getJson("/data/items/{$item->id}/secrets")->assertStatus(423);
        $this->postJson('/data/unlock', ['pin' => '4826'])->assertOk();
        $this->getJson("/data/items/{$item->id}/secrets")->assertOk()->assertExactJson(['pass' => 'mat-khau-that']);
        $this->travel(6)->minutes();
        $this->getJson("/data/items/{$item->id}/secrets")->assertStatus(423);
    }

    public function test_wrong_pin_locks_out_even_for_the_right_pin(): void
    {
        $this->actingAs($user = $this->user(self::OWNER));
        $this->postJson('/data/pin', ['pin' => '4826'])->assertOk();
        $this->postJson('/data/lock');

        foreach (range(1, 5) as $n) {
            $this->postJson('/data/unlock', ['pin' => '0001'])->assertUnprocessable();
        }
        $this->postJson('/data/unlock', ['pin' => '4826'])->assertUnprocessable()->assertSee('15 ph');
        $this->travel(16)->minutes();
        foreach (range(1, 5) as $n) {
            $this->postJson('/data/unlock', ['pin' => '0001'])->assertUnprocessable();
        }
        $this->travel(16)->minutes(); // lần khóa thứ hai dài gấp đôi
        $this->postJson('/data/unlock', ['pin' => '4826'])->assertUnprocessable();
        $this->travel(15)->minutes();
        $this->postJson('/data/unlock', ['pin' => '4826'])->assertOk();
        $this->assertSame(0, $user->fresh()->pin_lockouts);
    }

    public function test_changing_pin_needs_the_current_one(): void
    {
        $this->actingAs($this->user(self::OWNER));
        $this->postJson('/data/pin', ['pin' => '4826'])->assertOk();
        $this->postJson('/data/pin', ['pin' => '9051'])->assertUnprocessable();
        $this->postJson('/data/pin', ['pin' => '9051', 'current' => '4826'])->assertOk();
        $this->postJson('/data/unlock', ['pin' => '9051'])->assertOk();
    }

    public function test_guest_sees_only_shared_items_and_cannot_change_anything(): void
    {
        $shared = $this->item();
        $this->share($shared);
        $this->share($shared, 'minh.vidu@gmail.com');
        $hidden = $this->item(['ip' => '203.0.113.99', 'pass' => 'bi-mat']);
        Company::create(['name' => 'Công ty kín']);

        $this->unlocked($this->user(self::GUEST));
        $this->getJson('/data')->assertOk()->assertJsonCount(1, 'items')->assertJsonCount(1, 'companies')
            ->assertJsonPath('items.0.shared', [])->assertDontSee('203.0.113.99')->assertDontSee('minh.vidu');
        $this->getJson("/data/items/{$shared->id}/secrets")->assertOk();
        $this->getJson("/data/items/{$hidden->id}/secrets")->assertNotFound();

        $body = ['company_id' => $shared->company_id, 'type' => 'vps', 'name' => 'x', 'fields' => []];
        $this->putJson("/data/items/{$shared->id}", $body)->assertForbidden();
        $this->deleteJson("/data/items/{$shared->id}")->assertForbidden();
        $this->postJson('/data/items', $body)->assertForbidden();
        $this->postJson('/data/companies', ['name' => 'x'])->assertForbidden();
        $this->postJson('/data/shares', ['items' => [$hidden->id], 'email' => self::GUEST])->assertForbidden();
        $this->deleteJson('/data/shares', ['items' => [$shared->id], 'email' => 'minh.vidu@gmail.com'])->assertForbidden();
    }

    public function test_revoking_ends_the_open_session(): void
    {
        $this->share($this->item());
        $this->actingAs($this->user(self::GUEST))->getJson('/data')->assertOk();
        Share::query()->delete();
        $this->getJson('/data')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_owner_shares_and_revokes_per_item_with_pin(): void
    {
        [$a, $b] = [$this->item(), $this->item()];
        $owner = $this->user(self::OWNER);
        $this->actingAs($owner)->postJson('/data/shares', ['items' => [$a->id], 'email' => self::GUEST])->assertStatus(423);

        $this->unlocked($owner);
        $this->postJson('/data/shares', ['items' => [$a->id], 'email' => 'ai@congty.vn'])->assertUnprocessable();
        $this->postJson('/data/shares', ['items' => [$a->id], 'email' => 'chuvidu@gmail.com'])->assertUnprocessable();
        $this->postJson('/data/shares', ['items' => [$a->id, $b->id], 'email' => self::GUEST])->assertNoContent();
        $this->postJson('/data/shares', ['items' => [$a->id], 'email' => 'linhvidu@gmail.com'])->assertNoContent();
        $this->assertDatabaseCount('shares', 2);
        $this->deleteJson('/data/shares', ['items' => [$a->id], 'email' => self::GUEST])->assertNoContent();
        $this->assertSame([$b->id], Share::pluck('item_id')->all());
    }

    public function test_owner_adds_edits_and_deletes(): void
    {
        $this->unlocked($this->user(self::OWNER));
        $co = $this->postJson('/data/companies', ['name' => 'Bình Minh'])->assertCreated()->json('id');
        $this->postJson('/data/companies', ['name' => 'Bình Minh'])->assertUnprocessable();

        $key = "-----BEGIN KEY-----\nabc\n-----END KEY-----\n";
        $body = ['company_id' => $co, 'type' => 'key', 'tag' => 'staging', 'name' => 'Deploy', 'fields' => ['kind' => 'SSH', 'value' => $key, 'la' => 'bỏ']];
        $id = $this->postJson('/data/items', $body)->assertCreated()->json('id');
        $this->getJson("/data/items/{$id}/secrets")->assertExactJson(['value' => $key]); // giữ nguyên xuống dòng cuối
        $this->assertSame(['kind' => 'SSH'], Item::find($id)->fields);

        $this->postJson('/data/items', ['tag' => 'lung-tung'] + $body)->assertUnprocessable();
        $this->postJson('/data/items', ['type' => 'vps', 'fields' => ['exp' => '31/12/2026']] + $body)->assertUnprocessable();

        $this->putJson("/data/items/{$id}", ['type' => 'vps', 'tag' => null, 'fields' => ['ip' => '1.1.1.1', 'pass' => ' có cách ']] + $body)->assertNoContent();
        $this->getJson("/data/items/{$id}/secrets")->assertExactJson(['pass' => ' có cách ']);

        $this->deleteJson("/data/companies/{$co}")->assertUnprocessable();
        $this->deleteJson("/data/items/{$id}")->assertNoContent();
        $this->deleteJson("/data/companies/{$co}")->assertNoContent();
    }

    public function test_login_link_works_once_and_cannot_be_forged(): void
    {
        $this->assertSame(1, Artisan::call('vault:login-link', ['email' => 'nguoila@gmail.com']));
        Artisan::call('vault:login-link', ['email' => self::OWNER]);
        preg_match('#/auth/link\S+#', Artisan::output(), $m);

        $this->get(str_replace('chu.vidu', 'khac', $m[0]))->assertForbidden();
        $this->get($m[0])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout');
        $this->get($m[0])->assertSessionHas('login_error');
        $this->assertGuest();
    }
}
