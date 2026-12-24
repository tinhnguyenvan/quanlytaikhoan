<?php

/*
 * Cấu hình riêng của app.
 * `types` là nơi duy nhất khai báo loại tài khoản và các trường của nó:
 * server dùng để kiểm tra và mã hóa, giao diện dùng để vẽ form.
 * Trường có 'secret' => true được mã hóa và chỉ trả về sau khi nhập PIN hoặc Face ID.
 */

$expiry = ['label' => 'Ngày hết hạn', 'input' => 'date'];

return [

    // Khóa mã hóa mật khẩu và key. Mất khóa này là mất toàn bộ mật khẩu đã lưu.
    'key' => env('VAULT_KEY'),

    // Gmail của chủ tài khoản, cách nhau bằng dấu phẩy.
    'owners' => array_values(array_filter(array_map('trim', explode(',', (string) env('OWNER_EMAILS', ''))))),

    'unlock_minutes' => 5,
    'pin_max_attempts' => 5,
    'pin_lock_minutes' => 15,

    'tags' => ['prod' => 'Prod', 'staging' => 'Staging'],

    'types' => [
        'vps' => ['label' => 'VPS', 'color' => '#48484a', 'main' => 'ip', 'fields' => [
            'ip' => ['label' => 'IP'],
            'port' => ['label' => 'Port'],
            'user' => ['label' => 'User'],
            'pass' => ['label' => 'Mật khẩu', 'secret' => true],
            'provider' => ['label' => 'Nhà cung cấp'],
            'exp' => $expiry,
        ]],
        'domain' => ['label' => 'Domain', 'color' => '#0063d1', 'main' => 'domain', 'fields' => [
            'domain' => ['label' => 'Domain'],
            'registrar' => ['label' => 'Nhà đăng ký'],
            'user' => ['label' => 'Tài khoản'],
            'pass' => ['label' => 'Mật khẩu', 'secret' => true],
            'dns' => ['label' => 'DNS'],
            'exp' => $expiry,
        ]],
        'hosting' => ['label' => 'Hosting', 'color' => '#007a80', 'main' => 'url', 'fields' => [
            'url' => ['label' => 'Link quản trị'],
            'user' => ['label' => 'User'],
            'pass' => ['label' => 'Mật khẩu', 'secret' => true],
            'plan' => ['label' => 'Gói'],
            'exp' => $expiry,
        ]],
        'db' => ['label' => 'Database', 'color' => '#a03468', 'main' => 'host', 'fields' => [
            'engine' => ['label' => 'Loại'],
            'host' => ['label' => 'Host'],
            'port' => ['label' => 'Port'],
            'dbname' => ['label' => 'Tên DB'],
            'user' => ['label' => 'User'],
            'pass' => ['label' => 'Mật khẩu', 'secret' => true],
        ]],
        'smtp' => ['label' => 'Email SMTP', 'color' => '#4b49c8', 'main' => 'host', 'fields' => [
            'host' => ['label' => 'Host'],
            'port' => ['label' => 'Port'],
            'enc' => ['label' => 'Mã hóa'],
            'user' => ['label' => 'User'],
            'pass' => ['label' => 'Mật khẩu', 'secret' => true],
        ]],
        'key' => ['label' => 'Key', 'color' => '#9a6200', 'main' => 'value', 'fields' => [
            'kind' => ['label' => 'Loại key'],
            'value' => ['label' => 'Nội dung key', 'secret' => true, 'input' => 'textarea'],
        ]],
    ],
];
