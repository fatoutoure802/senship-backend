<?php

namespace App\Providers;

use App\Auth\Providers\AfricaTalkingProvider;
use App\Auth\Providers\SmsProviderInterface;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsProviderInterface::class, AfricaTalkingProvider::class);
    }

    public function boot(): void
    {
        //
    }
}