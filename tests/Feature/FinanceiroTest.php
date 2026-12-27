<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Enums\PaymentMethodType;
use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource;
use App\Modules\Financeiro\Filament\Resources\PaymentMethodResource\Pages\ListPaymentMethods;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\FinancialSettlement;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\FinancialEntryPolicy;
use App\Modules\Financeiro\Services\FinancialEntryService;
use App\Modules\Financeiro\Services\FinancialSettlementService;
use App\Support\Money;
use DomainException;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceiroTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_method_name_can_be_reused_after_soft_delete(): void
    {
        $company = Company::factory()->create();
        $old = $company->paymentMethods()->create([
            'name' => 'PIX',
            'type' => PaymentMethodType::Pix->value,
            'is_active' => true,
        ]);
        $old->delete();

        $new = $company->paymentMethods()->create([
            'name' => 'PIX',
            'type' => PaymentMethodType::Pix->value,
            'is_active' => true,
        ]);

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame(2, PaymentMethod::withTrashed()->where('company_id', $company->id)->where('name', 'PIX')->count());
        $this->assertSame(1, PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->count());
    }

    public function test_payment_method_type_labels_capitalize_credit_and_debit(): void
    {
        $this->assertSame('Cartão de Crédito', PaymentMethodType::CreditCard->label());
        $this->assertSame('Cartão de Débito', PaymentMethodType::DebitCard->label());
        $this->assertSame('Transferência Bancária', PaymentMethodType::BankTransfer->label());
        $this->assertSame('Crediário', PaymentMethodType::Other->label());
    }

    public function test_payment_method_list_and_create_follow_standard_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $pix = $company->paymentMethods()->create(['name' => 'PIX', 'type' => PaymentMethodType::Pix->value, 'is_active' => true]);
        $company->paymentMethods()->create(['name' => 'Crediário Loja', 'type' => PaymentMethodType::Other->value, 'is_active' => false]);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/payment-methods");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Meios de pagamento')
            ->assertSeeText('Novo meio de pagamento')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Reordenar')
            ->assertDontSeeText('Alternar colunas')
            ->assertDontSeeText('Restaurar padrão')
            ->assertSeeText('Crediário')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('data-summary="total"', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*2\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*1\s*</', $html);

        $createHtml = $this->actingAs($admin)
            ->get("/admin/{$company->id}/payment-methods/create")
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Meio de pagamento novo')
            ->assertSeeText('Novo Meio de Pagamento')
            ->assertSeeText('Identificação do meio de pagamento')
            ->assertSeeText('Salvar e inserir novo')
            ->assertDontSeeText('Criar Meio de pagamento')
            ->getContent();

        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListPaymentMethods::class)
            ->assertSeeText('PIX')
            ->assertSeeText('Crediário Loja')
            ->set('typeFilter', PaymentMethodType::Pix->value)
            ->assertSeeText('PIX')
            ->assertDontSeeText('Crediário Loja');
        $filteredHtml = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $filteredHtml);

        $component->call('resetCadastroFilters')
            ->assertSet('typeFilter', '');

        $component
            ->assertTableBulkActionVisible('activate')
            ->callTableBulkAction('activate', collect([$pix->refresh()]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($pix->fresh()->is_active);
    }

    public function test_payment_methods_can_be_reordered_by_drag(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $first = $company->paymentMethods()->create(['name' => 'Dinheiro', 'type' => PaymentMethodType::Cash->value]);
        $second = $company->paymentMethods()->create(['name' => 'PIX', 'type' => PaymentMethodType::Pix->value]);
        $third = $company->paymentMethods()->create(['name' => 'Boleto', 'type' => PaymentMethodType::Boleto->value]);

        $this->assertSame([1, 2, 3], [$first->position, $second->position, $third->position]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/payment-methods")
            ->assertOk()
            ->assertSeeText('Reordenar');

        Livewire::test(ListPaymentMethods::class)
            ->call('reorderTable', [$third->id, $first->id, $second->id]);

        $this->assertSame(
            [$third->id, $first->id, $second->id],
            PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->pluck('id')->all(),
        );
        $this->assertSame(
            [1, 2, 3],
            PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->pluck('position')->all(),
        );

        $fourth = $company->paymentMethods()->create(['name' => 'Crediário', 'type' => PaymentMethodType::Other->value]);
        $this->assertSame(4, $fourth->fresh()->position);

        $reader = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->actingAs($reader);
        $this->assertFalse(PaymentMethodResource::canReorderPaymentMethods());
    }

    public function test_payment_method_options_respect_configured_position_order(): void
    {
        $company = Company::factory()->create();
        $cash = $company->paymentMethods()->create(['name' => 'Dinheiro', 'type' => PaymentMethodType::Cash->value]);
        $pix = $company->paymentMethods()->create(['name' => 'PIX', 'type' => PaymentMethodType::Pix->value]);
        $boleto = $company->paymentMethods()->create(['name' => 'Boleto', 'type' => PaymentMethodType::Boleto->value]);
        $inactive = $company->paymentMethods()->create(['name' => 'Inativo', 'type' => PaymentMethodType::Other->value, 'is_active' => false]);

        $pix->update(['position' => 1]);
        $boleto->update(['position' => 2]);
        $cash->update(['position' => 3]);
        $inactive->update(['position' => 0]);

        $this->assertSame(
            [$pix->id, $boleto->id, $cash->id],
            array_keys(PaymentMethod::orderedOptions($company)),
        );
        $this->assertSame(
            [$inactive->id, $pix->id, $boleto->id, $cash->id],
            array_keys(PaymentMethod::orderedOptions($company, onlyActive: false)),
        );
    }

    public function test_money_helper_converts_and_formats_cents(): void
    {
        $this->assertSame(123456, Money::toCents('1.234,56'));
        $this->assertSame(1234, Money::toCents('12,34'));
        $this->assertSame(1234, Money::toCents('12.34'));
        $this->assertSame(0, Money::toCents(''));
        $this->assertSame(0, Money::toCents(null));
        $this->assertSame('1.234,56', Money::formatCents(123456));
        $this->assertSame('1234.56', Money::inputCents(123456));
    }

    public function test_one_time_payable_entry_is_created_with_supplier_and_audit(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Teste']);
        $chart = $this->chartOfAccount($company, AccountType::Expense);

        $entries = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'entry_type' => FinancialEntryType::OneTime->value,
            'chart_of_account_id' => $chart->id,
            'supplier_id' => $supplier->id,
            'description' => 'Compra de insumos',
            'document_number' => 'NF-123',
            'issue_date' => '2027-01-10',
            'due_date' => '2027-02-10',
            'original_amount_cents' => 15000,
            'discount_cents' => 500,
            'notes' => 'Pagamento combinado',
        ], $user);

        $this->assertCount(1, $entries);
        $entry = $entries->first();

        $this->assertSame($company->id, $entry->company_id);
        $this->assertSame(FinancialEntryDirection::Payable, $entry->type);
        $this->assertSame(FinancialEntryType::OneTime, $entry->entry_type);
        $this->assertSame(FinancialEntryStatus::Open, $entry->status);
        $this->assertSame(15000, $entry->original_amount_cents);
        $this->assertSame(0, $entry->settled_amount_cents);
        $this->assertSame(15000, $entry->remainingAmountCents());
        $this->assertNull($entry->group_uuid);
        $this->assertSame(1, $entry->installment_number);
        $this->assertSame(1, $entry->total_installments);
        $this->assertSame($supplier->id, $entry->supplier_id);
        $this->assertNull($entry->customer_id);
        $this->assertSame($user->id, $entry->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $entry->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_installment_receivable_splits_amount_and_handles_month_end(): void
    {
        $company = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente Teste']);
        $chart = $this->chartOfAccount($company, AccountType::Income);

        $entries = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'entry_type' => FinancialEntryType::Installment->value,
            'total_installments' => 3,
            'chart_of_account_id' => $chart->id,
            'customer_id' => $customer->id,
            'description' => 'Serviço parcelado',
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 10000,
        ]);

        $this->assertCount(3, $entries);
        $this->assertSame([3334, 3333, 3333], $entries->pluck('original_amount_cents')->all());
        $this->assertSame(
            ['2027-01-31', '2027-02-28', '2027-03-31'],
            $entries->map(fn (FinancialEntry $entry): string => $entry->due_date->toDateString())->all(),
        );
        $this->assertSame([1, 2, 3], $entries->pluck('installment_number')->all());
        $this->assertSame([3, 3, 3], $entries->pluck('total_installments')->all());
        $this->assertCount(1, $entries->pluck('group_uuid')->unique());
        $this->assertTrue(Str::isUuid($entries->first()->group_uuid));
        $this->assertSame(10000, $entries->sum('original_amount_cents'));
        $this->assertTrue($entries->every(fn (FinancialEntry $entry): bool => $entry->status === FinancialEntryStatus::Open));
    }

    public function test_recurring_entries_repeat_amount_on_monthly_due_dates(): void
    {
        $company = Company::factory()->create();
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Recorrente']);
        $chart = $this->chartOfAccount($company, AccountType::Expense);

        $entries = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'entry_type' => FinancialEntryType::Recurring->value,
            'total_installments' => 3,
            'chart_of_account_id' => $chart->id,
            'supplier_id' => $supplier->id,
            'description' => 'Aluguel mensal',
            'issue_date' => '2027-03-01',
            'due_date' => '2027-03-31',
            'original_amount_cents' => 5000,
        ]);

        $this->assertCount(3, $entries);
        $this->assertSame([5000, 5000, 5000], $entries->pluck('original_amount_cents')->all());
        $this->assertSame(
            ['2027-03-31', '2027-04-30', '2027-05-31'],
            $entries->map(fn (FinancialEntry $entry): string => $entry->due_date->toDateString())->all(),
        );
        $this->assertCount(1, $entries->pluck('group_uuid')->unique());
    }

    public function test_entry_creation_rejects_invalid_data(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $otherSupplier = $otherCompany->suppliers()->create(['name' => 'Fornecedor de Outra Empresa']);
        $income = $this->chartOfAccount($company, AccountType::Income);
        $expense = $this->chartOfAccount($company, AccountType::Expense);
        $notPosting = $this->chartOfAccount($company, AccountType::Expense, [
            'code' => '9.9.9',
            'allows_posting' => false,
        ]);

        $base = [
            'type' => FinancialEntryDirection::Payable->value,
            'entry_type' => FinancialEntryType::OneTime->value,
            'chart_of_account_id' => $expense->id,
            'supplier_id' => $company->suppliers()->create(['name' => 'Fornecedor'])->id,
            'description' => 'Teste',
            'due_date' => '2027-02-01',
            'original_amount_cents' => 1000,
        ];

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'type' => FinancialEntryDirection::Receivable->value,
                'customer_id' => null,
                'supplier_id' => null,
                'chart_of_account_id' => $income->id,
            ])),
            'customer_id',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'type' => FinancialEntryDirection::Receivable->value,
                'customer_id' => $customer->id,
            ])),
            'chart_of_account_id',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'chart_of_account_id' => $notPosting->id,
            ])),
            'chart_of_account_id',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'original_amount_cents' => 0,
            ])),
            'original_amount_cents',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'entry_type' => FinancialEntryType::Installment->value,
                'total_installments' => 121,
            ])),
            'total_installments',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'supplier_id' => $otherSupplier->id,
            ])),
            'supplier_id',
        );

        $this->assertValidationError(
            fn () => app(FinancialEntryService::class)->create($company, array_merge($base, [
                'type' => FinancialEntryDirection::Receivable->value,
                'customer_id' => $customer->id,
                'chart_of_account_id' => $income->id,
                'supplier_id' => null,
                'entry_type' => FinancialEntryType::Installment->value,
                'total_installments' => 3,
                'original_amount_cents' => 2,
            ])),
            'original_amount_cents',
        );

        $this->assertSame(0, FinancialEntry::query()->count());
    }

    public function test_partial_and_total_settlements_update_status_and_prevent_deletion(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $chart = $this->chartOfAccount($company, AccountType::Expense);
        $method = $company->paymentMethods()->create([
            'name' => 'PIX',
            'type' => PaymentMethodType::Pix->value,
        ]);
        $account = $company->financialAccounts()->create([
            'name' => 'Caixa',
            'type' => FinancialAccountType::Cash->value,
        ]);

        $entry = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $chart->id,
            'supplier_id' => $supplier->id,
            'description' => 'Conta a pagar',
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 10000,
        ], $user)->first();

        $firstSettlement = app(FinancialSettlementService::class)->settle($entry, [
            'amount_cents' => 4000,
            'settlement_date' => '2027-01-15',
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $this->assertInstanceOf(FinancialSettlement::class, $firstSettlement);
        $entry->refresh();
        $this->assertSame(FinancialEntryStatus::PartiallySettled, $entry->status);
        $this->assertSame(4000, $entry->settled_amount_cents);
        $this->assertSame(6000, $entry->remainingAmountCents());

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($entry, [
                'amount_cents' => 6001,
                'payment_method_id' => $method->id,
                'financial_account_id' => $account->id,
            ], $user),
            'amount_cents',
        );

        app(FinancialSettlementService::class)->settle($entry, [
            'amount_cents' => 6000,
            'payment_method_id' => $method->id,
            'financial_account_id' => $account->id,
        ], $user);

        $entry->refresh();
        $this->assertSame(FinancialEntryStatus::Settled, $entry->status);
        $this->assertSame(10000, $entry->settled_amount_cents);
        $this->assertSame(0, $entry->remainingAmountCents());
        $this->assertSame(2, $entry->settlements()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $firstSettlement->id,
        ]);

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($entry, [
                'amount_cents' => 1,
                'payment_method_id' => $method->id,
                'financial_account_id' => $account->id,
            ], $user),
            'status',
        );

        $this->expectException(DomainException::class);

        try {
            $entry->delete();
        } finally {
            $this->assertDatabaseHas('financial_entries', ['id' => $entry->id, 'deleted_at' => null]);
        }
    }

    public function test_settlement_rejects_entities_from_another_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $chart = $this->chartOfAccount($company, AccountType::Expense);
        $entry = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $chart->id,
            'supplier_id' => $supplier->id,
            'description' => 'Conta',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 1000,
        ])->first();

        $foreignMethod = $otherCompany->paymentMethods()->create([
            'name' => 'PIX',
            'type' => PaymentMethodType::Pix->value,
        ]);
        $localAccount = $company->financialAccounts()->create([
            'name' => 'Caixa',
            'type' => FinancialAccountType::Cash->value,
        ]);

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($entry, [
                'amount_cents' => 100,
                'payment_method_id' => $foreignMethod->id,
                'financial_account_id' => $localAccount->id,
            ]),
            'payment_method_id',
        );
    }

    public function test_entry_can_be_cancelled_and_keeps_history(): void
    {
        $company = Company::factory()->create();
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $chart = $this->chartOfAccount($company, AccountType::Expense);
        $service = app(FinancialEntryService::class);
        $entry = $service->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $chart->id,
            'supplier_id' => $supplier->id,
            'description' => 'Conta para cancelar',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 1000,
        ])->first();

        $cancelled = $service->cancel($entry);
        $this->assertSame(FinancialEntryStatus::Cancelled, $cancelled->status);
        $this->assertDatabaseHas('financial_entries', ['id' => $entry->id, 'status' => 'cancelled']);
        $this->assertSame($cancelled->status, $service->cancel($cancelled)->status);

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($cancelled, [
                'amount_cents' => 100,
                'payment_method_id' => $company->paymentMethods()->create([
                    'name' => 'Dinheiro',
                    'type' => PaymentMethodType::Cash->value,
                ])->id,
                'financial_account_id' => $company->financialAccounts()->create([
                    'name' => 'Caixa',
                    'type' => FinancialAccountType::Cash->value,
                ])->id,
            ]),
            'status',
        );
    }

    public function test_finance_resources_are_available_and_policies_enforce_roles(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();

        foreach ([
            '/chart-of-accounts',
            '/chart-of-accounts/create',
            '/financial-accounts',
            '/financial-accounts/create',
            '/payment-methods',
            '/payment-methods/create',
            '/financial-entries',
            '/financial-entries/create',
        ] as $path) {
            $this->actingAs($financeiro)->get("/admin/{$company->id}{$path}")->assertOk();
        }

        $this->actingAs($leitura)->get("/admin/{$company->id}/financial-entries")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/financial-entries/create")->assertForbidden();
        $this->actingAs($admin)->get("/admin/{$company->id}/chart-of-accounts/create")->assertOk();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/financial-entries")->assertForbidden();

        $entry = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $this->chartOfAccount($company, AccountType::Expense)->id,
            'supplier_id' => $company->suppliers()->create(['name' => 'Fornecedor'])->id,
            'description' => 'Conta',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 1000,
        ])->first();

        $policy = new FinancialEntryPolicy;
        $this->assertTrue($policy->settle($financeiro, $entry));
        $this->assertFalse($policy->settle($leitura, $entry));
        $this->assertFalse($policy->update($leitura, $entry));
    }

    private function chartOfAccount(Company $company, AccountType $type, array $overrides = []): ChartOfAccount
    {
        static $sequence = 0;
        $sequence++;

        return $company->chartOfAccounts()->create(array_merge([
            'code' => $type === AccountType::Income ? "3.1.{$sequence}" : "4.1.{$sequence}",
            'name' => $type === AccountType::Income ? 'Receita de serviços' : 'Despesa operacional',
            'type' => $type->value,
            'allows_posting' => true,
            'is_active' => true,
        ], $overrides));
    }

    private function assertValidationError(callable $callback, string $key): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException for field [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }
}
