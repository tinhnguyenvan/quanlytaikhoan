<?php

namespace App\Http\Middleware;

use App\Support\Lock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chặn ở server mọi việc cần PIN hoặc Face ID, không chỉ che trên giao diện. */
class RequireUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Lock::secondsLeft($request) <= 0) {
            return response()->json(['message' => 'Cần nhập mã PIN.', 'code' => 'locked'], 423);
        }

        return $next($request);
    }
}
