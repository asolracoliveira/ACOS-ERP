<?php

namespace App\Modules\Financeiro\Providers;

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\AcquirerBrand;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Models\BankConnection;
use App\Modules\Financeiro\Models\BankTransaction;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\FinancialSettlement;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\AcquirerBrandPolicy;
use App\Modules\Financeiro\Policies\AcquirerPolicy;
use App\Modules\Financeiro\Policies\BankConnectionPolicy;
use App\Modules\Financeiro\Policies\BankPolicy;
use App\Modules\Financeiro\Policies\BankTransactionPolicy;
use App\Modules\Financeiro\Policies\CardBrandPolicy;
use App\Modules\Financeiro\Policies\CardReconciliationPolicy;
use App\Modules\Financeiro\Policies\ChartOfAccountPolicy;
use App\Modules\Financeiro\Policies\FinancialAccountPolicy;
use App\Modules\Financeiro\Policies\FinancialEntryPolicy;
use App\Modules\Financeiro\Policies\PaymentMethodPolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Nwidart\Modules\Support\ModuleServiceProvider;

class FinanceiroServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Financeiro';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'financeiro';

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

        Gate::policy(AcquirerBrand::class, AcquirerBrandPolicy::class);
        Gate::policy(Acquirer::class, AcquirerPolicy::class);
        Gate::policy(Bank::class, BankPolicy::class);
        Gate::policy(BankConnection::class, BankConnectionPolicy::class);
        Gate::policy(BankTransaction::class, BankTransactionPolicy::class);
        Gate::policy(CardBrand::class, CardBrandPolicy::class);
        Gate::policy(CardReconciliation::class, CardReconciliationPolicy::class);
        Gate::policy(ChartOfAccount::class, ChartOfAccountPolicy::class);
        Gate::policy(FinancialAccount::class, FinancialAccountPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);
        Gate::policy(FinancialEntry::class, FinancialEntryPolicy::class);

        Company::resolveRelationUsing('chartOfAccounts', fn (Company $company) => $company->hasMany(ChartOfAccount::class));
        Company::resolveRelationUsing('financialAccounts', fn (Company $company) => $company->hasMany(FinancialAccount::class));
        Company::resolveRelationUsing('paymentMethods', fn (Company $company) => $company->hasMany(PaymentMethod::class));
        Company::resolveRelationUsing('financialEntries', fn (Company $company) => $company->hasMany(FinancialEntry::class));
        Company::resolveRelationUsing('financialSettlements', fn (Company $company) => $company->hasMany(FinancialSettlement::class));

        Company::created(function (Company $company): void {
            PaymentMethod::ensureSystemDefaults($company);
            ChartOfAccount::ensureDefaultPlan($company);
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
