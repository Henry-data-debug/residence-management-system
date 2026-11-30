<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Failed;
use App\Models\LoginLog;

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
        // 1. Audit successful logins
        Event::listen(Login::class, function (Login $event) {
            try {
                $user = $event->user;
                LoginLog::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'role' => $user->role ?? 'unknown',
                    'ip_address' => request()->ip() ?? '127.0.0.1',
                    'user_agent' => request()->userAgent() ?? 'Browser',
                    'login_at' => now(),
                    'status' => 'successful',
                ]);
            } catch (\Throwable $e) {
                logger()->error('Login log error: ' . $e->getMessage());
            }
        });

        // 2. Audit failed login attempts
        Event::listen(Failed::class, function (Failed $event) {
            try {
                $email = $event->credentials['email'] ?? 'unknown';
                $user = $event->user;
                LoginLog::create([
                    'user_id' => $user?->id,
                    'email' => $email,
                    'role' => $user?->role,
                    'ip_address' => request()->ip() ?? '127.0.0.1',
                    'user_agent' => request()->userAgent() ?? 'Browser',
                    'login_at' => now(),
                    'status' => 'failed',
                ]);
            } catch (\Throwable $e) {
                logger()->error('Failed login log error: ' . $e->getMessage());
            }
        });
    }
}
