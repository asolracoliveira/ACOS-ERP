<?php

namespace App\Modules\Estoque\Providers;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Console\Commands\ExportScaleItemsCommand;
use App\Modules\Estoque\Livewire\ProductCategoryManager;
use App\Modules\Estoque\Livewire\ProductCompositionManager;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductBatch;
use App\Modules\Estoque\Models\ProductBrand;
use App\Modules\Estoque\Models\ProductCategory;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\ProductUnit;
use App\Modules\Estoque\Models\Service;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Policies\ProductBrandPolicy;
use App\Modules\Estoque\Policies\ProductCategoryPolicy;
use App\Modules\Estoque\Policies\ProductPolicy;
use App\Modules\Estoque\Policies\ProductSerialPolicy;
use App\Modules\Estoque\Policies\ServicePolicy;
use App\Modules\Estoque\Policies\StockMovementPolicy;
use App\Modules\Estoque\Policies\WarehousePolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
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

        Gate::policy(Product::class, ProductPolicy::class);
        Livewire::component('product-category-manager', ProductCategoryManager::class);
        Livewire::component('product-composition-manager', ProductCompositionManager::class);
        Gate::policy(ProductCategory::class, ProductCategoryPolicy::class);
        Gate::policy(ProductBrand::class, ProductBrandPolicy::class);
        Gate::policy(ProductSerial::class, ProductSerialPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(StockMovement::class, StockMovementPolicy::class);
        Gate::policy(Warehouse::class, WarehousePolicy::class);

        Company::resolveRelationUsing('warehouses', fn (Company $company) => $company->hasMany(Warehouse::class));
        Company::resolveRelationUsing('products', fn (Company $company) => $company->hasMany(Product::class));
        Company::resolveRelationUsing('productCategories', fn (Company $company) => $company->hasMany(ProductCategory::class));
        Company::resolveRelationUsing('productBrands', fn (Company $company) => $company->hasMany(ProductBrand::class));
        Company::resolveRelationUsing('productUnits', fn (Company $company) => $company->hasMany(ProductUnit::class));
        Company::resolveRelationUsing('productBatches', fn (Company $company) => $company->hasMany(ProductBatch::class));
        Company::resolveRelationUsing('productSerials', fn (Company $company) => $company->hasMany(ProductSerial::class));
        Company::resolveRelationUsing('stockMovements', fn (Company $company) => $company->hasMany(StockMovement::class));
        Company::resolveRelationUsing('services', fn (Company $company) => $company->hasMany(Service::class));

        Company::created(function (Company $company): void {
            Warehouse::ensureDefaults($company);
            ProductUnit::ensureDefaults($company);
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
