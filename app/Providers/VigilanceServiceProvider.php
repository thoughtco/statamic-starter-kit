<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class VigilanceServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // vigilance writes on most requests, so put sqlite in WAL mode (the
        // dashboard can read while it writes) and wait on locks instead of
        // failing straight away with "database is locked"
        config([
            'database.connections.sqlite.journal_mode' => config('database.connections.sqlite.journal_mode') ?? 'wal',
            'database.connections.sqlite.busy_timeout' => config('database.connections.sqlite.busy_timeout') ?? 5000,
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->gate();
    }

    /**
     * Register the Vigilance gate.
     *
     * When a viewVigilance ability exists Vigilance treats it as the sole
     * authority (it no longer falls back to "local only"), so local is
     * allowed explicitly here. Everywhere else access is restricted to
     * logged in users with an @thoughtcollective.com email address.
     */
    protected function gate(): void
    {
        Gate::define('viewVigilance', function ($user = null) {
            if (app()->environment('local')) {
                return true;
            }

            if (! $user) {
                return false;
            }

            $email = method_exists($user, 'email') ? $user->email() : $user->email;

            return Str::endsWith(Str::lower((string) $email), '@thoughtcollective.com');
        });
    }
}
