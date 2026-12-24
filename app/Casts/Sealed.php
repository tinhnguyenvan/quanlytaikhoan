<?php

namespace App\Casts;

use App\Support\Vault;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class Sealed implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return $value === null ? [] : app(Vault::class)->open($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value ? app(Vault::class)->seal($value) : null;
    }
}
