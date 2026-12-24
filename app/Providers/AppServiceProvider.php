<?php

namespace App\Providers;

use App\Support\Vault;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Vault::class, fn () => new Vault(config('vault.key')));
    }
}
