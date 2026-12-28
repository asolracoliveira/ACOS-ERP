<?php

use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Models\ChartOfAccount;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Company::query()->get()->each(function (Company $company): void {
            ChartOfAccount::ensureDefaultPlan($company);
        });
    }

    public function down(): void
    {
        // Dados padrão do plano de contas; preservar em caso de rollback da migration.
    }
};
