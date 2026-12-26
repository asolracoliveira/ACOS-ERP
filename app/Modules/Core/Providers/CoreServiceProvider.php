<?php

namespace App\Modules\Core\Providers;

use App\Models\User;
use App\Modules\Core\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CoreServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Core';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'core';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Boot the module.
     */
    public function boot(): void
    {
        parent::boot();

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                app(AuditService::class)->log('login', $event->user, [
                    'guard' => $event->guard,
                ], user: $event->user);
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $email = $event->credentials['email'] ?? null;

            app(AuditService::class)->log('login_failed', $event->user instanceof User ? $event->user : null, [
                'guard' => $event->guard,
                'email' => is_string($email) ? $email : null,
            ]);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                app(AuditService::class)->log('logout', $event->user, [
                    'guard' => $event->guard,
                ], user: $event->user);
            }
        });
    }

    /**
     * Define module schedules.
     *
     * @param  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
