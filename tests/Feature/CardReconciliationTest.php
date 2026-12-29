<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Customer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\CreateAcquirer;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\EditAcquirer;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\ListAcquirers;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\CreateCardReconciliation;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\EditCardReconciliation;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\ListCardReconciliations;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\AcquirerPolicy;
use App\Modules\Financeiro\Policies\CardReconciliationPolicy;
use App\Modules\Financeiro\Services\CardReconciliationImportService;
use App\Modules\Financeiro\Services\CardReconciliationService;
use App\Modules\Vendas\Models\Sale;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class CardReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_acquirer_catalog_is_seeded_with_logos_and_bin_and_clover(): void
    {
        $this->assertSame(12, Acquirer::query()->count());
        $this->assertSame(12, Acquirer::query()->where('is_active', true)->count());

        foreach (['Bin', 'Cielo', 'Clover', 'Getnet', 'InfinitePay', 'Mercado Pago', 'PagBank', 'Rede', 'SafraPay', 'Stone', 'SumUp', 'Ton'] as $name) {
            $this->assertDatabaseHas('acquirers', ['name' => $name, 'is_active' => true]);
        }

        $bin = $this->acquirer('Bin');
        $clover = $this->acquirer('Clover');

        $this->assertSame('images/acquirers/bin.svg', $bin->logo);
        $this->assertSame('images/acquirers/clover.png', $clover->logo);
        $this->assertStringContainsString('images/acquirers/bin.svg', (string) $bin->logoUrl());
        $this->assertFileExists(public_path($bin->logo));
        $this->assertFileExists(public_path($clover->logo));

        $options = Acquirer::activeOptions();
        $this->assertCount(12, $options);
        $this->assertArrayHasKey($bin->id, $options);
        $this->assertStringContainsString('<img', $options[$bin->id]);
        $this->assertStringContainsString('images/acquirers/bin.svg', $options[$bin->id]);
        $this->assertStringContainsString('Bin', $options[$bin->id]);
        $this->assertStringContainsString('Clover', $options[$clover->id]);

        $bin->update(['is_active' => false]);
        $this->assertCount(11, Acquirer::activeOptions());
        $this->assertArrayNotHasKey($bin->id, Acquirer::activeOptions());
        $this->assertArrayHasKey($bin->id, Acquirer::activeOptions($bin));
    }

    public function test_acquirer_catalog_follows_standard_layout_and_crud_with_logo_upload(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($admin);

        $response = $this->get("/admin/{$company->id}/acquirers");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Adquirentes')
            ->assertSeeText('Novo adquirente')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar por Nome', false)
            ->assertSee('acos-columns-panel', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*12\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*12\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $html);

        $this->setUpTenant($company, $admin);

        Livewire::test(ListAcquirers::class)
            ->set('tableSearch', 'Clover')
            ->assertSeeText('Clover')
            ->assertSee('images/acquirers/clover.png', false)
            ->set('tableSearch', 'Bin')
            ->assertSeeText('Bin')
            ->assertDontSeeText('Clover')
            ->assertSee('images/acquirers/bin.svg', false);

        $this->get("/admin/{$company->id}/acquirers/create")
            ->assertOk()
            ->assertSeeText('Novo adquirente')
            ->assertSeeText('Dados do adquirente')
            ->assertSeeText('Nome')
            ->assertSeeText('Ativo')
            ->assertSeeText('Logo')
            ->assertSeeText('Salvar e inserir novo');

        Livewire::test(CreateAcquirer::class)
            ->fillForm([
                'name' => 'Adquirente Teste',
                'is_active' => true,
                'logo_upload' => UploadedFile::fake()->image('logo.png', 64, 64),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $acquirer = Acquirer::query()->where('name', 'Adquirente Teste')->firstOrFail();
        $this->assertStringStartsWith('acquirer-logos/', (string) $acquirer->logo);
        Storage::disk('public')->assertExists($acquirer->logo);
        $this->assertStringContainsString('acquirer-logos/', (string) $acquirer->logoUrl());

        $clover = $this->acquirer('Clover');

        Livewire::test(EditAcquirer::class, ['record' => $clover->getRouteKey()])
            ->assertFormSet(['name' => 'Clover'])
            ->fillForm(['name' => 'Clover editado'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $clover->refresh();
        $this->assertSame('Clover editado', $clover->name);
        $this->assertSame('images/acquirers/clover.png', $clover->logo);

        Livewire::test(EditAcquirer::class, ['record' => $acquirer->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $this->assertFalse($acquirer->fresh()->is_active);
    }

    public function test_card_reconciliation_follows_layout_and_crud_with_calculated_net(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $response = $this->get("/admin/{$company->id}/card-reconciliations");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Conciliação de cartões')
            ->assertSeeText('Novo lançamento')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Total de contas')
            ->assertSeeText('Total bruto')
            ->assertSeeText('Total em taxas')
            ->assertSeeText('Total líquido')
            ->assertSeeText('Importar CSV')
            ->assertSeeText('Gerar de vendas')
            ->assertSeeText('Conciliar selecionados')
            ->assertSee('Buscar por Venda, Adquirente ou Observação', false)
            ->assertSee('acos-columns-panel', false)
            ->assertSee('acos-list-header--card-reconciliations', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*0\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="gross">\s*'.preg_quote('R$ 0,00', '/').'\s*</', $html);

        $this->get("/admin/{$company->id}/card-reconciliations/create")
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Novo lançamento')
            ->assertSeeText('Dados do lançamento')
            ->assertSeeText('Adquirente')
            ->assertSeeText('Forma de recebimento')
            ->assertSeeText('Venda')
            ->assertSeeText('Emissão')
            ->assertSeeText('Vencimento')
            ->assertSeeText('Parcela')
            ->assertSeeText('Total de parcelas')
            ->assertSeeText('Valor bruto')
            ->assertSeeText('Taxa')
            ->assertSeeText('Valor líquido')
            ->assertSeeText('Compensação')
            ->assertSeeText('Observações')
            ->assertSeeText('Salvar e inserir novo');

        $bin = $this->acquirer('Bin');
        $cielo = $this->acquirer('Cielo');
        $today = today()->toDateString();
        $nearDue = today()->addDays(5)->toDateString();
        $farDue = today()->addDays(60)->toDateString();

        Livewire::test(CreateCardReconciliation::class)
            ->fillForm([
                'acquirer_id' => $bin->id,
                'payment_method' => CardPaymentMethod::Credit->value,
                'sale_number' => '403',
                'emission_date' => $today,
                'due_date' => $nearDue,
                'installment_number' => 1,
                'total_installments' => 1,
                'gross_amount_cents' => '1.000,00',
                'fee_amount_cents' => '25,00',
                'notes' => 'Primeiro lançamento',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardReconciliationResource::getUrl('index'));

        $first = CardReconciliation::query()->where('sale_number', '403')->firstOrFail();
        $this->assertSame($company->id, $first->company_id);
        $this->assertSame($bin->id, $first->acquirer_id);
        $this->assertSame(CardPaymentMethod::Credit, $first->payment_method);
        $this->assertSame(CardReconciliationStatus::Pending, $first->status);
        $this->assertSame(100000, $first->gross_amount_cents);
        $this->assertSame(2500, $first->fee_amount_cents);
        $this->assertSame(97500, $first->net_amount_cents);
        $this->assertSame('1/1', $first->installmentLabel());
        $this->assertNull($first->compensation_date);
        $this->assertNull($first->reconciled_at);

        Livewire::test(CreateCardReconciliation::class)
            ->fillForm([
                'acquirer_id' => $cielo->id,
                'payment_method' => CardPaymentMethod::Debit->value,
                'sale_number' => '500',
                'emission_date' => $today,
                'due_date' => $farDue,
                'installment_number' => 1,
                'total_installments' => 1,
                'gross_amount_cents' => '500,00',
                'fee_amount_cents' => '10,00',
                'compensation_date' => $today,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardReconciliationResource::getUrl('index'));

        $second = CardReconciliation::query()->where('sale_number', '500')->firstOrFail();
        $this->assertSame(CardPaymentMethod::Debit, $second->payment_method);
        $this->assertSame(CardReconciliationStatus::Reconciled, $second->status);
        $this->assertSame(49000, $second->net_amount_cents);
        $this->assertSame($today, $second->compensation_date->toDateString());
        $this->assertNotNull($second->reconciled_at);
        $this->assertSame($admin->id, $second->reconciled_by);

        $listResponse = $this->get("/admin/{$company->id}/card-reconciliations");
        $listHtml = $listResponse->getContent();

        $listResponse
            ->assertOk()
            ->assertSeeText('Venda - 403')
            ->assertSeeText('Venda - 500')
            ->assertSeeText('Parcela 1/1')
            ->assertSeeText('Crédito')
            ->assertSeeText('Débito')
            ->assertSee('images/acquirers/bin.svg', false)
            ->assertSee('images/acquirers/cielo.svg', false)
            ->assertSeeText('R$ 1.000,00')
            ->assertSeeText('R$ 25,00')
            ->assertSeeText('R$ 975,00')
            ->assertSeeText('R$ 500,00')
            ->assertSeeText('R$ 10,00')
            ->assertSeeText('R$ 490,00');

        $this->assertMatchesRegularExpression('/data-summary="total">\s*2\s*</', $listHtml);
        $this->assertMatchesRegularExpression('/data-summary="gross">\s*'.preg_quote('R$ 1.500,00', '/').'\s*</', $listHtml);
        $this->assertMatchesRegularExpression('/data-summary="fees">\s*'.preg_quote('R$ 35,00', '/').'\s*</', $listHtml);
        $this->assertMatchesRegularExpression('/data-summary="net">\s*'.preg_quote('R$ 1.465,00', '/').'\s*</', $listHtml);

        Livewire::test(ListCardReconciliations::class)
            ->assertCanSeeTableRecords([$first, $second])
            ->set('methodFilter', CardPaymentMethod::Debit->value)
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first])
            ->set('methodFilter', '')
            ->set('acquirerFilter', $bin->id)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->set('acquirerFilter', '')
            ->set('statusFilter', CardReconciliationStatus::Reconciled->value)
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first])
            ->set('statusFilter', '')
            ->set('tableSearch', '403')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->set('tableSearch', '')
            ->set('periodFilter', 'next_30')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->call('toggleCadastroColumn', 'fee_amount_cents')
            ->call('resetCadastroColumns');

        Livewire::test(EditCardReconciliation::class, ['record' => $first->getRouteKey()])
            ->assertFormSet(['sale_number' => '403'])
            ->fillForm([
                'gross_amount_cents' => '1.200,00',
                'fee_amount_cents' => '30,00',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardReconciliationResource::getUrl('index'));

        $first->refresh();
        $this->assertSame(120000, $first->gross_amount_cents);
        $this->assertSame(3000, $first->fee_amount_cents);
        $this->assertSame(117000, $first->net_amount_cents);

        Livewire::test(EditCardReconciliation::class, ['record' => $second->getRouteKey()])
            ->fillForm(['compensation_date' => null])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardReconciliationResource::getUrl('index'));

        $second->refresh();
        $this->assertSame(CardReconciliationStatus::Pending, $second->status);
        $this->assertNull($second->compensation_date);
        $this->assertNull($second->reconciled_at);
        $this->assertNull($second->reconciled_by);
    }

    public function test_reconcile_bulk_and_single_actions_and_read_only_permissions(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $pending1 = $this->cardRecord($company, $bin, ['sale_number' => '601']);
        $pending2 = $this->cardRecord($company, $bin, ['sale_number' => '602']);
        $reconciled = $this->cardRecord($company, $bin, [
            'sale_number' => '603',
            'compensation_date' => '2026-12-01',
            'status' => CardReconciliationStatus::Reconciled->value,
            'reconciled_at' => now()->subDay(),
            'reconciled_by' => $admin->id,
        ]);

        Livewire::test(ListCardReconciliations::class)
            ->assertTableActionVisible('reconcile', $pending1)
            ->assertTableActionHidden('reconcile', $reconciled)
            ->assertTableActionVisible('reopen', $reconciled)
            ->assertTableActionHidden('reopen', $pending1)
            ->assertTableBulkActionVisible('reconcileSelected')
            ->callTableBulkAction('reconcileSelected', collect([$pending1, $pending2, $reconciled]), data: [
                'compensation_date' => '2026-12-30',
            ])
            ->assertHasNoTableBulkActionErrors();

        foreach ([$pending1, $pending2] as $record) {
            $record->refresh();
            $this->assertSame(CardReconciliationStatus::Reconciled, $record->status);
            $this->assertSame('2026-12-30', $record->compensation_date->toDateString());
            $this->assertNotNull($record->reconciled_at);
            $this->assertSame($admin->id, $record->reconciled_by);
        }

        $reconciled->refresh();
        $this->assertSame('2026-12-01', $reconciled->compensation_date->toDateString());

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('reopen', $pending1)
            ->assertHasNoTableActionErrors();

        $pending1->refresh();
        $this->assertSame(CardReconciliationStatus::Pending, $pending1->status);
        $this->assertNull($pending1->compensation_date);
        $this->assertNull($pending1->reconciled_at);
        $this->assertNull($pending1->reconciled_by);

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('reconcile', $pending1, data: [
                'compensation_date' => '2026-12-31',
            ])
            ->assertHasNoTableActionErrors();

        $pending1->refresh();
        $this->assertSame(CardReconciliationStatus::Reconciled, $pending1->status);
        $this->assertSame('2026-12-31', $pending1->compensation_date->toDateString());

        $pending3 = $this->cardRecord($company, $bin, ['sale_number' => '604']);

        $this->actingAs($leitura);

        Livewire::test(ListCardReconciliations::class)
            ->assertTableBulkActionHidden('reconcileSelected')
            ->assertTableActionHidden('reconcile', $pending3)
            ->assertTableActionHidden('importCsv')
            ->assertTableActionHidden('generateFromSales');
    }

    public function test_csv_import_parses_rows_deduplicates_and_reports_errors(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $csv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Compensação;Observações\n"
            ."Bin;403;Crédito;10/12/2026;10/01/2027;1/3;1.000,00;25,00;;Primeira parcela\n"
            ."Clover;404;Débito;2026-12-11;2026-12-20;2/2;250,00;5,00;20/12/2026;Importado\n"
            ."Desconhecida;405;Crédito;11/12/2026;20/12/2026;1/1;100,00;0,00;;\n"
            ."Bin;406;Crédito;data-ruim;20/12/2026;1/1;100,00;0,00;;\n"
            ."Bin;407;Crédito;11/12/2026;20/12/2026;3/2;100,00;0,00;;\n";

        $service = app(CardReconciliationImportService::class);
        $result = $service->importCsv($company, $csv, $admin);

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertCount(3, $result['errors']);
        $this->assertStringContainsString('Linha 4', $result['errors'][0]);
        $this->assertStringContainsString('Linha 5', $result['errors'][1]);
        $this->assertStringContainsString('Linha 6', $result['errors'][2]);

        $binRecord = CardReconciliation::query()->where('sale_number', '403')->firstOrFail();
        $this->assertSame($this->acquirer('Bin')->id, $binRecord->acquirer_id);
        $this->assertSame(CardPaymentMethod::Credit, $binRecord->payment_method);
        $this->assertSame('2026-12-10', $binRecord->emission_date->toDateString());
        $this->assertSame('2027-01-10', $binRecord->due_date->toDateString());
        $this->assertSame(1, $binRecord->installment_number);
        $this->assertSame(3, $binRecord->total_installments);
        $this->assertSame(100000, $binRecord->gross_amount_cents);
        $this->assertSame(2500, $binRecord->fee_amount_cents);
        $this->assertSame(97500, $binRecord->net_amount_cents);
        $this->assertSame(CardReconciliationStatus::Pending, $binRecord->status);
        $this->assertSame('Primeira parcela', $binRecord->notes);
        $this->assertStringStartsWith('csv:', (string) $binRecord->external_reference);

        $cloverRecord = CardReconciliation::query()->where('sale_number', '404')->firstOrFail();
        $this->assertSame($this->acquirer('Clover')->id, $cloverRecord->acquirer_id);
        $this->assertSame(CardPaymentMethod::Debit, $cloverRecord->payment_method);
        $this->assertSame('2026-12-11', $cloverRecord->emission_date->toDateString());
        $this->assertSame(2, $cloverRecord->installment_number);
        $this->assertSame(2, $cloverRecord->total_installments);
        $this->assertSame(25000, $cloverRecord->gross_amount_cents);
        $this->assertSame(500, $cloverRecord->fee_amount_cents);
        $this->assertSame(24500, $cloverRecord->net_amount_cents);
        $this->assertSame(CardReconciliationStatus::Reconciled, $cloverRecord->status);
        $this->assertSame('2026-12-20', $cloverRecord->compensation_date->toDateString());
        $this->assertNotNull($cloverRecord->reconciled_at);
        $this->assertSame($admin->id, $cloverRecord->reconciled_by);

        $secondResult = $service->importCsv($company, $csv, $admin);
        $this->assertSame(0, $secondResult['imported']);
        $this->assertSame(2, $secondResult['duplicates']);
        $this->assertCount(3, $secondResult['errors']);
        $this->assertSame(2, CardReconciliation::query()->count());

        try {
            $service->importCsv($company, "Nome;Valor\nX;1\n", $admin);
            $this->fail('Era esperado erro de colunas obrigatórias.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Colunas obrigatórias ausentes', $exception->getMessage());
        }

        Storage::fake('local');
        $uiCsv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Compensação;Observações\n"
            ."Ton;900;Crédito;15/12/2026;15/01/2027;1/1;300,00;6,00;;Via tela\n";

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('importCsv', data: [
                'file' => [UploadedFile::fake()->createWithContent('cartoes.csv', $uiCsv)],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Importação concluída');

        $tonRecord = CardReconciliation::query()->where('sale_number', '900')->firstOrFail();
        $this->assertSame($this->acquirer('Ton')->id, $tonRecord->acquirer_id);
        $this->assertSame(29400, $tonRecord->net_amount_cents);
    }

    public function test_generate_from_sales_creates_installments_and_skips_non_card_and_duplicates(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $debit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Débito')->firstOrFail();
        $pix = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->firstOrFail();
        $customer = $this->customer($company, 'Cliente Cartão');

        $creditSale = $this->sale($company, $customer, $credit, 1, 10000, 3, '2026-12-01', '2026-12-30', 30);
        $debitSale = $this->sale($company, $customer, $debit, 2, 5000, 1, '2026-12-02', '2026-12-02', 30);
        $this->sale($company, $customer, $pix, 3, 7000, 1, '2026-12-03', '2026-12-03', 30);
        $this->sale($company, $customer, $credit, 4, 8000, 2, '2026-12-04', '2027-01-04', 30, confirmed: false);

        $service = app(CardReconciliationService::class);
        $result = $service->generateFromSales($company, $bin, $admin);

        $this->assertSame(4, $result['created']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame(4, CardReconciliation::query()->count());

        $installments = CardReconciliation::query()
            ->where('sale_id', $creditSale->id)
            ->orderBy('installment_number')
            ->get();

        $this->assertCount(3, $installments);
        $this->assertSame([3334, 3333, 3333], $installments->pluck('gross_amount_cents')->all());
        $this->assertSame(10000, $installments->sum('gross_amount_cents'));
        $this->assertSame(['2026-12-30', '2027-01-29', '2027-02-28'], $installments->map(fn (CardReconciliation $item): string => $item->due_date->toDateString())->all());
        $this->assertSame([1, 2, 3], $installments->pluck('installment_number')->all());
        $this->assertSame([3, 3, 3], $installments->pluck('total_installments')->all());
        $this->assertSame('2026-12-01', $installments->first()->emission_date->toDateString());
        $this->assertSame(CardPaymentMethod::Credit, $installments->first()->payment_method);
        $this->assertSame('1', $installments->first()->sale_number);
        $this->assertSame($bin->id, $installments->first()->acquirer_id);
        $this->assertSame(0, $installments->first()->fee_amount_cents);
        $this->assertSame($installments->first()->gross_amount_cents, $installments->first()->net_amount_cents);
        $this->assertSame(CardReconciliationStatus::Pending, $installments->first()->status);
        $this->assertStringStartsWith('sale:', (string) $installments->first()->external_reference);

        $debitRecord = CardReconciliation::query()->where('sale_id', $debitSale->id)->firstOrFail();
        $this->assertSame(5000, $debitRecord->gross_amount_cents);
        $this->assertSame(CardPaymentMethod::Debit, $debitRecord->payment_method);
        $this->assertSame('2026-12-02', $debitRecord->due_date->toDateString());

        $second = $service->generateFromSales($company, $bin, $admin);
        $this->assertSame(0, $second['created']);
        $this->assertSame(4, $second['skipped']);
        $this->assertSame(4, CardReconciliation::query()->count());

        // Ação "Gerar de vendas" na listagem.
        $newSale = $this->sale($company, $customer, $credit, 5, 1500, 1, '2026-12-05', '2027-01-05', 30);

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('generateFromSales', data: [
                'acquirer_id' => $bin->id,
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Geração concluída');

        $generated = CardReconciliation::query()->where('sale_id', $newSale->id)->firstOrFail();
        $this->assertSame(1500, $generated->gross_amount_cents);
        $this->assertSame($bin->id, $generated->acquirer_id);
    }

    public function test_card_reconciliation_is_scoped_by_company_and_policies_enforce_roles(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $otherAdmin = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();

        $bin = $this->acquirer('Bin');
        $local = $this->cardRecord($company, $bin, ['sale_number' => 'LOCAL-1']);
        $foreign = $this->cardRecord($otherCompany, $bin, ['sale_number' => 'FOREIGN-1']);

        $this->actingAs($financeiro)->get("/admin/{$company->id}/card-reconciliations")->assertOk();
        $this->actingAs($financeiro)->get("/admin/{$company->id}/card-reconciliations/create")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/card-reconciliations")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/card-reconciliations/create")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/card-reconciliations")->assertForbidden();

        $this->actingAs($otherAdmin)
            ->get("/admin/{$otherCompany->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('FOREIGN-1')
            ->assertDontSeeText('LOCAL-1');

        $otherAcquirersHtml = $this->actingAs($otherAdmin)
            ->get("/admin/{$otherCompany->id}/acquirers")
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*12\s*</', $otherAcquirersHtml);

        $this->setUpTenant($company, $admin);
        $this->actingAs($admin);

        Livewire::test(ListCardReconciliations::class)
            ->assertCanSeeTableRecords([$local])
            ->assertCanNotSeeTableRecords([$foreign]);

        $acquirerPolicy = new AcquirerPolicy;
        $this->assertTrue($acquirerPolicy->update($financeiro, $bin));
        $this->assertFalse($acquirerPolicy->update($leitura, $bin));
        $this->assertTrue($acquirerPolicy->forceDelete($admin, $this->acquirer('Ton')));
        $this->assertFalse($acquirerPolicy->forceDelete($admin, $bin));

        $cardPolicy = new CardReconciliationPolicy;
        $this->assertTrue($cardPolicy->update($financeiro, $local));
        $this->assertFalse($cardPolicy->update($leitura, $local));
        $this->assertFalse($cardPolicy->update($admin, $foreign));
    }

    private function setUpTenant(Company $company, User $user): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
    }

    private function acquirer(string $name): Acquirer
    {
        return Acquirer::query()->where('name', $name)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function cardRecord(Company $company, Acquirer $acquirer, array $attributes = []): CardReconciliation
    {
        static $sequence = 0;
        $sequence++;

        return CardReconciliation::create(array_merge([
            'company_id' => $company->id,
            'acquirer_id' => $acquirer->id,
            'sale_number' => (string) (100 + $sequence),
            'payment_method' => CardPaymentMethod::Credit->value,
            'emission_date' => '2026-12-01',
            'due_date' => '2027-01-01',
            'installment_number' => 1,
            'total_installments' => 1,
            'gross_amount_cents' => 10000,
            'fee_amount_cents' => 500,
            'status' => CardReconciliationStatus::Pending->value,
        ], $attributes));
    }

    private function customer(Company $company, string $name): Customer
    {
        return $company->customers()->create([
            'name' => $name,
            'person_type' => PersonType::Individual->value,
            'is_active' => true,
        ]);
    }

    private function sale(
        Company $company,
        Customer $customer,
        PaymentMethod $paymentMethod,
        int $number,
        int $totalCents,
        int $installments,
        string $issueDate,
        string $firstDueDate,
        int $intervalDays,
        bool $confirmed = true,
    ): Sale {
        return Sale::create([
            'company_id' => $company->id,
            'number' => $number,
            'customer_id' => $customer->id,
            'payment_method_id' => $paymentMethod->id,
            'issue_date' => $issueDate,
            'installments' => $installments,
            'first_due_date' => $firstDueDate,
            'interval_days' => $intervalDays,
            'total_cents' => $totalCents,
            'products_total_cents' => $totalCents,
            'confirmed_at' => $confirmed ? now() : null,
        ]);
    }
}
