<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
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
     */
    public function boot(): void
    {
        // Logins on the old web pages. The app's API logins are recorded in its AuthController.
        Event::listen(Login::class, fn (Login $e) => $e->user instanceof User
            && Audit::record('login', "{$e->user->name} logged in (web).", $e->user, null, $e->user));
        Event::listen(Logout::class, fn (Logout $e) => $e->user instanceof User
            && Audit::record('logout', "{$e->user->name} logged out (web).", $e->user, null, $e->user));
        Event::listen(Failed::class, function (Failed $e) {
            $user = $e->user instanceof User ? $e->user : null;
            $email = (string) ($e->credentials['email'] ?? '');
            Audit::record('login.failed', "Failed web login for {$email}.", $user, ['email' => $email], $user);
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
