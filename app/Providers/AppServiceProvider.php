<?php

namespace App\Providers;

use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, fn (Login $e) => Audit::record('auth.login', ['type' => 'User', 'id' => $e->user->getAuthIdentifier()]));
        Event::listen(Logout::class, fn (Logout $e) => Audit::record('auth.logout', ['type' => 'User', 'id' => $e->user?->getAuthIdentifier() ?? 0]));
        Event::listen(Failed::class, fn (Failed $e) => Audit::record('auth.failed', null, null, null, ['email' => $e->credentials['email'] ?? null]));
    }
}
