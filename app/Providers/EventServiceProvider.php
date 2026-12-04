<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        // F37: sign-ins, failed attempts and sign-outs go to the system log (never the password).
        Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            \App\Support\ActivityLog::record('sign_in', ['page' => '/login'], $e->user);
        });
        Event::listen(\Illuminate\Auth\Events\Failed::class, function ($e) {
            \App\Support\ActivityLog::record('sign_in_failed', ['page' => '/login', 'email' => (string)($e->credentials['email'] ?? ''),
                'fields' => ['email' => (string)($e->credentials['email'] ?? '')]], $e->user);
        });
        Event::listen(\Illuminate\Auth\Events\Logout::class, function ($e) {
            if ($e->user) {
                \App\Support\ActivityLog::record('sign_out', [], $e->user);
            }
        });
    }
}
