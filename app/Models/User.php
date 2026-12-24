<?php

namespace App\Models;

use App\Support\Email;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['pin_hash', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return ['pin_locked_until' => 'datetime'];
    }

    /** Gmail này có được vào app không: là chủ, hoặc đang được share ít nhất một tài khoản. */
    public static function emailAllowed(string $email): bool
    {
        return Email::isOwner($email) || Share::where('email_key', Email::key($email))->exists();
    }

    public function isOwner(): bool
    {
        return Email::isOwner($this->email);
    }

    public function passkeys(): HasMany
    {
        return $this->hasMany(Passkey::class);
    }
}
