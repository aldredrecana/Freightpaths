<?php

namespace App\Providers;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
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
                // OWASP A09 (Logging & Alerting): write sign-in events to the log with who and from where.
        // Passwords are never logged.
        Event::listen(Login::class, fn (Login $e) => Log::info('auth.login', [
            'user_id' => $e->user->getAuthIdentifier(),
            'ip' => request()->ip(),
        ]));
        Event::listen(Failed::class, fn (Failed $e) => Log::warning('auth.failed', [
            'email' => $e->credentials['email'] ?? null,
            'ip' => request()->ip(),
        ]));
        Event::listen(Lockout::class, fn (Lockout $e) => Log::warning('auth.lockout', [
            'email' => $e->request->input('email'),
            'ip' => $e->request->ip(),
        ]));
        Event::listen(Logout::class, fn (Logout $e) => Log::info('auth.logout', [
            'user_id' => $e->user?->getAuthIdentifier(),
            'ip' => request()->ip(),
        ]));
        
        // Schema and seeding commands run as the owner role; the web app keeps the restricted app role.
        if ($this->app->runningInConsole()) {
            $command = $_SERVER['argv'][1] ?? '';

            if (
                str_starts_with($command, 'migrate') ||
                in_array($command, ['db:seed', 'db:wipe'], true)
            ) {
                config(['database.default' => 'pgsql_owner']);
            }
        }
    }
}
