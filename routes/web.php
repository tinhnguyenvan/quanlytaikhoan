<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LockController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app')->name('login');

Route::middleware('throttle:20,1')->group(function () {
    Route::get('/auth/google', [AuthController::class, 'redirect']);
    Route::get('/auth/google/callback', [AuthController::class, 'callback']);
    Route::get('/auth/link', [AuthController::class, 'link'])->middleware('signed:relative')->name('login.link');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('data')->group(function () {
        Route::get('/', [VaultController::class, 'index']);

        Route::post('/unlock', [LockController::class, 'unlock']);
        Route::post('/lock', [LockController::class, 'lock']);
        Route::post('/pin', [LockController::class, 'setPin']);
        Route::post('/passkey/unlock-options', [LockController::class, 'passkeyGetOptions']);
        Route::post('/passkey/unlock', [LockController::class, 'passkeyUnlock']);

        Route::middleware('unlocked')->group(function () {
            Route::get('/items/{item}/secrets', [VaultController::class, 'secrets'])->whereNumber('item');
            Route::post('/passkey/create-options', [LockController::class, 'passkeyCreateOptions']);
            Route::post('/passkey', [LockController::class, 'passkeyStore']);
            Route::delete('/passkey', [LockController::class, 'passkeyDestroy']);
        });

        Route::middleware('owner')->group(function () {
            Route::post('/companies', [CompanyController::class, 'store']);
            Route::put('/companies/{company}', [CompanyController::class, 'update']);
            Route::delete('/companies/{company}', [CompanyController::class, 'destroy']);
            Route::post('/items', [ItemController::class, 'store']);
            Route::delete('/shares', [ShareController::class, 'destroy']);

            // Sửa, xóa và cấp quyền cần PIN: ai chiếm được Gmail của chủ cũng không tự share cho mình được.
            Route::middleware('unlocked')->group(function () {
                Route::put('/items/{item}', [ItemController::class, 'update']);
                Route::delete('/items/{item}', [ItemController::class, 'destroy']);
                Route::post('/shares', [ShareController::class, 'store']);
            });
        });
    });
});
