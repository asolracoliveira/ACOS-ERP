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
use App\Modules\Financeiro\Enums\PaymentMethodPurpose;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages\CreateFinancialEntry;
use App\Modules\Financeiro\Filament\Resources\FinancialEntryResource\Pages\ListFinancialEntries;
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
            'name' => 'Vale Sodexo',
            'type' => 'Vale Refeição',
            'is_active' => true,
        ]);
        $old->delete();

        $new = $company->paymentMethods()->create([
            'name' => 'Vale Sodexo',
            'type' => 'Vale Refeição',
            'is_active' => true,
        ]);

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame(2, PaymentMethod::withTrashed()->where('company_id', $company->id)->where('name', 'Vale Sodexo')->count());
        $this->assertSame(1, PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Vale Sodexo')->count());
    }

    public function test_payment_method_list_and_create_follow_standard_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $sodexo = $company->paymentMethods()->create(['name' => 'Sodexo Loja', 'type' => 'VR', 'is_active' => true]);
        $alelo = $company->paymentMethods()->create(['name' => 'Alelo Loja', 'type' => 'VR', 'is_active' => false]);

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
            ->assertSeeText('PIX')
            ->assertSeeText('Sodexo Loja')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('data-summary="total"', false);

        // 7 padrões ativos + Sodexo ativo + Alelo inativo
        $this->assertMatchesRegularExpression('/data-summary="total">\s*9\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*8\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*1\s*</', $html);

        $createHtml = $this->actingAs($admin)
            ->get("/admin/{$company->id}/payment-methods/create")
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Meio de pagamento novo')
            ->assertSeeText('Novo Meio de Pagamento')
            ->assertSeeText('Identificação do meio de pagamento')
            ->assertSeeText('Finalidade')
            ->assertSeeText('Salvar e inserir novo')
            ->assertDontSeeText('Criar Meio de pagamento')
            ->getContent();

        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListPaymentMethods::class)
            ->assertSeeText('PIX')
            ->assertSeeText('Sodexo')
            ->set('typeFilter', 'PIX')
            ->assertSeeText('PIX')
            ->assertDontSeeText('Sodexo Loja');
        $filteredHtml = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $filteredHtml);

        $component->call('resetCadastroFilters')
            ->assertSet('typeFilter', '');

        $component
            ->assertTableBulkActionVisible('activate')
            ->callTableBulkAction('activate', collect([$alelo->refresh()]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($alelo->fresh()->is_active);
        $this->assertTrue($sodexo->fresh()->is_active);
    }

    public function test_payment_methods_can_be_reordered_by_drag(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $custom = $company->paymentMethods()->create(['name' => 'Vale Sodexo', 'type' => 'Vale Refeição']);

        $this->assertSame(8, $custom->position);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/payment-methods")
            ->assertOk()
            ->assertSeeText('Reordenar');

        $ids = PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->pluck('id')->all();
        $desired = [$custom->id, ...array_values(array_diff($ids, [$custom->id]))];

        Livewire::test(ListPaymentMethods::class)
            ->call('reorderTable', $desired);

        $this->assertSame(
            $desired,
            PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->pluck('id')->all(),
        );
        $this->assertSame(
            range(1, count($desired)),
            PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->pluck('position')->all(),
        );

        $secondCustom = $company->paymentMethods()->create(['name' => 'Vale VR', 'type' => 'Vale Refeição']);
        $this->assertSame(9, $secondCustom->fresh()->position);

        $reader = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->actingAs($reader);
        $this->assertFalse(PaymentMethodResource::canReorderPaymentMethods());
    }

    public function test_payment_method_options_respect_configured_position_order(): void
    {
        $company = Company::factory()->create();
        PaymentMethod::query()->where('company_id', $company->id)->update(['position' => 100]);

        $sodexo = $company->paymentMethods()->create([
            'name' => 'Sodexo',
            'type' => 'Vale Refeição',
            'position' => 2,
        ]);
        $vr = $company->paymentMethods()->create([
            'name' => 'VR',
            'type' => 'Vale Refeição',
            'position' => 3,
        ]);
        $inactive = $company->paymentMethods()->create([
            'name' => 'Vale Inativo',
            'type' => 'Vale Alimentação',
            'is_active' => false,
            'position' => 1,
        ]);

        $activeOptions = PaymentMethod::orderedOptions($company);
        $this->assertSame(
            [$sodexo->id, $vr->id],
            array_slice(array_keys($activeOptions), 0, 2),
        );
        $this->assertArrayNotHasKey($inactive->id, $activeOptions);

        $allOptions = PaymentMethod::orderedOptions($company, onlyActive: false);
        $this->assertSame($inactive->id, array_key_first($allOptions));
    }

    public function test_system_payment_methods_are_seeded_and_fully_configurable(): void
    {
        $company = Company::factory()->create();
        $defaults = PaymentMethod::query()->where('company_id', $company->id)->orderBy('position')->get();

        $this->assertCount(7, $defaults);
        $this->assertSame(
            ['Dinheiro', 'Cartão de Crédito', 'Cartão de Débito', 'PIX', 'Crediário', 'Boleto', 'Transferência Bancária'],
            $defaults->pluck('name')->all(),
        );
        $this->assertTrue($defaults->every(fn (PaymentMethod $method): bool => $method->is_system));

        $pix = $defaults->firstWhere('name', 'PIX');

        // Padrões podem ser inativados, renomeados, alterados de tipo e excluídos
        $pix->update(['is_active' => false]);
        $this->assertFalse($pix->fresh()->is_active);
        $pix->update([
            'name' => 'PIX Loja',
            'type' => 'Dinheiro',
            'is_active' => true,
        ]);
        $this->assertSame('PIX Loja', $pix->fresh()->name);
        $this->assertSame('Dinheiro', $pix->fresh()->type);

        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->assertTrue($admin->can('update', $pix->fresh()));
        $this->assertTrue($admin->can('delete', $pix->fresh()));
        $this->assertTrue($admin->can('forceDelete', $pix->fresh()));

        $pix->delete();
        $this->assertSoftDeleted('payment_methods', ['id' => $pix->id]);

        $pix->forceDelete();
        $this->assertDatabaseMissing('payment_methods', ['id' => $pix->id]);

        $customs = [
            ['Sodexo', 'Vale Refeição'],
            ['VR', 'Vale Refeição'],
            ['Alelo', 'Vale Alimentação'],
            ['Pluxee', 'Vale Alimentação'],
            ['PIX Máquina', 'PIX'],
        ];

        foreach ($customs as [$name, $type]) {
            $method = $company->paymentMethods()->create(['name' => $name, 'type' => $type])->refresh();
            $this->assertFalse($method->is_system);
        }

        $this->assertSame(11, PaymentMethod::query()->where('company_id', $company->id)->count());
        $sodexo = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Sodexo')->firstOrFail();
        $this->assertTrue($admin->can('delete', $sodexo));

        $sodexo->update(['name' => 'Sodexo Atualizado']);
        $sodexo->delete();
        $this->assertSoftDeleted('payment_methods', ['id' => $sodexo->id]);

        // Nova empresa continua recebendo os 7 padrões pré-cadastrados
        $otherCompany = Company::factory()->create();
        $this->assertSame(7, PaymentMethod::query()->where('company_id', $otherCompany->id)->count());
    }

    public function test_payment_method_accepts_free_custom_types_and_filters_by_them(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $machine = $company->paymentMethods()->create([
            'name' => 'PIX Maquininha',
            'type' => 'PIX Máquina',
            'is_active' => true,
        ]);
        $company->paymentMethods()->create([
            'name' => 'Cashback',
            'type' => 'Carteira Digital',
            'is_active' => true,
        ]);

        $this->assertSame('PIX Máquina', $machine->fresh()->type);
        $types = PaymentMethod::typeOptions($company);
        $this->assertArrayHasKey('PIX Máquina', $types);
        $this->assertArrayHasKey('Carteira Digital', $types);
        $this->assertArrayHasKey('Dinheiro', $types);
        $this->assertArrayHasKey('VR', $types);
        $this->assertArrayHasKey('Sodexo', $types);
        $this->assertArrayNotHasKey('Vale Refeição', $types);
        $this->assertArrayNotHasKey('Vale Alimentação', $types);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListPaymentMethods::class)
            ->set('typeFilter', 'PIX Máquina')
            ->assertSeeText('PIX Maquininha')
            ->assertDontSeeText('Cashback');

        $html = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $html);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/payment-methods")
            ->assertOk()
            ->assertSeeText('PIX Maquininha')
            ->assertSeeText('PIX Máquina');
    }

    public function test_payment_method_purpose_limits_receivable_and_payable_usage(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $defaults = PaymentMethod::query()->where('company_id', $company->id)->get()->keyBy('name');

        $this->assertSame(PaymentMethodPurpose::Both, $defaults['Cartão de Crédito']->purpose);
        $this->assertSame(PaymentMethodPurpose::Both, $defaults['Dinheiro']->purpose);
        $this->assertSame(PaymentMethodPurpose::Receivable, $defaults['Crediário']->purpose);

        $credit = $defaults['Cartão de Crédito'];
        $voucher = $company->paymentMethods()->create([
            'name' => 'VR Loja',
            'type' => 'VR',
            'purpose' => PaymentMethodPurpose::Receivable->value,
        ]);
        $payroll = $company->paymentMethods()->create([
            'name' => 'Folha de Pagamento',
            'type' => 'Débito Automático',
            'purpose' => PaymentMethodPurpose::Payable->value,
        ]);

        $this->assertTrue($credit->isAvailableFor(FinancialEntryDirection::Payable));
        $this->assertTrue($credit->isAvailableFor(FinancialEntryDirection::Receivable));
        $this->assertFalse($voucher->isAvailableFor(FinancialEntryDirection::Payable));
        $this->assertFalse($payroll->isAvailableFor(FinancialEntryDirection::Receivable));

        $payableOptions = PaymentMethod::orderedOptions($company, direction: FinancialEntryDirection::Payable);
        $this->assertArrayHasKey($credit->id, $payableOptions);
        $this->assertArrayHasKey($payroll->id, $payableOptions);
        $this->assertArrayNotHasKey($voucher->id, $payableOptions);

        $receivableOptions = PaymentMethod::orderedOptions($company, direction: FinancialEntryDirection::Receivable);
        $this->assertArrayHasKey($credit->id, $receivableOptions);
        $this->assertArrayHasKey($voucher->id, $receivableOptions);
        $this->assertArrayNotHasKey($payroll->id, $receivableOptions);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        Livewire::test(ListPaymentMethods::class)
            ->assertSeeText('Finalidade')
            ->set('purposeFilter', PaymentMethodPurpose::Payable->value)
            ->assertSeeText('Folha de Pagamento')
            ->assertDontSeeText('VR Loja');

        Livewire::test(ListPaymentMethods::class)
            ->set('purposeFilter', PaymentMethodPurpose::Receivable->value)
            ->assertSeeText('VR Loja')
            ->assertDontSeeText('Folha de Pagamento');

        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $expense = $this->chartOfAccount($company, AccountType::Expense);
        $income = $this->chartOfAccount($company, AccountType::Income);
        $account = $company->financialAccounts()->create([
            'name' => 'Caixa',
            'type' => FinancialAccountType::Cash->value,
        ]);

        $payableEntry = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $expense->id,
            'supplier_id' => $supplier->id,
            'description' => 'Compra de fornecedor',
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 2000,
        ], $admin)->first();

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($payableEntry, [
                'amount_cents' => 2000,
                'payment_method_id' => $voucher->id,
                'financial_account_id' => $account->id,
            ], $admin),
            'payment_method_id',
        );

        $paidWithCredit = app(FinancialSettlementService::class)->settle($payableEntry, [
            'amount_cents' => 2000,
            'payment_method_id' => $credit->id,
            'financial_account_id' => $account->id,
        ], $admin);

        $this->assertSame($credit->id, $paidWithCredit->payment_method_id);

        $receivableEntry = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Venda ao cliente',
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 1500,
        ], $admin)->first();

        $this->assertValidationError(
            fn () => app(FinancialSettlementService::class)->settle($receivableEntry, [
                'amount_cents' => 1500,
                'payment_method_id' => $payroll->id,
                'financial_account_id' => $account->id,
            ], $admin),
            'payment_method_id',
        );

        $receivedWithVoucher = app(FinancialSettlementService::class)->settle($receivableEntry, [
            'amount_cents' => 1500,
            'payment_method_id' => $voucher->id,
            'financial_account_id' => $account->id,
        ], $admin);

        $this->assertSame($voucher->id, $receivedWithVoucher->payment_method_id);
    }

    public function test_accounts_payable_and_receivable_list_follow_standard_layout_and_filters(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Alfa']);
        $customer = $company->customers()->create(['name' => 'Cliente Beta']);
        $expense = $this->chartOfAccount($company, AccountType::Expense);
        $income = $this->chartOfAccount($company, AccountType::Income);
        $service = app(FinancialEntryService::class);

        $payable = $service->create($company, [
            'type' => FinancialEntryDirection::Payable->value,
            'chart_of_account_id' => $expense->id,
            'supplier_id' => $supplier->id,
            'description' => 'Aluguel vencido',
            'document_number' => 'NF-100',
            'issue_date' => '2027-01-01',
            'due_date' => today()->subDay()->toDateString(),
            'original_amount_cents' => 10000,
        ], $admin)->first();

        $receivable = $service->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Serviço cliente Beta',
            'document_number' => 'OS-200',
            'issue_date' => '2027-01-01',
            'due_date' => today()->addDays(3)->toDateString(),
            'original_amount_cents' => 25000,
        ], $admin)->first();

        $settled = $service->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Recebimento quitado',
            'issue_date' => '2027-01-01',
            'due_date' => today()->addDays(20)->toDateString(),
            'original_amount_cents' => 5000,
        ], $admin)->first();

        $account = $company->financialAccounts()->create([
            'name' => 'Caixa',
            'type' => FinancialAccountType::Cash->value,
        ]);
        $pix = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->firstOrFail();

        app(FinancialSettlementService::class)->settle($settled, [
            'amount_cents' => 5000,
            'settlement_date' => today()->toDateString(),
            'payment_method_id' => $pix->id,
            'financial_account_id' => $account->id,
        ], $admin);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/financial-entries");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Contas a pagar e receber')
            ->assertSeeText('Nova conta')
            ->assertSee('Buscar por Descrição, Cliente, Fornecedor ou Documento', false)
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Aluguel vencido')
            ->assertSeeText('Serviço cliente Beta')
            ->assertSeeText('Recebimento quitado')
            ->assertSeeText('Fornecedor Alfa')
            ->assertSeeText('Cliente Beta')
            ->assertDontSeeText('Lançamentos financeiros')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('acos-columns-panel', false)
            ->assertSee('data-summary="total"', false)
            ->assertSee('data-summary="open"', false)
            ->assertSee('data-summary="overdue"', false);

        // Total 3, em aberto 2 (a pagar vencida + a receber), vencidas 1.
        $this->assertMatchesRegularExpression('/data-summary="total">\s*3\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="open">\s*2\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="overdue">\s*1\s*</', $html);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListFinancialEntries::class)
            ->assertSeeText('Aluguel vencido')
            ->set('typeFilter', FinancialEntryDirection::Payable->value)
            ->assertSeeText('Aluguel vencido')
            ->assertDontSeeText('Serviço cliente Beta')
            ->assertDontSeeText('Recebimento quitado');

        $filteredHtml = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="open">\s*1\s*</', $filteredHtml);
        $this->assertMatchesRegularExpression('/data-summary="overdue">\s*1\s*</', $filteredHtml);

        $component->call('resetCadastroFilters')
            ->assertSet('typeFilter', '')
            ->set('statusFilter', FinancialEntryStatus::Settled->value)
            ->assertSeeText('Recebimento quitado')
            ->assertDontSeeText('Aluguel vencido');

        // O filtro Status não altera os cards de resumo.
        $statusHtml = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*3\s*</', $statusHtml);
        $this->assertMatchesRegularExpression('/data-summary="open">\s*2\s*</', $statusHtml);
        $this->assertMatchesRegularExpression('/data-summary="overdue">\s*1\s*</', $statusHtml);

        $component->call('resetCadastroFilters')
            ->set('dueFilter', 'overdue')
            ->assertSeeText('Aluguel vencido')
            ->assertDontSeeText('Serviço cliente Beta');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'OS-200')
            ->assertSeeText('Serviço cliente Beta')
            ->assertDontSeeText('Aluguel vencido');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'Fornecedor Alfa')
            ->assertSeeText('Aluguel vencido')
            ->assertDontSeeText('Serviço cliente Beta');

        Livewire::test(ListFinancialEntries::class)
            ->assertTableActionVisible('settle', $payable)
            ->assertTableActionVisible('edit', $payable)
            ->assertTableActionVisible('cancel', $payable)
            ->assertTableActionVisible('delete', $payable)
            ->assertTableActionHidden('settle', $settled)
            ->assertTableActionHidden('edit', $settled)
            ->assertTableActionHidden('delete', $settled);

        Livewire::test(ListFinancialEntries::class)
            ->callTableAction('settle', $receivable, data: [
                'amount_cents' => '100,00',
                'settlement_date' => today()->toDateString(),
                'payment_method_id' => $pix->id,
                'financial_account_id' => $account->id,
                'interest_cents' => 0,
                'penalty_cents' => 0,
                'discount_cents' => 0,
                'notes' => 'Baixa parcial via tabela.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(FinancialEntryStatus::PartiallySettled, $receivable->fresh()->status);
        $this->assertSame(10000, $receivable->fresh()->settled_amount_cents);

        Livewire::test(ListFinancialEntries::class)
            ->callTableBulkAction('delete', collect([$payable]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertSoftDeleted('financial_entries', ['id' => $payable->id]);
    }

    public function test_accounts_create_and_edit_pages_follow_standard_form_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Alfa']);
        $customer = $company->customers()->create(['name' => 'Cliente Beta']);
        $expense = $this->chartOfAccount($company, AccountType::Expense);
        $income = $this->chartOfAccount($company, AccountType::Income);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/financial-entries/create");
        $createHtml = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Conta a pagar')
            ->assertSeeText('Nova conta a pagar')
            ->assertSeeText('Dados da conta')
            ->assertSeeText('Tipo')
            ->assertSeeText('Descrição')
            ->assertSeeText('Número do documento')
            ->assertSeeText('Data de emissão')
            ->assertSeeText('Competência')
            ->assertSeeText('Vencimento')
            ->assertSeeText('Condição')
            ->assertSeeText('Fornecedor')
            ->assertSeeText('Conta do plano de contas')
            ->assertSeeText('Valor original')
            ->assertSeeText('Desconto')
            ->assertSeeText('Juros')
            ->assertSeeText('Multa')
            ->assertSeeText('Observações')
            ->assertSeeText('Cancelar')
            ->assertSeeText('Salvar e inserir novo')
            ->assertDontSeeText('Criar Lançamento financeiro')
            ->assertDontSeeText('Valor e condições');

        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        Livewire::test(CreateFinancialEntry::class)
            ->fillForm([
                'type' => FinancialEntryDirection::Payable->value,
                'description' => 'Conta via formulário',
                'document_number' => 'DOC-1',
                'issue_date' => '2027-01-01',
                'due_date' => '2027-01-31',
                'entry_type' => FinancialEntryType::OneTime->value,
                'supplier_id' => $supplier->id,
                'chart_of_account_id' => $expense->id,
                'original_amount_cents' => '150,00',
                'discount_cents' => 0,
                'interest_cents' => 0,
                'penalty_cents' => 0,
                'notes' => 'Criada pelo teste do formulário.',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(FinancialEntryResource::getUrl('index'));

        $this->assertDatabaseHas('financial_entries', [
            'company_id' => $company->id,
            'type' => FinancialEntryDirection::Payable->value,
            'description' => 'Conta via formulário',
            'original_amount_cents' => 15000,
        ]);

        $entry = FinancialEntry::query()->where('description', 'Conta via formulário')->firstOrFail();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/financial-entries/{$entry->id}/edit")
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Conta a pagar')
            ->assertSeeText('Editar conta a pagar')
            ->assertSeeText('Atualize os dados da conta e salve as alterações.')
            ->assertSeeText('Dados da conta')
            ->assertSeeText('Cancelar')
            ->assertDontSeeText('Salvar e inserir novo');

        $receivable = app(FinancialEntryService::class)->create($company, [
            'type' => FinancialEntryDirection::Receivable->value,
            'chart_of_account_id' => $income->id,
            'customer_id' => $customer->id,
            'description' => 'Conta a receber via serviço',
            'issue_date' => '2027-01-01',
            'due_date' => '2027-01-31',
            'original_amount_cents' => 25000,
        ], $admin)->first();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/financial-entries/{$receivable->id}/edit")
            ->assertOk()
            ->assertSeeText('Conta a receber')
            ->assertSeeText('Editar conta a receber')
            ->assertSeeText('Cliente')
            ->assertSeeText('Conta do plano de contas');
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
            'name' => 'PIX Loja',
            'type' => 'PIX',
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
            'name' => 'PIX Loja',
            'type' => 'PIX',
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
                    'name' => 'Dinheiro Loja',
                    'type' => 'Dinheiro',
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
