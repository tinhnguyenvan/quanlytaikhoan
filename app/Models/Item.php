<?php

namespace App\Models;

use App\Casts\Sealed;
use App\Support\Email;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $guarded = [];

    protected $hidden = ['secrets'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'secrets' => Sealed::class];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class);
    }

    /** Chủ thấy tất cả, người được share chỉ thấy đúng tài khoản được cấp. */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isOwner()) {
            $query->whereHas('shares', fn (Builder $q) => $q->where('email_key', Email::key($user->email)));
        }
    }

    /** Chia dữ liệu form thành phần thường và phần phải mã hóa, theo config/vault.php. */
    public function fillFields(array $input): static
    {
        $plain = $secret = [];

        foreach (config("vault.types.{$this->type}.fields") as $key => $field) {
            $value = (string) ($input[$key] ?? '');

            if ($value === '') {
                continue;
            }

            if ($field['secret'] ?? false) {
                $secret[$key] = $value;
            } else {
                $plain[$key] = $value;
            }
        }

        $this->fields = $plain;
        $this->secrets = $secret;

        return $this;
    }
}
