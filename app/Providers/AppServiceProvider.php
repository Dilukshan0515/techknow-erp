<?php

namespace App\Providers;

use App\Models\ActivityLog;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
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
        Paginator::useBootstrapFive();

        Event::listen(Login::class, fn ($event) => ActivityLog::record(
            'login',
            $event->user,
            'Signed in',
            [],
            $event->user->getKey()
        ));
        Event::listen(Logout::class, fn ($event) => $event->user
            ? ActivityLog::record('logout', $event->user, 'Signed out', [], $event->user->getKey())
            : null);
    }
}
