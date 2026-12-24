<?php

use App\Http\Middleware\EnsureStillAllowed;
use App\Http\Middleware\OwnerOnly;
use App\Http\Middleware\RequireUnlocked;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, EnsureStillAllowed::class]);
        $middleware->alias(['owner' => OwnerOnly::class, 'unlocked' => RequireUnlocked::class]);
        // Không cắt khoảng trắng của mật khẩu và nội dung key.
        $middleware->trimStrings(except: ['fields.pass', 'fields.value']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('data', 'data/*') || $request->expectsJson(),
        );
        $exceptions->dontFlash(['pin', 'current', 'fields']);
    })->create();
