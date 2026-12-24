<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use lbuchs\WebAuthn\Binary\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn;
use Throwable;

/** Mã PIN và Face ID / Touch ID (WebAuthn). */
class LockController extends Controller
{
    public function unlock(Request $request): JsonResponse
    {
        $data = $request->validate(['pin' => ['required', 'digits:4']]);
        Lock::checkPin($request->user(), $data['pin']);

        return $this->opened($request);
    }

    public function lock(Request $request): Response
    {
        Lock::close($request);

        return response()->noContent();
    }

    /** Đặt PIN lần đầu, hoặc đổi PIN (khi đó phải nhập đúng PIN cũ). */
    public function setPin(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['pin' => ['required', 'digits:4'], 'current' => ['nullable', 'digits:4']]);

        if (preg_match('/^(\d)\1{3}$/', $data['pin']) || str_contains('01234567890', $data['pin']) || str_contains('09876543210', $data['pin'])) {
            throw ValidationException::withMessages(['pin' => 'Mã này dễ đoán quá, chọn mã khác nhé.']);
        }

        if ($user->pin_hash !== null) {
            Lock::checkPin($user, (string) ($data['current'] ?? ''));
            $user->update(['pin_hash' => Hash::make($data['pin'])]);
        } else {
            // Điều kiện whereNull giữ cho hai lần đặt cùng lúc không đè lên nhau.
            $set = User::whereKey($user->id)->whereNull('pin_hash')->update(['pin_hash' => Hash::make($data['pin'])]);
            abort_unless($set, 409, 'Mã PIN đã được đặt ở nơi khác.');
            $user->refresh();
        }

        return $this->opened($request);
    }

    public function passkeyCreateOptions(Request $request): JsonResponse
    {
        $user = $request->user();
        $webauthn = $this->webauthn($request);
        $options = $webauthn->getCreateArgs(
            hash('sha256', 'user-'.$user->id, true), $user->email, $user->name, 60, false, 'required', false,
            $user->passkeys->map(fn ($p) => ByteBuffer::fromBase64Url($p->credential_id))->all(),
        );
        $this->remember($request, $webauthn);

        return response()->json($options);
    }

    public function passkeyStore(Request $request): Response
    {
        $data = $request->validate(['client_data' => ['required', 'string'], 'attestation' => ['required', 'string']]);

        try {
            $created = $this->webauthn($request)->processCreate(
                self::decode($data['client_data']), self::decode($data['attestation']), $this->challenge($request), true, true, false,
            );
        } catch (Throwable $e) {
            report($e);
            abort(422, 'Chưa bật được Face ID trên máy này.');
        }

        $request->user()->passkeys()->create([
            'credential_id' => self::encode($created->credentialId),
            'public_key' => $created->credentialPublicKey,
            'counter' => (int) $created->signatureCounter,
        ]);

        return response()->noContent();
    }

    public function passkeyDestroy(Request $request): Response
    {
        $request->user()->passkeys()->delete();

        return response()->noContent();
    }

    public function passkeyGetOptions(Request $request): JsonResponse
    {
        $ids = $request->user()->passkeys->map(fn ($p) => ByteBuffer::fromBase64Url($p->credential_id))->all();
        abort_if($ids === [], 404, 'Chưa bật Face ID.');

        $webauthn = $this->webauthn($request);
        $options = $webauthn->getGetArgs($ids, 60, false, false, false, false, true, 'required');
        $this->remember($request, $webauthn);

        return response()->json($options);
    }

    public function passkeyUnlock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'string'], 'client_data' => ['required', 'string'],
            'authenticator_data' => ['required', 'string'], 'signature' => ['required', 'string'],
        ]);
        $challenge = $this->challenge($request);
        $passkey = $request->user()->passkeys()->where('credential_id', $data['id'])->first();
        abort_unless($passkey, 422, 'Máy này chưa bật Face ID cho app.');

        try {
            $webauthn = $this->webauthn($request);
            $webauthn->processGet(
                self::decode($data['client_data']), self::decode($data['authenticator_data']), self::decode($data['signature']),
                $passkey->public_key, $challenge, $passkey->counter ?: null, true,
            );
        } catch (Throwable $e) {
            report($e);
            abort(422, 'Face ID chưa khớp. Dùng mã PIN nhé.');
        }

        $passkey->update(['counter' => (int) $webauthn->getSignatureCounter()]);

        return $this->opened($request);
    }

    private function opened(Request $request): JsonResponse
    {
        return response()->json(['unlocked_for' => Lock::open($request)]);
    }

    private function webauthn(Request $request): WebAuthn
    {
        return new WebAuthn(config('app.name'), $request->getHost(), ['none'], true);
    }

    private function remember(Request $request, WebAuthn $webauthn): void
    {
        $request->session()->put('webauthn_challenge', self::encode($webauthn->getChallenge()->getBinaryString()));
    }

    /** Mỗi challenge chỉ dùng được một lần. */
    private function challenge(Request $request): string
    {
        $challenge = $request->session()->pull('webauthn_challenge');
        abort_unless($challenge, 422, 'Yêu cầu đã hết hạn, thử lại nhé.');

        return self::decode($challenge);
    }

    private static function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }
}
