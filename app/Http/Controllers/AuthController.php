<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Email;
use App\Support\Lock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function redirect()
    {
        if (! config('services.google.client_id')) {
            return $this->fail('Chưa cấu hình đăng nhập Google. Xem mục "Đăng nhập Google" trong README.');
        }

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect('/'); // người dùng bấm Hủy ở trang Google
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Google không xác nhận được lần đăng nhập này. Thử lại nhé.');
        }

        $email = (string) $google->getEmail();

        if ($email === '' || ! ($google->user['email_verified'] ?? false)) {
            return $this->fail('Google chưa xác minh email này.');
        }

        return $this->login($request, $email, $google->getName() ?: $email, (string) $google->getId());
    }

    /** Link dùng một lần do `php artisan vault:login-link` tạo, chỉ người vào được server mới có. */
    public function link(Request $request): RedirectResponse
    {
        if (! Cache::add('login-link:'.$request->query('nonce'), true, now()->addMinutes(10))) {
            return $this->fail('Link đăng nhập này đã dùng rồi.');
        }

        $email = (string) $request->query('email');

        return $this->login($request, $email, $email);
    }

    public function logout(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    private function login(Request $request, string $email, string $name, ?string $googleId = null): RedirectResponse
    {
        if (! User::emailAllowed($email)) {
            return $this->fail($email.' chưa được cấp quyền. Nhờ chủ tài khoản share rồi đăng nhập lại.');
        }

        $user = User::firstOrNew(['email_key' => Email::key($email)]);

        if ($googleId && $user->google_id && $user->google_id !== $googleId) {
            return $this->fail('Email này đang gắn với một tài khoản Google khác.');
        }

        $user->fill(['email' => $email, 'name' => $name, 'google_id' => $googleId ?? $user->google_id])->save();

        Auth::login($user);
        $request->session()->regenerate();
        Lock::close($request);

        return redirect('/');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect('/')->with('login_error', $message);
    }
}
