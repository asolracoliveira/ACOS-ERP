<?php

namespace App\Modules\Estoque\Providers;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Console\Commands\ExportScaleItemsCommand;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductBatch;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use Illuminate\Console\Scheduling\Schedule;
use Nwidart\Modules\Support\ModuleServiceProvider;

class EstoqueServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Estoque';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'estoque';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        ExportScaleItemsCommand::class,
    ];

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

        Company::resolveRelationUsing('warehouses', fn (Company $company) => $company->hasMany(Warehouse::class));
        Company::resolveRelationUsing('products', fn (Company $company) => $company->hasMany(Product::class));
        Company::resolveRelationUsing('productBatches', fn (Company $company) => $company->hasMany(ProductBatch::class));
        Company::resolveRelationUsing('productSerials', fn (Company $company) => $company->hasMany(ProductSerial::class));
        Company::resolveRelationUsing('stockMovements', fn (Company $company) => $company->hasMany(StockMovement::class));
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
