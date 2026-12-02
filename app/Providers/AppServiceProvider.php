<?php

namespace App\Providers;

use App\Models\ActivityLog;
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
        Event::listen(Login::class, fn ($e) => ActivityLog::create([
            'user_id' => $e->user->id,
            'action' => 'login',
            'subject_label' => $e->user->email,
            'ip_address' => request()->ip(),
        ]));

        Event::listen(Logout::class, fn ($e) => ActivityLog::create([
            'user_id' => $e->user?->id,
            'action' => 'logout',
            'subject_label' => $e->user?->email,
            'ip_address' => request()->ip(),
        ]));
    }
}