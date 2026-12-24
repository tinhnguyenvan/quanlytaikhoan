<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Item;
use App\Support\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VaultController extends Controller
{
    /** Toàn bộ dữ liệu người này được thấy, trừ mật khẩu và key. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $owner = $user->isOwner();

        $items = Item::visibleTo($user)->when($owner, fn ($q) => $q->with('shares'))->orderBy('name')->get();
        $companies = Company::when(! $owner, fn ($q) => $q->whereIn('id', $items->pluck('company_id')))->get(['id', 'name']);

        return response()->json([
            'me' => [
                'email' => $user->email,
                'owner' => $owner,
                'has_pin' => $user->pin_hash !== null,
                'has_passkey' => $user->passkeys()->exists(),
                'unlocked_for' => Lock::secondsLeft($request),
            ],
            'companies' => $companies,
            'items' => $items->map(fn (Item $item) => [
                'id' => $item->id,
                'co' => $item->company_id,
                'type' => $item->type,
                'tag' => $item->tag,
                'name' => $item->name,
                'v' => (object) $item->fields,
                'has_secret' => $item->getRawOriginal('secrets') !== null,
                'shared' => $owner ? $item->shares->pluck('email') : [],
            ]),
        ]);
    }

    public function secrets(Request $request, int $item): JsonResponse
    {
        return response()->json((object) Item::visibleTo($request->user())->findOrFail($item)->secrets);
    }
}
