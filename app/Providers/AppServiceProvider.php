<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Action;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\URL;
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
        // Enforce HTTPS links/cookies in production (behind TLS-terminating proxies).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Event::listen(Login::class, function (Login $event): void {
            Action::create([
                'user_id' => $event->user->getAuthIdentifier(),
                'action' => 'auth.login',
                'ip_address' => Request::ip(),
            ]);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            Action::create([
                'user_id' => $event->user?->getAuthIdentifier(),
                'action' => 'auth.logout',
                'ip_address' => Request::ip(),
            ]);
        });
    }
}
