<?php

namespace App\Modules\OrdemServico\Providers;

use App\Modules\Core\Models\Company;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Models\ServiceOrderItem;
use App\Modules\OrdemServico\Models\Ticket;
use App\Modules\OrdemServico\Policies\ServiceOrderItemPolicy;
use App\Modules\OrdemServico\Policies\ServiceOrderPolicy;
use App\Modules\OrdemServico\Policies\TicketPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Support\ModuleServiceProvider;

class OrdemServicoServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'OrdemServico';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'ordemservico';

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

        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(ServiceOrder::class, ServiceOrderPolicy::class);
        Gate::policy(ServiceOrderItem::class, ServiceOrderItemPolicy::class);

        Company::resolveRelationUsing('tickets', fn (Company $company) => $company->hasMany(Ticket::class));
        Company::resolveRelationUsing('serviceOrders', fn (Company $company) => $company->hasMany(ServiceOrder::class));
        Company::resolveRelationUsing('serviceOrderItems', fn (Company $company) => $company->hasMany(ServiceOrderItem::class));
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
