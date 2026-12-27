<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\PaymentMethodType;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Services\FinancialEntryService;
use App\Modules\Financeiro\Services\FinancialReportService;
use App\Modules\Financeiro\Services\FinancialSettlementService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_and_reports_consolidate_open_overdue_and_period_values(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $customer = $company->customers()->create(['name' => 'Cliente']);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $income = $this->chart($company, AccountType::Income);
        $expense = $this->chart($company, AccountType::Expense);
        $method = $company->paymentMethods()->create([
            'name' => 'PIX Loja',
            'type' => PaymentMethodType::Pix->value,
        ]);
        $account = $company->financialAccounts()->create([
            'name' => 'Caixa',
            'type' => FinancialAccountType::Cash->value,
        ]);

        $entryService = app(FinancialEntryService::class);
        $settlementService = app(FinancialSettlementService::class);

        $receivable = $entryService->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Recebimento futuro',
            'due_date' => today()->addDays(2)->toDateString(),
            'original_amount_cents' => 10000,
        ], $user)->first();

        $overdueReceivable = $entryService->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Recebimento vencido',
            'due_date' => today()->subDays(2)->toDateString(),
            'original_amount_cents' => 3000,
        ], $user)->first();

        $overduePayable = $entryService->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $expense->id,
            'supplier_id' => $supplier->id,
            'description' => 'Pagamento vencido',
            'due_date' => today()->subDays(2)->toDateString(),
            'original_amount_cents' => 7000,
        ], $user)->first();

        $settlementService->settle($receivable, [
            'amount_cents' => 4000,
            'settlement_date' => today()->toDateString(),
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $settlementService->settle($overduePayable, [
            'amount_cents' => 2000,
            'settlement_date' => today()->toDateString(),
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $service = app(FinancialReportService::class);
        $start = CarbonImmutable::today()->subDays(3);
        $end = CarbonImmutable::today()->addDays(3);

        $summary = $service->summary($company, $start, $end);

        $this->assertSame(9000, $summary['receivable_open_cents']);
        $this->assertSame(5000, $summary['payable_open_cents']);
        $this->assertSame(4000, $summary['projected_balance_cents']);
        $this->assertSame(3000, $summary['overdue_receivable_cents']);
        $this->assertSame(5000, $summary['overdue_payable_cents']);
        $this->assertSame(4000, $summary['received_period_cents']);
        $this->assertSame(2000, $summary['paid_period_cents']);
        $this->assertSame(2000, $summary['net_period_cents']);
        $this->assertSame(3, $summary['open_count']);

        $byAccount = $service->byAccount($company, $start, $end);
        $incomeRow = $byAccount->firstWhere('account_code', $income->code);
        $expenseRow = $byAccount->firstWhere('account_code', $expense->code);

        $this->assertNotNull($incomeRow);
        $this->assertNotNull($expenseRow);
        $this->assertSame(13000, (int) $incomeRow->original_total_cents);
        $this->assertSame(4000, (int) $incomeRow->settled_total_cents);
        $this->assertSame(7000, (int) $expenseRow->original_total_cents);
        $this->assertSame(2000, (int) $expenseRow->settled_total_cents);

        $cashFlow = $service->cashFlow($company, $start, $end);
        $this->assertSame(9000, (int) $cashFlow->sum('receivable_cents'));
        $this->assertSame(5000, (int) $cashFlow->sum('payable_cents'));
        $this->assertSame(4000, (int) $cashFlow->sum('net_cents'));

        $filtered = $service->entries(
            $company,
            $start,
            $end,
            FinancialEntryDirection::Receivable->value,
            FinancialEntryStatus::PartiallySettled->value,
        );

        $this->assertCount(1, $filtered);
        $this->assertTrue($filtered->first()->is($receivable));
        $this->assertSame(6000, $receivable->fresh()->remainingAmountCents());
        $this->assertSame(3000, $overdueReceivable->fresh()->remainingAmountCents());
        $this->assertSame('R$ 90,00', 'R$ '.Money::formatCents($summary['receivable_open_cents']));
    }

    public function test_financial_reports_page_and_dashboard_are_available_for_finance_roles(): void
    {
        $company = Company::factory()->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();

        $this->actingAs($financeiro)
            ->get("/admin/{$company->id}/financial-reports")
            ->assertOk()
            ->assertSeeText('Relatórios financeiros')
            ->assertSeeText('A receber em aberto');

        $this->actingAs($leitura)
            ->get("/admin/{$company->id}/financial-reports")
            ->assertOk();

        $this->actingAs($tecnico)
            ->get("/admin/{$company->id}/financial-reports")
            ->assertForbidden();

        $this->actingAs($financeiro)
            ->get("/admin/{$company->id}")
            ->assertOk();
    }

    private function chart(Company $company, AccountType $type): ChartOfAccount
    {
        static $sequence = 0;
        $sequence++;

        return $company->chartOfAccounts()->create([
            'code' => ($type === AccountType::Income ? '3.1.' : '4.1.').$sequence,
            'name' => $type === AccountType::Income ? 'Receitas' : 'Despesas',
            'type' => $type->value,
            'allows_posting' => true,
            'is_active' => true,
        ]);
    }
}
