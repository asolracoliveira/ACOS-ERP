<?php

namespace App\Modules\Vendas\Providers;

use App\Modules\Core\Models\Company;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Models\SaleItem;
use App\Modules\Vendas\Models\SalesOrder;
use App\Modules\Vendas\Models\SalesOrderItem;
use App\Modules\Vendas\Policies\SaleItemPolicy;
use App\Modules\Vendas\Policies\SalePolicy;
use App\Modules\Vendas\Policies\SalesOrderItemPolicy;
use App\Modules\Vendas\Policies\SalesOrderPolicy;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Support\ModuleServiceProvider;

class VendasServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Vendas';

    protected string $nameLower = 'vendas';

    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(SalesOrder::class, SalesOrderPolicy::class);
        Gate::policy(SalesOrderItem::class, SalesOrderItemPolicy::class);
        Gate::policy(Sale::class, SalePolicy::class);
        Gate::policy(SaleItem::class, SaleItemPolicy::class);

        Company::resolveRelationUsing('salesOrders', fn (Company $company) => $company->hasMany(SalesOrder::class));
        Company::resolveRelationUsing('salesOrderItems', fn (Company $company) => $company->hasMany(SalesOrderItem::class));
        Company::resolveRelationUsing('sales', fn (Company $company) => $company->hasMany(Sale::class));
        Company::resolveRelationUsing('saleItems', fn (Company $company) => $company->hasMany(SaleItem::class));
    }
}
