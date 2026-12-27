<?php

namespace App\Modules\Core\Providers;

use App\Models\User;
use App\Modules\Core\Models\Attachment;
use App\Modules\Core\Models\Carrier;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Core\Models\Employee;
use App\Modules\Core\Models\Seller;
use App\Modules\Core\Models\Supplier;
use App\Modules\Core\Policies\AttachmentPolicy;
use App\Modules\Core\Policies\CarrierPolicy;
use App\Modules\Core\Policies\CustomerPolicy;
use App\Modules\Core\Policies\EmployeePolicy;
use App\Modules\Core\Policies\SellerPolicy;
use App\Modules\Core\Policies\SupplierPolicy;
use App\Modules\Core\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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

        Gate::policy(Attachment::class, AttachmentPolicy::class);
        Gate::policy(Carrier::class, CarrierPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Seller::class, SellerPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);

        Company::resolveRelationUsing('carriers', fn (Company $company) => $company->hasMany(Carrier::class));
        Company::resolveRelationUsing('customers', fn (Company $company) => $company->hasMany(Customer::class));
        Company::resolveRelationUsing('employees', fn (Company $company) => $company->hasMany(Employee::class));
        Company::resolveRelationUsing('sellers', fn (Company $company) => $company->hasMany(Seller::class));
        Company::resolveRelationUsing('suppliers', fn (Company $company) => $company->hasMany(Supplier::class));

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
