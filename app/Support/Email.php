<?php

namespace App\Support;

class Email
{
    /**
     * Dạng chuẩn để so sánh. Gmail bỏ qua dấu chấm, phần sau dấu cộng và chữ hoa,
     * nên "Ten.Anh+vps@gmail.com" và "tenanh@gmail.com" là cùng một người.
     */
    public static function key(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', mb_strtolower(trim($email)), 2), 2, '');

        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', explode('+', $local)[0]);
            $domain = 'gmail.com';
        }

        return $local.'@'.$domain;
    }

    public static function isOwner(string $email): bool
    {
        return in_array(self::key($email), array_map(self::key(...), config('vault.owners')), true);
    }
}
