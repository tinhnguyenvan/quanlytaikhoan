<?php

use App\Models\User;
use App\Support\Email;
use App\Support\Vault;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

Artisan::command('vault:key', function () {
    $this->line(Vault::generateKey());
})->purpose('In ra một VAULT_KEY mới (chỉ dùng lúc cài đặt, đổi khóa sẽ mất mật khẩu đã lưu)');

Artisan::command('vault:login-link {email}', function (string $email) {
    if (! User::emailAllowed($email)) {
        $this->error($email.' không phải chủ và chưa được share tài khoản nào.');

        return 1;
    }

    $path = URL::temporarySignedRoute('login.link', now()->addMinutes(5), ['email' => $email, 'nonce' => Str::random(32)], absolute: false);
    $this->line(rtrim(config('app.url'), '/').$path);
    $this->comment('Dùng được một lần, trong 5 phút.');
})->purpose('Tạo link đăng nhập một lần khi chưa có hoặc không vào được Google');

Artisan::command('vault:reset-pin {email}', function (string $email) {
    $user = User::where('email_key', Email::key($email))->first();

    if (! $user) {
        $this->error('Chưa có ai đăng nhập bằng '.$email);

        return 1;
    }

    $user->update(['pin_hash' => null, 'pin_attempts' => 0, 'pin_lockouts' => 0, 'pin_locked_until' => null]);
    $user->passkeys()->delete();
    $this->info('Đã xóa PIN và Face ID. Lần mở tới app sẽ hỏi đặt PIN mới.');
})->purpose('Xóa mã PIN khi quên');

Artisan::command('vault:backup {folder}', function (string $folder) {
    if (! is_dir($folder)) {
        mkdir($folder, 0700, true);
    }

    $file = rtrim($folder, '/').'/tai-khoan-'.now()->format('Y-m-d-His').'.sqlite';
    DB::statement('VACUUM INTO ?', [$file]);
    chmod($file, 0600);
    $this->info('Đã lưu '.$file);
})->purpose('Sao lưu database SQLite khi app vẫn đang chạy');
