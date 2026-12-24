<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/** Mã hóa mật khẩu và key bằng VAULT_KEY, tách riêng khỏi APP_KEY và database. */
class Vault
{
    private const CIPHER = 'aes-256-gcm';

    private Encrypter $encrypter;

    public function __construct(?string $key)
    {
        $raw = base64_decode(preg_replace('/^base64:/', '', (string) $key), true);

        if ($raw === false || strlen($raw) !== 32) {
            throw new RuntimeException('VAULT_KEY chưa có hoặc sai định dạng. Tạo bằng: php artisan vault:key');
        }

        $this->encrypter = new Encrypter($raw, self::CIPHER);
    }

    public static function generateKey(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }

    /** @param array<string, string> $secrets */
    public function seal(array $secrets): string
    {
        return $this->encrypter->encryptString(json_encode($secrets, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string, string> */
    public function open(string $sealed): array
    {
        return json_decode($this->encrypter->decryptString($sealed), true, flags: JSON_THROW_ON_ERROR);
    }
}
