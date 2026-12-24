<?php

namespace App\Http\Controllers;

use App\Models\Share;
use App\Support\Email;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Share theo từng tài khoản: mỗi dòng là một Gmail được xem một tài khoản. */
class ShareController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:1000'],
            'items.*' => ['integer', 'distinct', 'exists:items,id'],
            'email' => ['required', 'string', 'max:200', 'regex:/^[^\s@]+@gmail\.com$/i'],
        ], ['email.*' => 'Nhập đúng địa chỉ Gmail, ví dụ ten@gmail.com']);

        if (Email::isOwner($data['email'])) {
            throw ValidationException::withMessages(['email' => 'Đây là Gmail của chủ, đã xem được tất cả.']);
        }

        DB::transaction(function () use ($data) {
            foreach ($data['items'] as $id) {
                Share::firstOrCreate(
                    ['item_id' => $id, 'email_key' => Email::key($data['email'])],
                    ['email' => mb_strtolower($data['email'])],
                );
            }
        });

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:1000'],
            'items.*' => ['integer'],
            'email' => ['required', 'string'],
        ]);

        Share::whereIn('item_id', $data['items'])->where('email_key', Email::key($data['email']))->delete();

        return response()->noContent();
    }
}
