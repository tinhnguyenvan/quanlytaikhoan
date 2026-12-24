<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Thu hồi hết quyền thì phiên đang mở cũng mất hiệu lực ngay ở request kế tiếp. */
class EnsureStillAllowed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! User::emailAllowed($user->email)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort_if($request->expectsJson(), 401, 'Tài khoản này không còn được cấp quyền.');

            return redirect('/')->with('login_error', $user->email.' không còn được cấp quyền.');
        }

        return $next($request);
    }
}
