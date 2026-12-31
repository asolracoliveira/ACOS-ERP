<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AnticipationMode;
use App\Modules\Financeiro\Enums\CardFeeBearer;
use App\Modules\Financeiro\Enums\CardPaymentMethod;
use App\Modules\Financeiro\Enums\CardReconciliationStatus;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Enums\FinancialEntryType;
use App\Modules\Financeiro\Enums\SettlementPlan;
use App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource;
use App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource\Pages\CreateAcquirerBrand;
use App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource\Pages\EditAcquirerBrand;
use App\Modules\Financeiro\Filament\Resources\AcquirerBrandResource\Pages\ListAcquirerBrands;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\CreateAcquirer;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\EditAcquirer;
use App\Modules\Financeiro\Filament\Resources\AcquirerResource\Pages\ListAcquirers;
use App\Modules\Financeiro\Filament\Resources\CardBrandResource;
use App\Modules\Financeiro\Filament\Resources\CardBrandResource\Pages\CreateCardBrand;
use App\Modules\Financeiro\Filament\Resources\CardBrandResource\Pages\EditCardBrand;
use App\Modules\Financeiro\Filament\Resources\CardBrandResource\Pages\ListCardBrands;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\CreateCardReconciliation;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\EditCardReconciliation;
use App\Modules\Financeiro\Filament\Resources\CardReconciliationResource\Pages\ListCardReconciliations;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\AcquirerBrand;
use App\Modules\Financeiro\Models\AcquirerFee;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Financeiro\Models\CardReconciliation;
use App\Modules\Financeiro\Models\CardReconciliationSchedule;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\Financeiro\Policies\AcquirerBrandPolicy;
use App\Modules\Financeiro\Policies\AcquirerPolicy;
use App\Modules\Financeiro\Policies\CardBrandPolicy;
use App\Modules\Financeiro\Policies\CardReconciliationPolicy;
use App\Modules\Financeiro\Services\CardReconciliationImportService;
use App\Modules\Financeiro\Services\CardReconciliationReportService;
use App\Modules\Financeiro\Services\CardReconciliationService;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages\CreateSalesOrder;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages\ListSalesOrders;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Policies\SalesOrderPolicy;
use App\Modules\Vendas\Services\SaleService;
use App\Support\BrazilianBusinessDays;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class CardReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_acquirer_brand_catalog_is_seeded_and_companies_start_without_configured_acquirers(): void
    {
        $this->assertSame(13, AcquirerBrand::query()->count());
        $this->assertSame(13, AcquirerBrand::query()->where('is_active', true)->count());
        $this->assertSame(0, Acquirer::query()->count());

        foreach (['Bin', 'Cielo', 'Clover', 'Getnet', 'InfinitePay', 'Mercado Pago', 'PagBank', 'Rede', 'SafraPay', 'Stone', 'SumUp', 'Ton', 'PayPal'] as $name) {
            $this->assertDatabaseHas('acquirer_brands', ['name' => $name, 'is_active' => true]);
        }

        $bin = AcquirerBrand::query()->where('name', 'Bin')->firstOrFail();
        $clover = AcquirerBrand::query()->where('name', 'Clover')->firstOrFail();
        $ton = AcquirerBrand::query()->where('name', 'Ton')->firstOrFail();
        $paypal = AcquirerBrand::query()->where('name', 'PayPal')->firstOrFail();

        $this->assertSame('1', $bin->code);
        $this->assertSame('12', $ton->code);
        $this->assertSame('13', $paypal->code);
        $this->assertSame('images/acquirers/paypal.svg', $paypal->logo);
        $this->assertFileExists(public_path($paypal->logo));
        $this->assertSame('images/acquirers/bin.svg', $bin->logo);
        $this->assertSame('images/acquirers/clover.png', $clover->logo);
        $this->assertStringContainsString('images/acquirers/bin.svg', (string) $bin->logoUrl());
        $this->assertFileExists(public_path($bin->logo));
        $this->assertFileExists(public_path($clover->logo));

        $options = AcquirerBrand::activeOptions();
        $this->assertCount(13, $options);
        $this->assertArrayHasKey($bin->id, $options);
        $this->assertStringContainsString('<img', $options[$bin->id]);
        $this->assertStringContainsString('images/acquirers/bin.svg', $options[$bin->id]);
        $this->assertStringContainsString('Bin', $options[$bin->id]);
        $this->assertStringContainsString('Clover', $options[$clover->id]);

        $bin->update(['is_active' => false]);
        $this->assertCount(12, AcquirerBrand::activeOptions());
        $this->assertArrayNotHasKey($bin->id, AcquirerBrand::activeOptions());
        $this->assertArrayHasKey($bin->id, AcquirerBrand::activeOptions($bin));
    }

    public function test_acquirer_brand_catalog_follows_standard_layout_and_crud_with_logo_upload(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $response = $this->get("/admin/{$company->id}/acquirer-brands");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Catálogo de adquirentes')
            ->assertSeeText('Nova marca')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar por Nome ou Código', false)
            ->assertSee('acos-columns-panel', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*13\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*13\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $html);

        Livewire::test(ListAcquirerBrands::class)
            ->set('tableSearch', 'Clover')
            ->assertSeeText('Clover')
            ->assertSee('images/acquirers/clover.png', false)
            ->set('tableSearch', 'InfinitePay')
            ->assertSeeText('InfinitePay')
            ->assertDontSeeText('Clover');

        $this->get("/admin/{$company->id}/acquirer-brands/create")
            ->assertOk()
            ->assertSeeText('Nova marca')
            ->assertSeeText('Dados da marca')
            ->assertSeeText('Marca')
            ->assertSeeText('Código')
            ->assertSeeText('Ativo')
            ->assertSeeText('Logo')
            ->assertSeeText('Salvar e inserir novo');

        Livewire::test(CreateAcquirerBrand::class)
            ->fillForm([
                'code' => '14',
                'name' => 'Nova Marca',
                'is_active' => true,
                'logo_upload' => UploadedFile::fake()->image('logo.png', 64, 64),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerBrandResource::getUrl('index'));

        $brand = AcquirerBrand::query()->where('name', 'Nova Marca')->firstOrFail();
        $this->assertSame('14', $brand->code);
        $this->assertStringStartsWith('acquirer-logos/', (string) $brand->logo);
        Storage::disk('public')->assertExists($brand->logo);
        $this->assertStringContainsString('acquirer-logos/', (string) $brand->logoUrl());

        Livewire::test(EditAcquirerBrand::class, ['record' => $brand->getRouteKey()])
            ->assertFormSet(['name' => 'Nova Marca', 'code' => '14'])
            ->fillForm(['name' => 'Nova Marca Editada', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerBrandResource::getUrl('index'));

        $brand->refresh();
        $this->assertSame('Nova Marca Editada', $brand->name);
        $this->assertFalse($brand->is_active);

        $bin = AcquirerBrand::query()->where('name', 'Bin')->firstOrFail();
        Livewire::test(EditAcquirerBrand::class, ['record' => $bin->getRouteKey()])
            ->assertFormSet(['name' => 'Bin', 'code' => '1'])
            ->fillForm(['name' => 'Bin Editado'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerBrandResource::getUrl('index'));

        $this->assertSame('Bin Editado', $bin->fresh()->name);
        $this->assertSame('images/acquirers/bin.svg', $bin->fresh()->logo);
    }

    public function test_card_brand_catalog_follows_standard_layout_and_crud(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $response = $this->get("/admin/{$company->id}/card-brands");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Catálogo de bandeiras')
            ->assertSeeText('Nova bandeira')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('American Express')
            ->assertSeeText('Elo')
            ->assertSeeText('Diners Club')
            ->assertSeeText('Alelo')
            ->assertSeeText('Apple Pay')
            ->assertSee('images/card_brands/elo.png', false)
            ->assertSee('Buscar por Nome ou Código', false)
            ->assertSee('acos-columns-panel', false);

        $this->assertDatabaseHas('card_brands', ['code' => '018', 'name' => 'Senff', 'logo' => 'images/card_brands/senff.png']);
        $this->assertDatabaseMissing('card_brands', ['name' => 'Sênior']);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*21\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*21\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $html);

        $this->assertSame(21, CardBrand::query()->count());
        $this->assertDatabaseMissing('card_brands', ['name' => 'Sodexo']);
        $this->assertSame([
            ['code' => '001', 'name' => 'American Express'],
            ['code' => '002', 'name' => 'Visa'],
            ['code' => '003', 'name' => 'Mastercard'],
            ['code' => '004', 'name' => 'Elo'],
        ], CardBrand::query()->whereIn('code', ['001', '002', '003', '004'])->orderBy('code')->get(['code', 'name'])->map->toArray()->all());

        foreach (CardBrand::query()->get() as $cardBrand) {
            $this->assertNotNull($cardBrand->logo, "Logo ausente para {$cardBrand->name}");
            $this->assertFileExists(public_path($cardBrand->logo), "Arquivo de logo ausente para {$cardBrand->name}");
            $this->assertStringContainsString('images/card_brands/', (string) $cardBrand->logoUrl());
            $dimensions = getimagesize(public_path($cardBrand->logo));
            $this->assertIsArray($dimensions, "Logo inválida para {$cardBrand->name}");
            $this->assertSame($dimensions[0], $dimensions[1], "Logo não quadrada para {$cardBrand->name}");
        }

        Livewire::test(ListCardBrands::class)
            ->set('tableSearch', 'Elo')
            ->assertSeeText('Elo')
            ->assertDontSeeText('Visa')
            ->set('tableSearch', '004')
            ->assertSeeText('Elo')
            ->set('tableSearch', 'American')
            ->assertSeeText('American Express')
            ->set('tableSearch', 'Visa')
            ->assertSeeText('Visa')
            ->assertSee('images/card_brands/visa.png', false)
            ->set('tableSearch', 'Mastercard')
            ->assertSeeText('Mastercard')
            ->assertSee('images/card_brands/mastercard.png', false)
            ->set('tableSearch', 'Pix')
            ->assertSeeText('Pix')
            ->assertSee('images/card_brands/pix.png', false)
            ->set('tableSearch', 'Hipercard')
            ->assertSeeText('Hipercard')
            ->assertSee('images/card_brands/hipercard.png', false)
            ->set('tableSearch', 'samsungpay')
            ->assertSeeText('Samsung Pay')
            ->assertSee('images/card_brands/samsungpay.png', false)
            ->set('tableSearch', 'pluxee')
            ->assertSeeText('Pluxee')
            ->assertSee('images/card_brands/pluxee.png', false)
            ->set('tableSearch', 'senff')
            ->assertSeeText('Senff')
            ->assertSee('images/card_brands/senff.png', false)
            ->set('tableSearch', 'ticket')
            ->assertSeeText('Ticket')
            ->assertSee('images/card_brands/ticket.png', false);

        $this->get("/admin/{$company->id}/card-brands/create")
            ->assertOk()
            ->assertSeeText('Nova bandeira')
            ->assertSeeText('Dados da bandeira')
            ->assertSeeText('Bandeira')
            ->assertSeeText('Código')
            ->assertSeeText('Ativo')
            ->assertSeeText('Salvar e inserir novo');

        Livewire::test(CreateCardBrand::class)
            ->fillForm([
                'name' => 'Hipercard Plus',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardBrandResource::getUrl('index'));

        $hipercard = CardBrand::query()->where('name', 'Hipercard Plus')->firstOrFail();
        $this->assertSame('023', $hipercard->code);
        $this->assertTrue($hipercard->is_active);

        Livewire::test(EditCardBrand::class, ['record' => $hipercard->getRouteKey()])
            ->assertFormSet(['name' => 'Hipercard Plus', 'code' => '023'])
            ->fillForm(['name' => 'Hipercard Plus Editado', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardBrandResource::getUrl('index'));

        $hipercard->refresh();
        $this->assertSame('Hipercard Plus Editado', $hipercard->name);
        $this->assertFalse($hipercard->is_active);

        $brand = AcquirerBrand::query()->where('name', 'Bin')->firstOrFail();
        $acquirer = Acquirer::create([
            'company_id' => $company->id,
            'acquirer_brand_id' => $brand->id,
            'name' => 'Bin Teste',
            'code' => '1',
            'is_active' => true,
        ]);
        $acquirer->cardBrands()->attach($hipercard->id);

        $policy = new CardBrandPolicy;
        $this->assertFalse($policy->forceDelete($admin, $hipercard));
        $this->assertTrue($policy->forceDelete($admin, CardBrand::query()->where('name', 'Elo')->firstOrFail()));
    }

    public function test_company_acquirers_are_activated_from_catalog_with_multiple_instances_and_fees(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $otherAdmin = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertSame(0, Acquirer::query()->where('company_id', $company->id)->count());

        $response = $this->get("/admin/{$company->id}/acquirers");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Adquirentes')
            ->assertSeeText('Novo adquirente')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar por Nome, Código ou Apelido no CSV', false)
            ->assertSee('acos-columns-panel', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*0\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*0\s*</', $html);

        $this->get("/admin/{$company->id}/acquirers/create")
            ->assertOk()
            ->assertSeeText('Novo adquirente')
            ->assertSeeText('Dados do adquirente')
            ->assertSeeText('Adquirente do catálogo')
            ->assertSeeText('Nome exibido')
            ->assertSeeText('Código')
            ->assertSeeText('Apelido no CSV')
            ->assertSeeText('Ativo')
            ->assertSeeText('Parcelamento')
            ->assertSeeText('Limite de parcelas')
            ->assertSeeText('Dias úteis (D+N)')
            ->assertSeeText('Plano de recebimento')
            ->assertSeeText('Antecipação')
            ->assertSeeText('Taxas por tipo e parcelas')
            ->assertSeeText('PIX da maquininha')
            ->assertSeeText('Bandeiras')
            ->assertSeeText('Salvar e inserir novo')
            ->assertDontSeeText('Administradora');

        $infinitePay = AcquirerBrand::query()->where('name', 'InfinitePay')->firstOrFail();
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $elo = CardBrand::query()->where('name', 'Elo')->firstOrFail();

        Livewire::test(CreateAcquirer::class)
            ->fillForm(['acquirer_brand_id' => $infinitePay->id])
            ->assertFormSet(['name' => 'InfinitePay'])
            ->fillForm([
                'acquirer_brand_id' => $infinitePay->id,
                'name' => 'InfinityPay Tap',
                'code' => '13',
                'csv_alias' => 'InfinityPay',
                'is_active' => true,
                'allows_installments' => true,
                'max_installments' => 12,
                'repayment_days' => 30,
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 3,
                        'fee_percent' => '3,25',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 4,
                        'installment_to' => 6,
                        'fee_percent' => '4,50',
                        'fee_bearer' => CardFeeBearer::Customer->value,
                        'is_active' => true,
                    ],
                    [
                        'card_type' => CardPaymentMethod::Pix->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '1,10',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                    ],
                ],
                'cardBrands' => [$visa->id, $mastercard->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $tap = Acquirer::query()->where('name', 'InfinityPay Tap')->firstOrFail();
        $this->assertSame($company->id, $tap->company_id);
        $this->assertSame($infinitePay->id, $tap->acquirer_brand_id);
        $this->assertSame('13', $tap->code);
        $this->assertSame('InfinityPay', $tap->csv_alias);
        $this->assertTrue($tap->allows_installments);
        $this->assertSame(12, $tap->max_installments);
        $this->assertSame(30, $tap->repayment_days);
        $this->assertStringContainsString('images/acquirers/infinitepay.png', (string) $tap->logoUrl());
        $this->assertSame(
            ['Mastercard', 'Visa'],
            $tap->cardBrands()->pluck('name')->all(),
        );

        $tapFees = $tap->fees()->get();
        $this->assertCount(3, $tapFees);
        $firstFee = $tapFees->first(fn (AcquirerFee $fee): bool => $fee->card_type === CardPaymentMethod::Credit && $fee->installment_from === 1);
        $secondFee = $tapFees->first(fn (AcquirerFee $fee): bool => $fee->card_type === CardPaymentMethod::Credit && $fee->installment_from === 4);
        $pixFee = $tapFees->first(fn (AcquirerFee $fee): bool => $fee->card_type === CardPaymentMethod::Pix);
        $this->assertNotNull($firstFee);
        $this->assertNotNull($secondFee);
        $this->assertNotNull($pixFee);
        $this->assertSame('3.25', (string) $firstFee->fee_percent);
        $this->assertSame(CardFeeBearer::Merchant, $firstFee->fee_bearer);
        $this->assertSame('4.50', (string) $secondFee->fee_percent);
        $this->assertSame(CardFeeBearer::Customer, $secondFee->fee_bearer);
        $this->assertSame(3, $firstFee->installment_to);
        $this->assertSame(6, $secondFee->installment_to);
        $this->assertSame('1.10', (string) $pixFee->fee_percent);
        $this->assertSame(CardFeeBearer::Merchant, $pixFee->fee_bearer);
        $this->assertSame(CardPaymentMethod::Pix, $pixFee->card_type);
        $this->assertSame(1, $pixFee->installment_to);

        Livewire::test(CreateAcquirer::class)
            ->fillForm(['acquirer_brand_id' => $infinitePay->id])
            ->fillForm([
                'acquirer_brand_id' => $infinitePay->id,
                'name' => 'InfinityPay Link',
                'code' => '14',
                'csv_alias' => 'InfinityPay Link',
                'is_active' => true,
                'allows_installments' => true,
                'max_installments' => 6,
                'repayment_days' => 30,
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 6,
                        'fee_percent' => '5,25',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                    ],
                ],
                'cardBrands' => [$visa->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $link = Acquirer::query()->where('name', 'InfinityPay Link')->firstOrFail();
        $this->assertSame($company->id, $link->company_id);
        $this->assertSame($infinitePay->id, $link->acquirer_brand_id);
        $this->assertSame('InfinityPay Link', $link->csv_alias);
        $this->assertStringContainsString('images/acquirers/infinitepay.png', (string) $link->logoUrl());
        $this->assertSame(2, Acquirer::query()->where('company_id', $company->id)->where('acquirer_brand_id', $infinitePay->id)->count());

        $options = Acquirer::activeOptions(null, $company);
        $this->assertCount(2, $options);
        $this->assertArrayHasKey($tap->id, $options);
        $this->assertArrayHasKey($link->id, $options);
        $this->assertStringContainsString('images/acquirers/infinitepay.png', $options[$tap->id]);
        $this->assertStringContainsString('InfinityPay Tap', $options[$tap->id]);
        $this->assertStringContainsString('InfinityPay Link', $options[$link->id]);
        $this->assertCount(0, Acquirer::activeOptions(null, $otherCompany));

        $listResponse = $this->get("/admin/{$company->id}/acquirers");
        $listHtml = $listResponse->getContent();
        $listResponse
            ->assertOk()
            ->assertSeeText('InfinityPay Tap')
            ->assertSeeText('InfinityPay Link')
            ->assertSee('images/acquirers/infinitepay.png', false);
        $this->assertMatchesRegularExpression('/data-summary="total">\s*2\s*</', $listHtml);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*2\s*</', $listHtml);

        Livewire::test(ListAcquirers::class)
            ->set('tableSearch', 'InfinityPay')
            ->assertSeeText('InfinityPay Tap')
            ->assertSeeText('InfinityPay Link')
            ->set('tableSearch', 'Tap')
            ->assertSeeText('InfinityPay Tap')
            ->assertDontSeeText('InfinityPay Link')
            ->set('tableSearch', '14')
            ->assertSeeText('InfinityPay Link')
            ->assertDontSeeText('InfinityPay Tap');

        Livewire::test(EditAcquirer::class, ['record' => $tap->getRouteKey()])
            ->assertFormSet([
                'name' => 'InfinityPay Tap',
                'code' => '13',
                'csv_alias' => 'InfinityPay',
            ])
            ->fillForm([
                'name' => 'InfinityPay Tap',
                'max_installments' => 6,
                'repayment_days' => 15,
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 3,
                        'fee_percent' => '3,99',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                    ],
                ],
                'cardBrands' => [$elo->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(AcquirerResource::getUrl('index'));

        $tap->refresh();
        $this->assertSame(6, $tap->max_installments);
        $this->assertSame(15, $tap->repayment_days);
        $this->assertCount(1, $tap->fees()->get());
        $updatedFee = $tap->fees()->firstOrFail();
        $this->assertSame('3.99', (string) $updatedFee->fee_percent);
        $this->assertSame(CardFeeBearer::Merchant, $updatedFee->fee_bearer);
        $this->assertSame(['Elo'], $tap->cardBrands()->pluck('name')->all());

        $link->update(['is_active' => false]);
        $this->assertCount(1, Acquirer::activeOptions(null, $company));
        $this->assertCount(2, Acquirer::activeOptions($link, $company));

        // Outra empresa enxerga o catálogo global, mas não os adquirentes configurados da primeira.
        $this->setUpTenant($otherCompany, $otherAdmin);
        $otherResponse = $this->get("/admin/{$otherCompany->id}/acquirers");
        $otherHtml = $otherResponse->getContent();
        $otherResponse
            ->assertOk()
            ->assertDontSeeText('InfinityPay Tap')
            ->assertDontSeeText('InfinityPay Link');
        $this->assertMatchesRegularExpression('/data-summary="total">\s*0\s*</', $otherHtml);
        $this->assertMatchesRegularExpression('/data-summary="total">\s*13\s*</', $this->get("/admin/{$otherCompany->id}/acquirer-brands")->getContent());

        // A mesma marca pode ser ativada com o mesmo nome em outra empresa.
        $this->setUpTenant($otherCompany, $otherAdmin);
        $otherTap = Acquirer::create([
            'company_id' => $otherCompany->id,
            'acquirer_brand_id' => $infinitePay->id,
            'name' => 'InfinityPay Tap',
            'code' => '13',
            'csv_alias' => 'InfinityPay',
            'is_active' => true,
        ]);
        $this->assertSame($otherCompany->id, $otherTap->company_id);
        $this->assertCount(1, Acquirer::activeOptions(null, $otherCompany));

        $brandPolicy = new AcquirerBrandPolicy;
        $this->setUpTenant($company, $admin);
        $this->assertCount(1, Acquirer::activeOptions(null, $company));
        $this->assertFalse($brandPolicy->forceDelete($admin, $infinitePay));
        $this->assertTrue($brandPolicy->forceDelete($admin, AcquirerBrand::query()->where('name', 'Ton')->firstOrFail()));
    }

    public function test_pix_pos_fee_type_is_available_for_manual_and_csv_card_reconciliation(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertSame(['credit' => 'Crédito', 'debit' => 'Débito', 'pix' => 'PIX'], CardPaymentMethod::options());

        $bin = $this->acquirer('Bin');
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Pix->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 1.10,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);
        $bin->refresh()->load('fees');

        $pixFee = $bin->feeFor(CardPaymentMethod::Pix, 1);
        $this->assertNotNull($pixFee);
        $this->assertEqualsWithDelta(1.10, (float) $pixFee->fee_percent, 0.0001);
        $this->assertNull($bin->feeFor(CardPaymentMethod::Credit, 1));

        $today = today()->toDateString();

        $this->get("/admin/{$company->id}/card-reconciliations/create")->assertOk();

        Livewire::test(CreateCardReconciliation::class)
            ->fillForm([
                'acquirer_id' => $bin->id,
                'payment_method' => CardPaymentMethod::Pix->value,
                'sale_number' => 'PIX-1',
                'emission_date' => $today,
                'due_date' => $today,
                'installment_number' => 1,
                'total_installments' => 1,
                'gross_amount_cents' => '100,00',
                'fee_amount_cents' => '1,10',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $manual = CardReconciliation::query()->where('sale_number', 'PIX-1')->firstOrFail();
        $this->assertSame(CardPaymentMethod::Pix, $manual->payment_method);
        $this->assertEqualsWithDelta(1.10, $manual->expectedFeePercent(), 0.0001);
        $this->assertSame(0, $manual->feeDifferenceCents());

        $csv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Compensação;Observações\n"
            ."Bin;PIX-2;PIX;10/12/2026;10/12/2026;1/1;200,00;2,20;;PIX maquininha\n";

        $result = app(CardReconciliationImportService::class)->importCsv($company, $csv, $admin);

        $this->assertSame(1, $result['imported']);
        $this->assertSame([], $result['errors']);

        $imported = CardReconciliation::query()->where('sale_number', 'PIX-2')->firstOrFail();
        $this->assertSame(CardPaymentMethod::Pix, $imported->payment_method);
        $this->assertEqualsWithDelta(1.10, $imported->expectedFeePercent(), 0.0001);
        $this->assertSame(0, $imported->feeDifferenceCents());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('PIX')
            ->assertSeeText('PIX-1');
    }

    public function test_acquirer_fees_are_specific_by_card_brand_with_generic_fallback_and_edit_sync(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = AcquirerBrand::query()->where('name', 'InfinitePay')->firstOrFail();
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $elo = CardBrand::query()->where('name', 'Elo')->firstOrFail();
        $amex = CardBrand::query()->where('name', 'American Express')->firstOrFail();

        Livewire::test(CreateAcquirer::class)
            ->fillForm([
                'acquirer_brand_id' => $infinitePay->id,
                'name' => 'InfinitePay Inicial',
                'code' => '13',
                'is_active' => true,
                'allows_installments' => true,
                'max_installments' => 12,
                'repayment_days' => 30,
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Pix->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '0,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Debit->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '1,37',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$visa->id, $mastercard->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Debit->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '2,58',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$elo->id, $amex->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '3,15',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$visa->id, $mastercard->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '4,91',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$elo->id, $amex->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 3,
                        'installment_to' => 3,
                        'fee_percent' => '9,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $acquirer = Acquirer::query()->where('name', 'InfinitePay Inicial')->firstOrFail();

        $debitVisa = $acquirer->fees()->where('card_type', CardPaymentMethod::Debit->value)->where('installment_from', 1)->get()->first(fn (AcquirerFee $fee): bool => (string) $fee->fee_percent === '1.37');
        $this->assertNotNull($debitVisa);
        $this->assertSame(['Mastercard', 'Visa'], $debitVisa->cardBrands()->pluck('name')->all());

        $creditVisa = $acquirer->feeFor(CardPaymentMethod::Credit, 1, $visa);
        $creditMaster = $acquirer->feeFor(CardPaymentMethod::Credit, 1, $mastercard);
        $creditElo = $acquirer->feeFor(CardPaymentMethod::Credit, 1, $elo);
        $creditAmex = $acquirer->feeFor(CardPaymentMethod::Credit, 1, $amex);
        $this->assertNotNull($creditVisa);
        $this->assertNotNull($creditMaster);
        $this->assertNotNull($creditElo);
        $this->assertNotNull($creditAmex);
        $this->assertSame('3.15', (string) $creditVisa->fee_percent);
        $this->assertSame('3.15', (string) $creditMaster->fee_percent);
        $this->assertSame('4.91', (string) $creditElo->fee_percent);
        $this->assertSame('4.91', (string) $creditAmex->fee_percent);
        $this->assertTrue($creditVisa->is($creditMaster));
        $this->assertTrue($creditElo->is($creditAmex));

        // Sem taxa específica para 3x, usa a taxa genérica (sem bandeiras).
        $fallback = $acquirer->feeFor(CardPaymentMethod::Credit, 3, $visa);
        $this->assertNotNull($fallback);
        $this->assertSame('9.00', (string) $fallback->fee_percent);
        $this->assertTrue($fallback->cardBrands->isEmpty());

        $this->assertNull($acquirer->feeFor(CardPaymentMethod::Credit, 2, $visa));

        // Débito: Elo usa a linha dele (2,58), não a de Visa/Mastercard.
        $debitElo = $acquirer->feeFor(CardPaymentMethod::Debit, 1, $elo);
        $this->assertNotNull($debitElo);
        $this->assertSame('2.58', (string) $debitElo->fee_percent);

        // PIX é genérico (todas as bandeiras).
        $pix = $acquirer->feeFor(CardPaymentMethod::Pix, 1, $visa);
        $this->assertNotNull($pix);
        $this->assertSame('0.00', (string) $pix->fee_percent);
        $this->assertTrue($pix->cardBrands->isEmpty());

        // Edição: bandeiras da taxa são preenchidas e sincronizadas ao salvar.
        Livewire::test(EditAcquirer::class, ['record' => $acquirer->getRouteKey()])
            ->fillForm([
                'acquirer_brand_id' => $infinitePay->id,
                'name' => 'InfinitePay Inicial',
                'code' => '13',
                'is_active' => true,
                'allows_installments' => true,
                'max_installments' => 12,
                'repayment_days' => 30,
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 1,
                        'fee_percent' => '3,99',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$elo->id],
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $acquirer->refresh();
        $editedFee = $acquirer->fees()->firstOrFail();
        $this->assertSame('3.99', (string) $editedFee->fee_percent);
        $this->assertSame(['Elo'], $editedFee->cardBrands()->pluck('name')->all());
        $this->assertNotNull($acquirer->feeFor(CardPaymentMethod::Credit, 1, $elo));
        $this->assertNull($acquirer->feeFor(CardPaymentMethod::Credit, 1, $visa));
        $this->assertNull($acquirer->feeFor(CardPaymentMethod::Credit, 1));
    }

    public function test_acquirer_fee_overlap_validation_and_generate_installments_modal(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = AcquirerBrand::query()->where('name', 'InfinitePay')->firstOrFail();
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $elo = CardBrand::query()->where('name', 'Elo')->firstOrFail();

        $baseForm = [
            'acquirer_brand_id' => $infinitePay->id,
            'name' => 'InfinitePay Gerar',
            'code' => '13',
            'is_active' => true,
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 30,
        ];

        // Faixas sobrepostas para o mesmo tipo e mesma bandeira são bloqueadas.
        Livewire::test(CreateAcquirer::class)
            ->fillForm($baseForm + [
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 2,
                        'fee_percent' => '3,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$visa->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 2,
                        'installment_to' => 3,
                        'fee_percent' => '4,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$visa->id],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['fees']);

        $this->assertDatabaseMissing('acquirers', ['name' => 'InfinitePay Gerar']);

        // Botão "Gerar parcelas (1x a 12x)": pré-preenche o repeater e salva as linhas.
        Livewire::test(CreateAcquirer::class)
            ->fillForm($baseForm)
            ->callAction(
                TestAction::make('generateInstallments')->schemaComponent('fees-section'),
                data: [
                    'card_type' => CardPaymentMethod::Credit->value,
                    'card_brands' => [$visa->id, $mastercard->id],
                    'fee_bearer' => CardFeeBearer::Merchant->value,
                    'is_active' => true,
                    'rate_1' => '3,15',
                    'rate_2' => '5,39',
                    'rate_3' => '6,12',
                    'rate_4' => '6,85',
                    'rate_5' => '7,57',
                    'rate_6' => '8,28',
                    'rate_7' => '8,99',
                    'rate_8' => '9,69',
                    'rate_9' => '10,38',
                    'rate_10' => '11,06',
                    'rate_11' => '11,74',
                    'rate_12' => '12,40',
                ],
            )
            ->assertHasNoFormErrors()
            ->call('create')
            ->assertHasNoFormErrors();

        $acquirer = Acquirer::query()->where('name', 'InfinitePay Gerar')->firstOrFail();
        $creditFees = $acquirer->fees()->where('card_type', CardPaymentMethod::Credit->value)->orderBy('installment_from')->get();

        $this->assertCount(12, $creditFees);
        $this->assertSame(range(1, 12), $creditFees->pluck('installment_from')->all());
        $this->assertSame(range(1, 12), $creditFees->pluck('installment_to')->all());
        $this->assertSame(
            ['3.15', '5.39', '6.12', '6.85', '7.57', '8.28', '8.99', '9.69', '10.38', '11.06', '11.74', '12.40'],
            $creditFees->map(fn (AcquirerFee $fee): string => (string) $fee->fee_percent)->all(),
        );
        foreach ($creditFees as $fee) {
            $this->assertSame(['Mastercard', 'Visa'], $fee->cardBrands()->pluck('name')->all());
        }

        // Faixas sobrepostas com bandeiras diferentes são permitidas (Visa x Elo).
        Livewire::test(CreateAcquirer::class)
            ->fillForm(array_merge($baseForm, ['name' => 'InfinitePay Bandeiras']) + [
                'fees' => [
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 2,
                        'fee_percent' => '3,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$visa->id],
                    ],
                    [
                        'card_type' => CardPaymentMethod::Credit->value,
                        'installment_from' => 1,
                        'installment_to' => 2,
                        'fee_percent' => '4,00',
                        'fee_bearer' => CardFeeBearer::Merchant->value,
                        'is_active' => true,
                        'cardBrands' => [$elo->id],
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $branded = Acquirer::query()->where('name', 'InfinitePay Bandeiras')->firstOrFail();
        $this->assertSame(2, $branded->fees()->count());
    }

    public function test_reconciliation_and_sale_generation_use_brand_specific_fee_with_generic_fallback(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $bin->update(['allows_installments' => true, 'max_installments' => 12, 'repayment_days' => 30]);

        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $elo = CardBrand::query()->where('name', 'Elo')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $visaFee = AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 4.00,
            'fee_bearer' => CardFeeBearer::Customer->value,
            'is_active' => true,
        ]);
        $visaFee->cardBrands()->attach($visa->id);

        $eloFee = AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 5.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);
        $eloFee->cardBrands()->attach($elo->id);

        $bin->refresh()->load('fees.cardBrands');

        $visaRecord = $this->cardRecord($company, $bin, [
            'card_brand_id' => $visa->id,
            'sale_number' => 'FEE-VISA',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 4000,
        ]);
        $this->assertEqualsWithDelta(4.0, $visaRecord->expectedFeePercent(), 0.0001);
        $this->assertSame(0, $visaRecord->feeDifferenceCents());

        $eloRecord = $this->cardRecord($company, $bin, [
            'card_brand_id' => $elo->id,
            'sale_number' => 'FEE-ELO',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 5000,
        ]);
        $this->assertEqualsWithDelta(5.0, $eloRecord->expectedFeePercent(), 0.0001);
        $this->assertSame(0, $eloRecord->feeDifferenceCents());

        $masterRecord = $this->cardRecord($company, $bin, [
            'card_brand_id' => $mastercard->id,
            'sale_number' => 'FEE-MASTER',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 3000,
        ]);
        $this->assertEqualsWithDelta(3.0, $masterRecord->expectedFeePercent(), 0.0001);
        $this->assertSame(0, $masterRecord->feeDifferenceCents());

        $customer = $company->customers()->create(['name' => 'Cliente Taxa por Bandeira', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);

        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-30',
            'installments' => 1,
            'first_due_date' => '2027-01-30',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço taxa Visa',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);

        $this->assertSame($visa->id, $sale->card_brand_id);

        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame($visa->id, $record->card_brand_id);
        $this->assertSame(10417, $record->gross_amount_cents);
        $this->assertSame(417, $record->fee_amount_cents);
        $this->assertSame(10000, $record->net_amount_cents);
        $this->assertSame(10417, $record->expected_gross_amount_cents);
        $this->assertSame(417, $record->expected_fee_amount_cents);
        $this->assertSame(10000, $record->expected_net_amount_cents);
        $this->assertSame(CardFeeBearer::Customer, $record->fee_bearer);
        $this->assertEqualsWithDelta(4.0, $record->expectedFeePercent(), 0.0001);
        $this->assertNull($record->feeDifferenceCents());
        $this->assertFalse($record->hasRealized());

        $this->assertDatabaseHas('financial_entries', [
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'original_amount_cents' => 10000,
            'due_date' => '2027-01-30 00:00:00',
        ]);
    }

    public function test_card_reconciliation_follows_layout_and_crud_with_calculated_net_and_actual_rate(): void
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
            ->assertDontSeeText('Gerar de vendas')
            ->assertSee('Buscar por Venda, Adquirente, Bandeira, NSU ou Observação', false)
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
            ->assertSeeText('Bandeira')
            ->assertSeeText('Venda')
            ->assertSeeText('Emissão')
            ->assertSeeText('Vencimento')
            ->assertSeeText('Parcela')
            ->assertSeeText('Total de parcelas')
            ->assertSeeText('Valor bruto')
            ->assertSeeText('Taxa')
            ->assertSeeText('Valor líquido')
            ->assertSeeText('Taxa real (%)')
            ->assertSeeText('Compensação')
            ->assertSeeText('Observações')
            ->assertSeeText('Salvar e inserir novo');

        $bin = $this->acquirer('Bin');
        $cielo = $this->acquirer('Cielo');
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $today = today()->toDateString();
        $nearDue = today()->addDays(5)->toDateString();
        $farDue = today()->addDays(60)->toDateString();

        Livewire::test(CreateCardReconciliation::class)
            ->fillForm([
                'acquirer_id' => $bin->id,
                'payment_method' => CardPaymentMethod::Credit->value,
                'card_brand_id' => $visa->id,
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
        $this->assertSame($visa->id, $first->card_brand_id);
        $this->assertSame('Visa', $first->cardBrand?->name);
        $this->assertSame(CardPaymentMethod::Credit, $first->payment_method);
        $this->assertSame(CardReconciliationStatus::Pending, $first->status);
        $this->assertSame(100000, $first->gross_amount_cents);
        $this->assertSame(2500, $first->fee_amount_cents);
        $this->assertSame(97500, $first->net_amount_cents);
        $this->assertEqualsWithDelta(2.5, $first->actual_fee_percent, 0.0001);
        $this->assertSame('1/1', $first->installmentLabel());
        $this->assertNull($first->compensation_date);
        $this->assertNull($first->reconciled_at);

        Livewire::test(CreateCardReconciliation::class)
            ->fillForm([
                'acquirer_id' => $cielo->id,
                'payment_method' => CardPaymentMethod::Debit->value,
                'card_brand_id' => $mastercard->id,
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
        $this->assertSame($mastercard->id, $second->card_brand_id);
        $this->assertSame('Mastercard', $second->cardBrand?->name);
        $this->assertSame(CardReconciliationStatus::Reconciled, $second->status);
        $this->assertSame(49000, $second->net_amount_cents);
        $this->assertEqualsWithDelta(2.0, $second->actual_fee_percent, 0.0001);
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
            ->assertSeeText('Taxa real')
            ->assertSeeText('Comparação')
            ->assertSee('images/acquirers/bin.svg', false)
            ->assertSee('images/acquirers/cielo.svg', false)
            ->assertSeeText('Bandeira')
            ->assertSeeText('Visa')
            ->assertSeeText('Mastercard')
            ->assertSee('images/card_brands/visa.png', false)
            ->assertSee('images/card_brands/mastercard.png', false)
            ->assertSee('acos-filter-brand', false)
            ->assertSeeText('R$ 1.000,00')
            ->assertSeeText('2,50%')
            ->assertSeeText('R$ 25,00')
            ->assertSeeText('R$ 975,00')
            ->assertSeeText('R$ 500,00')
            ->assertSeeText('2,00%')
            ->assertSeeText('R$ 10,00')
            ->assertSeeText('R$ 490,00')
            ->assertSeeText('Sem taxa cadastrada');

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
            ->set('brandFilter', $visa->id)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->set('brandFilter', '')
            ->set('statusFilter', CardReconciliationStatus::Reconciled->value)
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first])
            ->set('statusFilter', '')
            ->set('tableSearch', '403')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->set('tableSearch', 'Visa')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->set('tableSearch', '')
            ->set('periodFilter', 'next_30')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->call('toggleCadastroColumn', 'comparison')
            ->call('resetCadastroColumns');

        Livewire::test(EditCardReconciliation::class, ['record' => $first->getRouteKey()])
            ->assertFormSet(['sale_number' => '403'])
            ->fillForm([
                'card_brand_id' => $mastercard->id,
                'gross_amount_cents' => '1.200,00',
                'fee_amount_cents' => '36,00',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(CardReconciliationResource::getUrl('index'));

        $first->refresh();
        $this->assertSame($mastercard->id, $first->card_brand_id);
        $this->assertSame(120000, $first->gross_amount_cents);
        $this->assertSame(3600, $first->fee_amount_cents);
        $this->assertSame(116400, $first->net_amount_cents);
        $this->assertEqualsWithDelta(3.0, $first->actual_fee_percent, 0.0001);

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
            ->assertTableActionHidden('importCsv');
    }

    public function test_import_csv_required_message_is_in_brazilian_portuguese(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $validator = validator(
            ['file' => ''],
            ['file' => 'required'],
            [],
            ['file' => 'Arquivo CSV'],
        );

        $this->assertSame('O campo Arquivo CSV é obrigatório.', $validator->errors()->first('file'));
        $this->assertSame(
            'O campo e-mail é obrigatório.',
            validator(['email' => ''], ['email' => 'required'], [], ['email' => 'e-mail'])->errors()->first('email'),
        );
        $this->assertSame(
            'O campo e-mail deve ser um endereço de e-mail válido.',
            validator(['email' => 'invalido'], ['email' => 'email'], [], ['email' => 'e-mail'])->errors()->first('email'),
        );

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('importCsv')
            ->assertHasTableActionErrors(['file']);
    }

    public function test_csv_import_handles_preamble_utf16_spreadsheet_detection_and_extra_aliases(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);
        $bin = $this->acquirer('Bin');
        $service = app(CardReconciliationImportService::class);

        // Relatório com linhas de título antes do cabeçalho e aliases alternativos.
        $csv = "Relatório de vendas - InfinitePay\n\n"
            ."Data da transação;Tipo de pagamento;Data de vencimento;Valor bruto;Taxa;Bandeira;Adquirente;Número da transação\n"
            ."29/12/2026;Crédito;29/01/2027;150,00;6,69;Mastercard;Bin;T-1\n";

        $result = $service->importCsv($company, $csv, $admin);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertSame([], $result['errors']);

        $record = CardReconciliation::query()->where('sale_number', 'T-1')->firstOrFail();
        $this->assertSame($bin->id, $record->acquirer_id);
        $this->assertSame(CardPaymentMethod::Credit, $record->payment_method);
        $this->assertSame('2026-12-29', $record->emission_date->toDateString());
        $this->assertSame('2027-01-29', $record->due_date->toDateString());
        $this->assertSame(15000, $record->gross_amount_cents);
        $this->assertSame(669, $record->fee_amount_cents);
        $this->assertSame(CardBrand::query()->where('name', 'Mastercard')->value('id'), $record->card_brand_id);

        // CSV salvo como UTF-16 LE (com BOM) e separado por tabulação.
        $utf16 = "\xFF\xFE".mb_convert_encoding(
            "Adquirente\tForma de Recebimento\tEmissão\tVencimento\tValor Bruto\tTaxa\tVenda\n"
            ."Bin\tDébito\t30/12/2026\t31/12/2026\t200,00\t4,00\tT-2\n",
            'UTF-16LE',
            'UTF-8',
        );
        $utf16Result = $service->importCsv($company, $utf16, $admin);

        $this->assertSame(1, $utf16Result['imported']);
        $this->assertSame([], $utf16Result['errors']);

        $utf16Record = CardReconciliation::query()->where('sale_number', 'T-2')->firstOrFail();
        $this->assertSame(CardPaymentMethod::Debit, $utf16Record->payment_method);
        $this->assertSame(20000, $utf16Record->gross_amount_cents);
        $this->assertSame(400, $utf16Record->fee_amount_cents);

        // Planilha XLSX/XLS renomeada para CSV gera erro claro.
        try {
            $service->importCsv($company, "PK\x03\x04conteudo-binario", $admin);
            $this->fail('Era esperado erro para planilha disfarçada de CSV.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('planilha (XLSX/XLS)', $exception->getMessage());
        }

        // Cabeçalho não reconhecido mostra os cabeçalhos encontrados e o separador detectado.
        try {
            $service->importCsv($company, "Coluna A;Coluna B\n1;2\n", $admin);
            $this->fail('Era esperado erro de colunas obrigatórias.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Colunas obrigatórias ausentes no CSV', $exception->getMessage());
            $this->assertStringContainsString('Cabeçalhos encontrados: Coluna A, Coluna B', $exception->getMessage());
            $this->assertStringContainsString('Separador detectado: ;', $exception->getMessage());
        }
    }

    public function test_csv_import_reads_infinitepay_native_report_with_default_or_selected_acquirer(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update(['allows_installments' => true, 'max_installments' => 12]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $brandFee = AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 3,
            'installment_to' => 3,
            'fee_percent' => 6.12,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);
        $brandFee->cardBrands()->attach($mastercard->id);
        $service = app(CardReconciliationImportService::class);

        $this->assertFileExists(public_path('templates/conciliacao-cartoes-modelo.csv'));
        $this->assertStringContainsString('Adquirente;Venda;Forma de Recebimento', file_get_contents(public_path('templates/conciliacao-cartoes-modelo.csv')));

        $csv = <<<'CSV'
Data e hora,Meio - Meio,Meio - Bandeira,Meio - Parcelas,Tipo - Origem,Tipo - Dados adicionais,Identificador,Status,Valor (R$),Líquido (R$),Taxa Aplicada - Valor(R$),Taxa Aplicada - Aplicada(%),Plano,NSU,Origem - Nome
23/12/2026 16:57,Crédito,mastercard,3,InfiniteTap,MV: ANTONIO CARLOS DE OLIVEIRA,284852,Aprovada,"651,77","611,89","'- 39,88",6.11,1 Dia Útil,a31268aa-7353-4d5e-bd56-1cd83b00e711,""
CSV;

        // Sem coluna Adquirente: com apenas um adquirente ativo, ele é usado automaticamente.
        $result = $service->importCsv($company, $csv, $admin);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertSame([], $result['errors']);

        $record = CardReconciliation::query()->where('sale_number', '284852')->firstOrFail();
        $this->assertSame($infinitePay->id, $record->acquirer_id);
        $this->assertSame(CardPaymentMethod::Credit, $record->payment_method);
        $this->assertSame(CardBrand::query()->where('name', 'Mastercard')->value('id'), $record->card_brand_id);
        $this->assertSame('2026-12-23', $record->emission_date->toDateString());
        $this->assertSame('2026-12-23', $record->due_date->toDateString());
        $this->assertSame(1, $record->installment_number);
        $this->assertSame(3, $record->total_installments);
        $this->assertSame(65177, $record->gross_amount_cents);
        $this->assertSame(3988, $record->fee_amount_cents);
        $this->assertSame(61189, $record->net_amount_cents);
        $this->assertEqualsWithDelta(6.12, $record->actual_fee_percent, 0.01);
        $this->assertSame(CardReconciliationStatus::Unlinked, $record->status);
        $this->assertNull($record->compensation_date);
        $this->assertSame(65177, $record->realized_gross_amount_cents);
        $this->assertSame(3988, $record->realized_fee_amount_cents);
        $this->assertSame(61189, $record->realized_net_amount_cents);
        $this->assertStringContainsString('Status: Aprovada', (string) $record->notes);
        $this->assertStringContainsString('Plano: 1 Dia Útil', (string) $record->notes);
        $this->assertStringContainsString('Origem: InfiniteTap', (string) $record->notes);
        $this->assertStringContainsString('Dados adicionais: MV: ANTONIO CARLOS DE OLIVEIRA', (string) $record->notes);
        $this->assertSame(-1, $record->feeDifferenceCents());
        $this->assertTrue($record->hasRoundingOnlyFeeDifference());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Prevista 6,12%')
            ->assertSeeText('Igual à prevista')
            ->assertDontSeeText('-R$ 0,01 abaixo');

        $duplicate = $service->importCsv($company, $csv, $admin);
        $this->assertSame(0, $duplicate['imported']);
        $this->assertSame(1, $duplicate['duplicates']);

        // Com mais de um adquirente ativo, o CSV sem coluna Adquirente exige a seleção na importação.
        $this->acquirer('Ton');

        try {
            $service->importCsv($company, $csv, $admin);
            $this->fail('Era esperado erro exigindo a seleção do adquirente.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Selecione o adquirente do arquivo na importação', $exception->getMessage());
        }

        // Selecionando o adquirente na importação (ou via parâmetro), o arquivo é importado.
        $csv2 = str_replace('284852', '284853', $csv);
        $selected = $service->importCsv($company, $csv2, $admin, $infinitePay);
        $this->assertSame(1, $selected['imported']);

        $record2 = CardReconciliation::query()->where('sale_number', '284853')->firstOrFail();
        $this->assertSame($infinitePay->id, $record2->acquirer_id);

        // Pela tela: select "Adquirente do arquivo" no modal de importação.
        Storage::fake('local');
        $invoiceCsv = str_replace('284852', '284854', $csv);

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('importCsv', data: [
                'acquirer_id' => $infinitePay->id,
                'file' => [UploadedFile::fake()->createWithContent('infinitepay.csv', $invoiceCsv)],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Importação concluída');

        $this->assertDatabaseHas('card_reconciliations', [
            'sale_number' => '284854',
            'acquirer_id' => $infinitePay->id,
        ]);
    }

    public function test_card_reconciliation_comparison_treats_one_cent_difference_as_rounding(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $belowOneCent = $this->cardRecord($company, $bin, [
            'sale_number' => 'ROUND-BELOW-1',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 2999,
        ]);
        $aboveOneCent = $this->cardRecord($company, $bin, [
            'sale_number' => 'ROUND-ABOVE-1',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 3001,
        ]);
        $belowTwoCents = $this->cardRecord($company, $bin, [
            'sale_number' => 'ROUND-BELOW-2',
            'gross_amount_cents' => 100000,
            'fee_amount_cents' => 2998,
        ]);

        $this->assertSame(-1, $belowOneCent->feeDifferenceCents());
        $this->assertSame(1, $aboveOneCent->feeDifferenceCents());
        $this->assertSame(-2, $belowTwoCents->feeDifferenceCents());
        $this->assertTrue($belowOneCent->hasRoundingOnlyFeeDifference());
        $this->assertTrue($aboveOneCent->hasRoundingOnlyFeeDifference());
        $this->assertFalse($belowTwoCents->hasRoundingOnlyFeeDifference());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Igual à prevista')
            ->assertDontSeeText('-R$ 0,01 abaixo')
            ->assertDontSeeText('+R$ 0,01 acima')
            ->assertSeeText('-R$ 0,02 abaixo');
    }

    public function test_csv_import_parses_rows_deduplicates_and_reports_errors(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);
        $binAcquirer = $this->acquirer('Bin');
        $cloverAcquirer = $this->acquirer('Clover');
        $tonAcquirer = $this->acquirer('Ton');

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
        $this->assertSame(2, $result['unlinked']);
        $this->assertSame(0, $result['matched']);
        $this->assertStringContainsString('Linha 4', $result['errors'][0]);
        $this->assertStringContainsString('Linha 5', $result['errors'][1]);
        $this->assertStringContainsString('Linha 6', $result['errors'][2]);

        $binRecord = CardReconciliation::query()->where('sale_number', '403')->firstOrFail();
        $this->assertSame($binAcquirer->id, $binRecord->acquirer_id);
        $this->assertSame(CardPaymentMethod::Credit, $binRecord->payment_method);
        $this->assertSame('2026-12-10', $binRecord->emission_date->toDateString());
        $this->assertSame('2027-01-10', $binRecord->due_date->toDateString());
        $this->assertSame(1, $binRecord->installment_number);
        $this->assertSame(3, $binRecord->total_installments);
        $this->assertSame(100000, $binRecord->gross_amount_cents);
        $this->assertSame(2500, $binRecord->fee_amount_cents);
        $this->assertSame(97500, $binRecord->net_amount_cents);
        $this->assertEqualsWithDelta(2.5, $binRecord->actual_fee_percent, 0.0001);
        $this->assertSame(CardReconciliationStatus::Unlinked, $binRecord->status);
        $this->assertNull($binRecord->compensation_date);
        $this->assertSame('Primeira parcela', $binRecord->notes);
        $this->assertStringStartsWith('csv:', (string) $binRecord->external_reference);
        $this->assertSame($binRecord->external_reference, $binRecord->import_reference);

        $cloverRecord = CardReconciliation::query()->where('sale_number', '404')->firstOrFail();
        $this->assertSame($cloverAcquirer->id, $cloverRecord->acquirer_id);
        $this->assertSame(CardPaymentMethod::Debit, $cloverRecord->payment_method);
        $this->assertSame('2026-12-11', $cloverRecord->emission_date->toDateString());
        $this->assertSame(2, $cloverRecord->installment_number);
        $this->assertSame(2, $cloverRecord->total_installments);
        $this->assertSame(25000, $cloverRecord->gross_amount_cents);
        $this->assertSame(500, $cloverRecord->fee_amount_cents);
        $this->assertSame(24500, $cloverRecord->net_amount_cents);
        $this->assertEqualsWithDelta(2.0, $cloverRecord->actual_fee_percent, 0.0001);
        $this->assertSame(CardReconciliationStatus::Unlinked, $cloverRecord->status);
        $this->assertNull($cloverRecord->compensation_date);
        $this->assertSame('2026-12-20', $cloverRecord->realized_compensation_date->toDateString());
        $this->assertNull($cloverRecord->reconciled_at);
        $this->assertNull($cloverRecord->reconciled_by);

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

        try {
            $service->importCsv($company, "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Valor Bruto\nBin;1;Crédito;10/12/2026;10/01/2027;100,00\n", $admin);
            $this->fail('Era esperado erro de Taxa ou Valor líquido.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('Taxa ou Valor líquido', $exception->getMessage());
        }

        Storage::fake('local');
        $uiCsv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Compensação;Observações;Bandeira\n"
            ."Ton;900;Crédito;15/12/2026;15/01/2027;1/1;300,00;6,00;;Via tela;Elo\n";

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('importCsv', data: [
                'file' => [UploadedFile::fake()->createWithContent('cartoes.csv', $uiCsv)],
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Importação concluída');

        $tonRecord = CardReconciliation::query()->where('sale_number', '900')->firstOrFail();
        $this->assertSame($tonAcquirer->id, $tonRecord->acquirer_id);
        $this->assertSame(CardBrand::query()->where('name', 'Elo')->value('id'), $tonRecord->card_brand_id);
        $this->assertSame(29400, $tonRecord->net_amount_cents);
        $this->assertEqualsWithDelta(2.0, $tonRecord->actual_fee_percent, 0.0001);
    }

    public function test_csv_import_resolves_card_brand_by_name_code_and_alias_and_reports_unknown_brand(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);
        $bin = $this->acquirer('Bin');

        $csv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Bandeira\n"
            ."Bin;801;Crédito;10/12/2026;10/01/2027;1/1;1.000,00;25,00;Visa\n"
            ."Bin;802;Crédito;10/12/2026;10/01/2027;1/1;1.000,00;25,00;master\n"
            ."Bin;803;Débito;10/12/2026;10/01/2027;1/1;1.000,00;25,00;002\n"
            ."Bin;804;Crédito;10/12/2026;10/01/2027;1/1;1.000,00;25,00;Amex\n"
            ."Bin;805;Crédito;10/12/2026;10/01/2027;1/1;1.000,00;25,00;Bandeira Inexistente\n";

        $result = app(CardReconciliationImportService::class)->importCsv($company, $csv, $admin);

        $this->assertSame(4, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('Linha 6', $result['errors'][0]);
        $this->assertStringContainsString('bandeira "Bandeira Inexistente"', $result['errors'][0]);

        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        $amex = CardBrand::query()->where('name', 'American Express')->firstOrFail();

        $this->assertSame($visa->id, CardReconciliation::query()->where('sale_number', '801')->firstOrFail()->card_brand_id);
        $this->assertSame($mastercard->id, CardReconciliation::query()->where('sale_number', '802')->firstOrFail()->card_brand_id);
        $this->assertSame($visa->id, CardReconciliation::query()->where('sale_number', '803')->firstOrFail()->card_brand_id);
        $this->assertSame($amex->id, CardReconciliation::query()->where('sale_number', '804')->firstOrFail()->card_brand_id);
        $this->assertSame(4, CardReconciliation::query()->where('acquirer_id', $bin->id)->count());

        $html = $this->get("/admin/{$company->id}/card-reconciliations")->assertOk()->getContent();
        $this->assertStringContainsString('images/card_brands/visa.png', $html);
        $this->assertStringContainsString('images/card_brands/mastercard.png', $html);
        $this->assertStringContainsString('American Express', $html);
    }

    public function test_csv_import_calculates_actual_fee_from_net_and_compares_with_registered_rates(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $bin->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 30,
        ]);

        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 2,
            'installment_to' => 6,
            'fee_percent' => 4.50,
            'fee_bearer' => CardFeeBearer::Customer->value,
            'is_active' => true,
        ]);
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Debit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 1.50,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $csv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Valor Líquido;Compensação;Observações\n"
            ."Bin;700;Crédito;10/12/2026;10/01/2027;1/1;1.000,00;962,60;;Taxa maior\n"
            ."Bin;701;Crédito;10/12/2026;10/02/2027;2/6;500,00;480,00;;Taxa menor\n"
            ."Bin;702;Débito;10/12/2026;11/12/2026;1/1;200,00;197,00;;Taxa igual\n";

        $result = app(CardReconciliationImportService::class)->importCsv($company, $csv, $admin);

        $this->assertSame(3, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertSame([], $result['errors']);

        $higher = CardReconciliation::query()->where('sale_number', '700')->firstOrFail();
        $this->assertSame(100000, $higher->gross_amount_cents);
        $this->assertSame(3740, $higher->fee_amount_cents);
        $this->assertSame(96260, $higher->net_amount_cents);
        $this->assertEqualsWithDelta(3.74, $higher->actual_fee_percent, 0.0001);
        $expectedHigher = $higher->expectedFeePercent();
        $this->assertNotNull($expectedHigher);
        $this->assertEqualsWithDelta(3.0, $expectedHigher, 0.0001);
        $this->assertSame(3000, $higher->expectedFeeCents());
        $this->assertSame(740, $higher->feeDifferenceCents());

        $lower = CardReconciliation::query()->where('sale_number', '701')->firstOrFail();
        $this->assertSame(2000, $lower->fee_amount_cents);
        $this->assertSame(48000, $lower->net_amount_cents);
        $this->assertEqualsWithDelta(4.0, $lower->actual_fee_percent, 0.0001);
        $expectedLower = $lower->expectedFeePercent();
        $this->assertNotNull($expectedLower);
        $this->assertEqualsWithDelta(4.5, $expectedLower, 0.0001);
        $this->assertSame(2250, $lower->expectedFeeCents());
        $this->assertSame(-250, $lower->feeDifferenceCents());

        $equal = CardReconciliation::query()->where('sale_number', '702')->firstOrFail();
        $this->assertEqualsWithDelta(1.5, $equal->actual_fee_percent, 0.0001);
        $expectedEqual = $equal->expectedFeePercent();
        $this->assertNotNull($expectedEqual);
        $this->assertEqualsWithDelta(1.5, $expectedEqual, 0.0001);
        $this->assertSame(0, $equal->feeDifferenceCents());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('3,74%')
            ->assertSeeText('R$ 37,40')
            ->assertSeeText('Prevista 3,00%')
            ->assertSeeText('+R$ 7,40 acima')
            ->assertSeeText('4,00%')
            ->assertSeeText('Prevista 4,50%')
            ->assertSeeText('-R$ 2,50 abaixo')
            ->assertSeeText('1,50%')
            ->assertSeeText('Prevista 1,50%')
            ->assertSeeText('Igual à prevista');
    }

    public function test_csv_matches_company_acquirer_by_display_name_or_csv_alias_in_multi_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $adminA = User::factory()->withCompany($companyA, CompanyRole::Admin)->create();
        $adminB = User::factory()->withCompany($companyB, CompanyRole::Admin)->create();
        $this->setUpTenant($companyA, $adminA);

        $infinitePay = AcquirerBrand::query()->where('name', 'InfinitePay')->firstOrFail();

        $tap = Acquirer::create([
            'company_id' => $companyA->id,
            'acquirer_brand_id' => $infinitePay->id,
            'name' => 'InfinityPay Tap',
            'code' => '1',
            'csv_alias' => 'InfinityPay',
            'is_active' => true,
            'allows_installments' => true,
            'max_installments' => 6,
        ]);
        $link = Acquirer::create([
            'company_id' => $companyA->id,
            'acquirer_brand_id' => $infinitePay->id,
            'name' => 'InfinityPay Link',
            'code' => '2',
            'csv_alias' => 'InfinityPay Link',
            'is_active' => true,
            'allows_installments' => true,
            'max_installments' => 6,
        ]);
        // Outra empresa tem configuração com o mesmo nome/apelido; não pode interferir na importação da empresa A.
        Acquirer::create([
            'company_id' => $companyB->id,
            'acquirer_brand_id' => $infinitePay->id,
            'name' => 'InfinityPay Tap',
            'code' => '1',
            'csv_alias' => 'InfinityPay',
            'is_active' => true,
        ]);

        $csv = "Adquirente;Venda;Forma de Recebimento;Emissão;Vencimento;Parcela;Valor Bruto;Taxa;Observações\n"
            ."InfinityPay;801;Crédito;10/12/2026;10/01/2027;1/1;100,00;3,00;Pelo apelido\n"
            ."InfinityPay Tap;802;Crédito;10/12/2026;10/01/2027;1/1;200,00;6,00;Pelo nome\n"
            ."InfinityPay Link;803;Crédito;10/12/2026;10/01/2027;1/1;300,00;12,00;Pelo apelido link\n"
            ."InfinitePay;804;Crédito;10/12/2026;10/01/2027;1/1;400,00;12,00;Marca sem configuracao\n";

        $result = app(CardReconciliationImportService::class)->importCsv($companyA, $csv, $adminA);

        $this->assertSame(3, $result['imported']);
        $this->assertSame(0, $result['duplicates']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('Linha 5', $result['errors'][0]);
        $this->assertStringContainsString('não configurado nesta empresa', $result['errors'][0]);

        $this->assertSame($tap->id, CardReconciliation::query()->where('sale_number', '801')->value('acquirer_id'));
        $this->assertSame($tap->id, CardReconciliation::query()->where('sale_number', '802')->value('acquirer_id'));
        $this->assertSame($link->id, CardReconciliation::query()->where('sale_number', '803')->value('acquirer_id'));
        $this->assertDatabaseMissing('card_reconciliations', ['sale_number' => '804']);

        // Empresa B não enxerga os adquirentes configurados da empresa A.
        $this->setUpTenant($companyB, $adminB);
        $this->assertSame(1, Acquirer::query()->where('company_id', $companyB->id)->count());
    }

    public function test_sale_confirmation_generates_card_reconciliation_with_absorbed_and_passed_fees(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $bin->update(['allows_installments' => true, 'max_installments' => 12, 'repayment_days' => 30]);

        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 3,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 4,
            'installment_to' => 6,
            'fee_percent' => 4.50,
            'fee_bearer' => CardFeeBearer::Customer->value,
            'is_active' => true,
        ]);
        AcquirerFee::create([
            'acquirer_id' => $bin->id,
            'card_type' => CardPaymentMethod::Debit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 1.50,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $customer = $company->customers()->create(['name' => 'Cliente Cartão', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $debit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Débito')->firstOrFail();
        $pix = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->firstOrFail();
        $service = app(SaleService::class);

        // Crédito 3x: uma linha por venda + 3 parcelas na agenda + 3 títulos no Contas a Receber.
        $order3x = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-20',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $service->addItem($order3x, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço 3x',
            'quantity' => 1,
            'unit_price_cents' => 30000,
        ]);
        $sale3x = $service->confirmOrder($order3x->refresh(), $admin);

        $this->assertSame($bin->id, $sale3x->acquirer_id);
        $this->assertSame($visa->id, $sale3x->card_brand_id);
        $this->assertSame($visa->id, $order3x->refresh()->card_brand_id);
        $record3x = CardReconciliation::query()->where('sale_id', $sale3x->id)->firstOrFail();
        $this->assertSame(1, CardReconciliation::query()->where('sale_id', $sale3x->id)->count());
        $this->assertSame($bin->id, $record3x->acquirer_id);
        $this->assertSame($visa->id, $record3x->card_brand_id);
        $this->assertSame('1', $record3x->sale_number);
        $this->assertSame(3, $record3x->total_installments);
        $this->assertSame(30000, $record3x->gross_amount_cents);
        $this->assertSame(900, $record3x->fee_amount_cents);
        $this->assertSame(29100, $record3x->net_amount_cents);
        $this->assertSame(30000, $record3x->expected_gross_amount_cents);
        $this->assertSame(900, $record3x->expected_fee_amount_cents);
        $this->assertSame(29100, $record3x->expected_net_amount_cents);
        $this->assertSame('2027-01-10', $record3x->expected_compensation_date->toDateString());
        $this->assertSame('2027-01-10', $record3x->due_date->toDateString());
        $this->assertSame(CardPaymentMethod::Credit, $record3x->payment_method);
        $this->assertSame(CardFeeBearer::Merchant, $record3x->fee_bearer);
        $this->assertSame(CardReconciliationStatus::Pending, $record3x->status);
        $this->assertEqualsWithDelta(3.0, $record3x->expectedFeePercent(), 0.0001);
        $this->assertSame("sale:{$sale3x->id}", $record3x->external_reference);
        $this->assertSame('per_installment', $record3x->settlement_plan);
        $this->assertNull($record3x->feeDifferenceCents());

        $schedules3x = $record3x->schedules()->get();
        $this->assertCount(3, $schedules3x);
        $this->assertSame([1, 2, 3], $schedules3x->pluck('installment_number')->all());
        $this->assertSame([10000, 10000, 10000], $schedules3x->pluck('expected_gross_amount_cents')->all());
        $this->assertSame([300, 300, 300], $schedules3x->pluck('expected_fee_amount_cents')->all());
        $this->assertSame([9700, 9700, 9700], $schedules3x->pluck('expected_net_amount_cents')->all());
        $this->assertSame(['2027-01-10', '2027-02-09', '2027-03-11'], $schedules3x->map(fn ($schedule): string => $schedule->due_date->toDateString())->all());
        $this->assertTrue($schedules3x->every(fn ($schedule): bool => $schedule->financial_entry_id !== null));

        $entries3x = $this->financialEntriesForCompany($company);
        $this->assertCount(3, $entries3x);
        $this->assertSame(29100, (int) $entries3x->sum('original_amount_cents'));
        $this->assertSame(['2027-01-10', '2027-02-09', '2027-03-11'], $entries3x->map(fn ($entry): string => $entry->due_date->toDateString())->all());
        $this->assertTrue($entries3x->every(fn ($entry): bool => $entry->status === FinancialEntryStatus::Open));
        $this->assertTrue($entries3x->every(fn ($entry): bool => $entry->chartAccount?->code === '1.01.02.003'));

        // Crédito 6x: cliente paga a taxa de 4,5% (bruto majorado; líquido = parcela da venda).
        $order6x = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-21',
            'installments' => 6,
            'first_due_date' => '2027-01-20',
            'interval_days' => 30,
        ]);
        $service->addItem($order6x, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço 6x',
            'quantity' => 1,
            'unit_price_cents' => 60000,
        ]);
        $sale6x = $service->confirmOrder($order6x->refresh(), $admin);
        $this->assertSame($mastercard->id, $sale6x->card_brand_id);

        $record6x = CardReconciliation::query()->where('sale_id', $sale6x->id)->firstOrFail();
        $this->assertSame(60000, $record6x->expected_net_amount_cents);
        $this->assertSame(62827, $record6x->expected_gross_amount_cents);
        $this->assertSame(2827, $record6x->expected_fee_amount_cents);
        $this->assertSame($mastercard->id, $record6x->card_brand_id);
        $this->assertSame(CardFeeBearer::Customer, $record6x->fee_bearer);
        $this->assertEqualsWithDelta(4.5, $record6x->expectedFeePercent(), 0.0001);
        $schedules6x = $record6x->schedules()->get();
        $this->assertCount(6, $schedules6x);
        $this->assertSame(62827, (int) $schedules6x->sum('expected_gross_amount_cents'));
        $this->assertSame(2827, (int) $schedules6x->sum('expected_fee_amount_cents'));
        $this->assertSame(60000, (int) $schedules6x->sum('expected_net_amount_cents'));
        foreach ($schedules6x as $schedule) {
            $this->assertSame(10000, $schedule->expected_net_amount_cents);
            $this->assertSame($schedule->expected_gross_amount_cents - 10000, $schedule->expected_fee_amount_cents);
        }

        // Débito 1x: estabelecimento absorve 1,5%.
        $orderDebit = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $debit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-22',
            'installments' => 1,
            'first_due_date' => '2026-12-23',
            'interval_days' => 30,
        ]);
        $service->addItem($orderDebit, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço débito',
            'quantity' => 1,
            'unit_price_cents' => 5000,
        ]);
        $saleDebit = $service->confirmOrder($orderDebit->refresh(), $admin);
        $debitRecord = CardReconciliation::query()->where('sale_id', $saleDebit->id)->firstOrFail();
        $this->assertSame($mastercard->id, $saleDebit->card_brand_id);
        $this->assertSame($mastercard->id, $debitRecord->card_brand_id);
        $this->assertSame(5000, $debitRecord->gross_amount_cents);
        $this->assertSame(75, $debitRecord->fee_amount_cents);
        $this->assertSame(4925, $debitRecord->net_amount_cents);
        $this->assertSame(CardFeeBearer::Merchant, $debitRecord->fee_bearer);
        $this->assertEqualsWithDelta(1.5, $debitRecord->expectedFeePercent(), 0.0001);
        $this->assertCount(1, $debitRecord->schedules()->get());

        // Idempotência: gerar novamente não duplica venda, agenda nem títulos.
        $again = app(CardReconciliationService::class)->generateFromSale($sale3x->refresh());
        $this->assertSame(0, $again['created']);
        $this->assertSame(1, $again['skipped']);
        $this->assertSame(3, CardReconciliation::query()->count());
        $this->assertCount(3 + 6 + 1, CardReconciliationSchedule::query()->get());
        $this->assertSame(10, $this->financialEntriesForCompany($company)->count());

        // PIX não gera conciliação de cartões.
        $orderPix = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $pix->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-23',
            'installments' => 1,
            'first_due_date' => '2026-12-23',
            'interval_days' => 30,
        ]);
        $service->addItem($orderPix, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço PIX',
            'quantity' => 1,
            'unit_price_cents' => 7000,
        ]);
        $this->assertNull($orderPix->refresh()->card_brand_id);
        $salePix = $service->confirmOrder($orderPix->refresh(), $admin);
        $this->assertNull($salePix->card_brand_id);
        $this->assertSame(0, CardReconciliation::query()->where('sale_id', $salePix->id)->count());

        $this->get("/admin/{$company->id}/sales/{$sale3x->id}")
            ->assertOk()
            ->assertSeeText('Conciliação de cartões')
            ->assertSeeText('Estabelecimento')
            ->assertSeeText('Bandeira')
            ->assertSeeText('Visa');

        $this->get("/admin/{$company->id}/sales/{$sale6x->id}")
            ->assertOk()
            ->assertSeeText('Conciliação de cartões')
            ->assertSeeText('Cliente')
            ->assertSeeText('Mastercard');

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Absorvida')
            ->assertSeeText('Repassada')
            ->assertSee('images/card_brands/visa.png', false)
            ->assertSee('images/card_brands/mastercard.png', false);
    }

    public function test_card_sale_requires_acquirer_and_respects_installment_limit(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $bin = $this->acquirer('Bin');
        $bin->update(['allows_installments' => true, 'max_installments' => 6]);
        $customer = $company->customers()->create(['name' => 'Cliente Validação', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();
        $service = app(SaleService::class);

        $orderWithoutAcquirer = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-20',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $service->addItem($orderWithoutAcquirer, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço sem adquirente',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);

        $this->assertValidationError(
            fn () => $service->confirmOrder($orderWithoutAcquirer->refresh(), $admin),
            'acquirer_id',
        );

        $orderTooMany = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-20',
            'installments' => 7,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $service->addItem($orderTooMany, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço acima do limite',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);

        $this->assertValidationError(
            fn () => $service->confirmOrder($orderTooMany->refresh(), $admin),
            'installments',
        );

        $bin->update(['allows_installments' => false, 'max_installments' => 1]);
        $orderNoInstallments = $service->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $visa->id,
            'issue_date' => '2026-12-20',
            'installments' => 2,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $service->addItem($orderNoInstallments, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço sem parcelamento',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);

        $this->assertValidationError(
            fn () => $service->confirmOrder($orderNoInstallments->refresh(), $admin),
            'installments',
        );

        $this->assertValidationError(
            fn () => $service->createOrder($company, [
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $bin->id,
                'issue_date' => '2026-12-20',
            ]),
            'card_brand_id',
        );

        $this->assertValidationError(
            fn () => $service->createOrder($company, [
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $bin->id,
                'card_brand_id' => '00000000-0000-0000-0000-000000000000',
                'issue_date' => '2026-12-20',
            ]),
            'card_brand_id',
        );

        $this->assertSame(0, CardReconciliation::query()->count());
    }

    public function test_sales_order_form_explains_when_company_has_no_active_acquirer(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $customer = $company->customers()->create(['name' => 'Cliente Sem Adquirente', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();

        $this->assertSame([], Acquirer::activeOptions());

        Livewire::test(CreateSalesOrder::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
            ])
            ->assertFormFieldVisible('acquirer_id')
            ->assertSeeText('Nenhum adquirente ativo nesta empresa. Ative a marca desejada em Financeiro › Adquirentes › Novo adquirente.');

        $bin = $this->acquirer('Bin');
        $this->assertArrayHasKey($bin->id, Acquirer::activeOptions());

        Livewire::test(CreateSalesOrder::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
            ])
            ->assertFormFieldVisible('acquirer_id')
            ->assertSeeText('Usado para gerar automaticamente as parcelas na Conciliação de cartões.');
    }

    public function test_sales_order_form_shows_acquirer_for_card_payment_and_requires_it(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $customer = $company->customers()->create(['name' => 'Cliente Formulário', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $bin = $this->acquirer('Bin');
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();

        Livewire::test(CreateSalesOrder::class)
            ->assertFormFieldHidden('acquirer_id')
            ->assertFormFieldHidden('card_brand_id')
            ->fillForm([
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
            ])
            ->assertFormFieldVisible('acquirer_id')
            ->assertFormFieldVisible('card_brand_id')
            ->call('create')
            ->assertHasFormErrors(['acquirer_id', 'card_brand_id']);

        Livewire::test(CreateSalesOrder::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $bin->id,
                'card_brand_id' => $visa->id,
                'acquirer_nsu' => 'NSU-FORM-1',
                'sale_time' => '16:57',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('sales_orders', [
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $bin->id,
            'card_brand_id' => $visa->id,
            'acquirer_nsu' => 'NSU-FORM-1',
            'sale_time' => '16:57',
        ]);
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

        $bin = $this->acquirer('Bin', $company);
        $foreignBin = $this->acquirer('Bin', $otherCompany);
        $local = $this->cardRecord($company, $bin, ['sale_number' => 'LOCAL-1']);
        $foreign = $this->cardRecord($otherCompany, $foreignBin, ['sale_number' => 'FOREIGN-1']);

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
        $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $otherAcquirersHtml);

        $this->setUpTenant($company, $admin);
        $this->actingAs($admin);

        Livewire::test(ListCardReconciliations::class)
            ->assertCanSeeTableRecords([$local])
            ->assertCanNotSeeTableRecords([$foreign]);

        $acquirerPolicy = new AcquirerPolicy;
        $this->assertTrue($acquirerPolicy->update($financeiro, $bin));
        $this->assertFalse($acquirerPolicy->update($leitura, $bin));
        $this->assertFalse($acquirerPolicy->update($admin, $foreignBin));
        $ton = $this->acquirer('Ton', $company);
        $this->assertTrue($acquirerPolicy->forceDelete($admin, $ton));
        $this->assertFalse($acquirerPolicy->forceDelete($admin, $bin));

        $cardPolicy = new CardReconciliationPolicy;
        $this->assertTrue($cardPolicy->update($financeiro, $local));
        $this->assertFalse($cardPolicy->update($leitura, $local));
        $this->assertFalse($cardPolicy->update($admin, $foreign));
    }

    public function test_acquirer_plan_fields_and_business_day_calculation(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = AcquirerBrand::query()->where('name', 'InfinitePay')->firstOrFail();

        $this->get("/admin/{$company->id}/acquirers/create")
            ->assertOk()
            ->assertSeeText('Plano de recebimento')
            ->assertSeeText('Antecipação')
            ->assertSeeText('Dias úteis (D+N)');

        Livewire::test(CreateAcquirer::class)
            ->fillForm([
                'acquirer_brand_id' => $infinitePay->id,
                'name' => 'InfinitePay Plano Inicial',
                'code' => '13',
                'is_active' => true,
                'allows_installments' => true,
                'max_installments' => 12,
                'repayment_days' => 1,
                'settlement_plan' => SettlementPlan::BusinessDays->value,
                'anticipation_mode' => AnticipationMode::Included->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $acquirer = Acquirer::query()->where('name', 'InfinitePay Plano Inicial')->firstOrFail();
        $this->assertSame(SettlementPlan::BusinessDays, $acquirer->settlement_plan);
        $this->assertSame(AnticipationMode::Included, $acquirer->anticipation_mode);
        $this->assertSame(1, $acquirer->repayment_days);
        $this->assertSame(SettlementPlan::BusinessDays, $acquirer->settlementPlan());

        // 24/12/2026 quinta; 25/12 feriado (sexta), 26-27 fim de semana => próximo dia útil 28/12.
        $this->assertSame('2026-12-28', BrazilianBusinessDays::add('2026-12-24', 1)->toDateString());
        $this->assertSame('2026-12-24', BrazilianBusinessDays::add('2026-12-23', 1)->toDateString());
        $this->assertSame('2026-12-24', BrazilianBusinessDays::add('2026-12-24', 0)->toDateString());
        // Sexta 25/12/2026 é feriado (Natal); 01/01/2027 também.
        $this->assertSame('2026-12-28', BrazilianBusinessDays::add('2026-12-25', 1)->toDateString());
        $this->assertSame('2027-01-04', BrazilianBusinessDays::add('2026-12-31', 1)->toDateString());
    }

    public function test_business_days_plan_generates_one_schedule_one_receivable_and_auto_matches_report(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
            'anticipation_mode' => AnticipationMode::Included->value,
        ]);

        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 6.12,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-23 10:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente InfinitePay', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);

        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'acquirer_nsu' => 'a31268aa-7353-4d5e-bd56-1cd83b00e711',
            'sale_time' => '16:57',
            'issue_date' => '2026-12-23',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $this->assertSame('a31268aa-7353-4d5e-bd56-1cd83b00e711', $order->acquirer_nsu);
        $this->assertSame('16:57', $order->sale_time);

        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Venda InfinitePay 3x',
            'quantity' => 1,
            'unit_price_cents' => 65177,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);
        $this->assertSame('a31268aa-7353-4d5e-bd56-1cd83b00e711', $sale->acquirer_nsu);
        $this->assertSame('16:57', $sale->sale_time);

        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame(1, CardReconciliation::query()->where('sale_id', $sale->id)->count());
        $this->assertSame(1, $record->installment_number);
        $this->assertSame(3, $record->total_installments);
        $this->assertSame(SettlementPlan::BusinessDays->value, $record->settlement_plan);
        $this->assertSame('2026-12-23', $record->emission_date->toDateString());
        $this->assertSame('16:57', $record->emission_time);
        $this->assertSame('2026-12-24', $record->expected_compensation_date->toDateString());
        $this->assertSame('2026-12-24', $record->due_date->toDateString());
        $this->assertSame(65177, $record->expected_gross_amount_cents);
        $this->assertSame(3989, $record->expected_fee_amount_cents);
        $this->assertSame(61188, $record->expected_net_amount_cents);
        $this->assertEqualsWithDelta(6.12, $record->expectedFeePercent(), 0.0001);
        $this->assertFalse($record->hasRealized());
        $this->assertSame(CardReconciliationStatus::Pending, $record->status);

        $schedules = $record->schedules()->get();
        $this->assertCount(1, $schedules);
        $this->assertSame('2026-12-24', $schedules->first()->due_date->toDateString());
        $this->assertSame(61188, $schedules->first()->expected_net_amount_cents);

        $entries = $this->financialEntriesForCompany($company);
        $this->assertCount(1, $entries);
        $this->assertSame(61188, $entries->first()->original_amount_cents);
        $this->assertSame('2026-12-24', $entries->first()->due_date->toDateString());
        $this->assertSame('1.01.02.003', $entries->first()->chartAccount?->code);

        $this->get("/admin/{$company->id}/sales/{$sale->id}")
            ->assertOk()
            ->assertSeeText('a31268aa-7353-4d5e-bd56-1cd83b00e711')
            ->assertSeeText('16:57')
            ->assertSeeText('Bandeira')
            ->assertSeeText('Mastercard');

        // Importa o relatório nativo da InfinitePay na data prevista (24/12): casa automaticamente.
        $this->travelTo('2026-12-24 09:00:00');

        $csv = <<<'CSV'
Data e hora,Meio - Meio,Meio - Bandeira,Meio - Parcelas,Tipo - Origem,Tipo - Dados adicionais,Identificador,Status,Valor (R$),Líquido (R$),Taxa Aplicada - Valor(R$),Taxa Aplicada - Aplicada(%),Plano,NSU,Origem - Nome
23/12/2026 16:57,Crédito,mastercard,3,InfiniteTap,MV: ANTONIO CARLOS DE OLIVEIRA,284852,Aprovada,"651,77","611,89","'- 39,88",6.11,1 Dia Útil,a31268aa-7353-4d5e-bd56-1cd83b00e711,""
CSV;

        $importService = app(CardReconciliationImportService::class);
        $result = $importService->importCsv($company, $csv, $admin);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['matched']);
        $this->assertSame(0, $result['unlinked']);
        $this->assertSame([], $result['errors']);
        $this->assertSame(1, CardReconciliation::query()->where('company_id', $company->id)->count());

        $record->refresh();
        $this->assertTrue($record->hasRealized());
        $this->assertSame(65177, $record->realized_gross_amount_cents);
        $this->assertSame(3988, $record->realized_fee_amount_cents);
        $this->assertSame(61189, $record->realized_net_amount_cents);
        $this->assertSame(3989, $record->expected_fee_amount_cents);
        $this->assertSame(61188, $record->expected_net_amount_cents);
        $this->assertSame(-1, $record->feeDifferenceCents());
        $this->assertTrue($record->hasRoundingOnlyFeeDifference());
        $this->assertSame(CardReconciliationStatus::Reconciled, $record->status);
        $this->assertSame('2026-12-24', $record->compensation_date->toDateString());
        $this->assertSame('2026-12-24', $record->realized_compensation_date->toDateString());
        $this->assertNotNull($record->import_reference);
        $this->assertNotNull($record->realized_at);

        $schedule = $record->schedules()->firstOrFail();
        $this->assertSame(CardReconciliationStatus::Reconciled, $schedule->status);
        $this->assertSame(61189, $schedule->realized_net_amount_cents);
        $this->assertSame('2026-12-24', $schedule->realized_compensation_date->toDateString());

        $entry = $this->financialEntriesForCompany($company)->firstOrFail();
        $this->assertSame(61189, $entry->original_amount_cents);
        $this->assertSame('2026-12-24', $entry->due_date->toDateString());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Igual à prevista')
            ->assertSeeText('Previsto R$ 611,88')
            ->assertSeeText('Conciliado');

        $duplicate = $importService->importCsv($company, $csv, $admin);
        $this->assertSame(0, $duplicate['imported']);
        $this->assertSame(1, $duplicate['duplicates']);

        $this->travelBack();
    }

    public function test_import_before_expected_date_stays_pending_and_is_promoted_when_date_arrives(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-30 09:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente Prazo', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-30',
            'installments' => 1,
            'first_due_date' => '2026-12-30',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Venda 100',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);
        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame('2026-12-31', $record->expected_compensation_date->toDateString());

        $csv = <<<'CSV'
Data e hora,Meio - Meio,Meio - Bandeira,Meio - Parcelas,Identificador,Status,Valor (R$),Líquido (R$),Taxa Aplicada - Valor(R$),Plano
30/12/2026 09:00,Crédito,mastercard,1,9001,Aprovada,"100,00","97,00","'- 3,00",1 Dia Útil
CSV;

        $importService = app(CardReconciliationImportService::class);
        $result = $importService->importCsv($company, $csv, $admin);
        $this->assertSame(1, $result['matched']);

        $record->refresh();
        $this->assertTrue($record->hasRealized());
        $this->assertSame(CardReconciliationStatus::Pending, $record->status);
        $this->assertNull($record->compensation_date);
        $this->assertSame(0, app(CardReconciliationService::class)->promoteDueSettlements($company));

        $this->travelTo('2026-12-31 08:00:00');
        $this->assertSame(1, app(CardReconciliationService::class)->promoteDueSettlements($company));

        $record->refresh();
        $this->assertSame(CardReconciliationStatus::Reconciled, $record->status);
        $this->assertSame('2026-12-31', $record->compensation_date->toDateString());
        $this->assertSame('2026-12-31', $record->realized_compensation_date->toDateString());
        $this->assertSame(CardReconciliationStatus::Reconciled, $record->schedules()->firstOrFail()->status);

        $this->travelBack();
    }

    public function test_immediate_plan_compensates_same_day(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $ton = $this->acquirer('Ton');
        $ton->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'settlement_plan' => SettlementPlan::Immediate->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        $this->travelTo('2026-12-30 09:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente Na Hora', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $ton->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-30',
            'installments' => 2,
            'first_due_date' => '2027-01-30',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Venda na hora',
            'quantity' => 1,
            'unit_price_cents' => 20000,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);
        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();

        $this->assertSame(SettlementPlan::Immediate->value, $record->settlement_plan);
        $this->assertSame('2026-12-30', $record->expected_compensation_date->toDateString());
        $this->assertSame('2026-12-30', $record->due_date->toDateString());
        $this->assertSame('2026-12-30', $record->schedules()->firstOrFail()->due_date->toDateString());
        $this->assertSame('2026-12-30', $this->financialEntriesForCompany($company)->firstOrFail()->due_date->toDateString());

        $this->travelBack();
    }

    public function test_ambiguous_identical_sales_create_unlinked_row_and_manual_link_merges_without_duplicate(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 1,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-30 09:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente Duplicado', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $records = [];

        foreach ([1, 2] as $_) {
            $order = $saleService->createOrder($company, [
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $infinitePay->id,
                'card_brand_id' => $mastercard->id,
                'issue_date' => '2026-12-30',
                'installments' => 1,
                'first_due_date' => '2026-12-30',
                'interval_days' => 30,
            ]);
            $saleService->addItem($order, [
                'type' => SaleItemType::Service->value,
                'description' => 'Venda idêntica',
                'quantity' => 1,
                'unit_price_cents' => 10000,
            ]);
            $sale = $saleService->confirmOrder($order->refresh(), $admin);
            $records[] = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();
        }

        $this->travelTo('2026-12-31 09:00:00');

        $csv = <<<'CSV'
Data e hora,Meio - Meio,Meio - Bandeira,Meio - Parcelas,Identificador,Status,Valor (R$),Líquido (R$),Taxa Aplicada - Valor(R$),Plano
30/12/2026 09:00,Crédito,mastercard,1,7777,Aprovada,"100,00","97,00","'- 3,00",1 Dia Útil
CSV;

        $result = app(CardReconciliationImportService::class)->importCsv($company, $csv, $admin);
        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['matched']);
        $this->assertSame(1, $result['unlinked']);
        $this->assertSame(3, CardReconciliation::query()->count());

        $unlinked = CardReconciliation::query()->where('status', CardReconciliationStatus::Unlinked->value)->firstOrFail();
        $this->assertNull($unlinked->sale_id);
        $this->assertStringContainsString('Mais de uma venda compatível', (string) $unlinked->notes);
        $this->assertFalse($records[0]->refresh()->hasRealized());
        $this->assertFalse($records[1]->refresh()->hasRealized());

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('linkSale', $unlinked, data: ['target_id' => $records[0]->id])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Venda vinculada');

        $this->assertSame(2, CardReconciliation::query()->count());
        $this->assertDatabaseMissing('card_reconciliations', ['id' => $unlinked->id]);

        $target = $records[0]->refresh();
        $this->assertTrue($target->hasRealized());
        $this->assertSame(10000, $target->realized_gross_amount_cents);
        $this->assertSame(300, $target->realized_fee_amount_cents);
        $this->assertSame(9700, $target->realized_net_amount_cents);
        $this->assertSame(CardReconciliationStatus::Reconciled, $target->status);
        $this->assertSame('2026-12-31', $target->compensation_date->toDateString());
        $this->assertFalse($records[1]->refresh()->hasRealized());

        $this->travelBack();
    }

    public function test_report_service_generates_expected_only_csv_ofx_xlsx_pdf_and_download_route(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $outsider = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 6.12,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-23 10:00:00');
        $customer = $company->customers()->create(['name' => 'Cliente Relatório', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'acquirer_nsu' => 'NSU123',
            'sale_time' => '16:57',
            'issue_date' => '2026-12-23',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Venda relatório',
            'quantity' => 1,
            'unit_price_cents' => 65177,
        ]);
        $saleService->confirmOrder($order->refresh(), $admin);

        // Cria também um lançamento sem vínculo e um já conciliado (não podem entrar no relatório de previstos).
        CardReconciliation::create([
            'company_id' => $company->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'sale_number' => 'CONCILIADO',
            'payment_method' => CardPaymentMethod::Credit->value,
            'emission_date' => '2026-12-23',
            'due_date' => '2026-12-24',
            'gross_amount_cents' => 10000,
            'fee_amount_cents' => 300,
            'net_amount_cents' => 9700,
            'expected_gross_amount_cents' => 10000,
            'expected_fee_amount_cents' => 300,
            'expected_net_amount_cents' => 9700,
            'expected_fee_percent' => 3.0,
            'expected_compensation_date' => '2026-12-24',
            'realized_gross_amount_cents' => 10000,
            'realized_fee_amount_cents' => 300,
            'realized_net_amount_cents' => 9700,
            'realized_compensation_date' => '2026-12-24',
            'settlement_plan' => SettlementPlan::BusinessDays->value,
            'status' => CardReconciliationStatus::Reconciled->value,
            'compensation_date' => '2026-12-24',
            'external_reference' => 'sale:test-conciliado',
        ]);

        CardReconciliation::create([
            'company_id' => $company->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'sale_number' => 'SEM-VINCULO',
            'payment_method' => CardPaymentMethod::Credit->value,
            'emission_date' => '2026-12-23',
            'due_date' => '2026-12-24',
            'gross_amount_cents' => 9999,
            'fee_amount_cents' => 100,
            'net_amount_cents' => 9899,
            'realized_gross_amount_cents' => 9999,
            'realized_fee_amount_cents' => 100,
            'realized_net_amount_cents' => 9899,
            'status' => CardReconciliationStatus::Unlinked->value,
            'external_reference' => 'csv:sem-vinculo',
            'import_reference' => 'csv:sem-vinculo',
        ]);

        $reportService = app(CardReconciliationReportService::class);
        $filters = ['start_date' => '2026-12-01', 'end_date' => '2026-12-31'];

        $csv = $reportService->generate($company, 'csv', $filters);
        $this->assertStringEndsWith('.csv', $csv['filename']);
        $this->assertStringContainsString('Data/Hora;Venda;Adquirente', $csv['content']);
        $this->assertStringContainsString('#0001', $csv['content']);
        $this->assertStringContainsString('Mastercard', $csv['content']);
        $this->assertStringContainsString('651,77', $csv['content']);
        $this->assertStringContainsString('39,89', $csv['content']);
        $this->assertStringContainsString('NSU123', $csv['content']);
        $this->assertStringContainsString('16:57', $csv['content']);
        $this->assertStringNotContainsString('SEM-VINCULO', $csv['content']);
        $this->assertStringNotContainsString('#CONCILIADO', $csv['content']);
        $this->assertStringNotContainsString('CONCILIADO', $csv['content']);

        $ofx = $reportService->generate($company, 'ofx', $filters);
        $this->assertStringEndsWith('.ofx', $ofx['filename']);
        $this->assertStringStartsWith('OFXHEADER:100', $ofx['content']);
        $this->assertStringContainsString('<TRNTYPE>CREDIT</TRNTYPE>', $ofx['content']);
        $this->assertStringContainsString('<DTPOSTED>20261224000000</DTPOSTED>', $ofx['content']);
        $this->assertStringContainsString('<TRNAMT>611.88</TRNAMT>', $ofx['content']);
        $this->assertStringContainsString('<MEMO>Venda #0001', $ofx['content']);
        $this->assertStringNotContainsString('SEM-VINCULO', $ofx['content']);
        $this->assertSame(1, substr_count($ofx['content'], '<STMTTRN>'));

        $xlsx = $reportService->generate($company, 'xlsx', $filters);
        $this->assertStringEndsWith('.xlsx', $xlsx['filename']);
        $this->assertStringStartsWith('PK', $xlsx['content']);
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'acos-test-xlsx-');
        file_put_contents($tmpXlsx, $xlsx['content']);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmpXlsx);
        $this->assertIsString($sheet);
        $this->assertStringContainsString('Data/Hora', $sheet);
        $this->assertStringContainsString('#0001', $sheet);
        $this->assertStringNotContainsString('SEM-VINCULO', $sheet);

        $pdf = $reportService->generate($company, 'pdf', $filters);
        $this->assertStringEndsWith('.pdf', $pdf['filename']);
        $this->assertStringStartsWith('%PDF-1.4', $pdf['content']);
        $this->assertStringContainsString('%%EOF', $pdf['content']);

        $url = route('card-reconciliations.report', [
            'company' => $company->id,
            'format' => 'csv',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]);

        $response = $this->actingAs($admin)->get($url);
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('#0001', $response->getContent());

        $this->actingAs($outsider)->get($url)->assertForbidden();

        $this->actingAs($admin);

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Relatório para conferência');

        Livewire::test(ListCardReconciliations::class)
            ->callTableAction('generateReport', data: [
                'format' => 'csv',
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
            ])
            ->assertHasNoTableActionErrors();

        $this->travelBack();
    }

    public function test_order_and_service_order_store_optional_acquirer_nsu_and_time(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $customer = $company->customers()->create(['name' => 'Cliente NSU', 'is_active' => true]);
        $order = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'opened_at' => '2026-12-30',
            'acquirer_nsu' => 'NSU-OS-123',
        ], $admin);

        $this->assertSame('NSU-OS-123', $order->acquirer_nsu);

        $this->get("/admin/{$company->id}/service-orders/{$order->id}/edit")
            ->assertOk()
            ->assertSeeText('Identificador/NSU da adquirente');
    }

    public function test_reopen_order_for_correction_reverts_generated_records_and_reconfirms_with_fixed_value(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $leitor = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-23 10:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente Correção', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-23',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço valor errado',
            'quantity' => 1,
            'unit_price_cents' => 100000,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);

        $this->assertSame(1, $sale->number);
        $this->assertSame(SalesOrderStatus::Pedido, $order->refresh()->status);
        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame(100000, $record->expected_gross_amount_cents);
        $this->assertSame(1, $this->financialEntriesForCompany($company)->count());
        $this->assertSame(97000, $this->financialEntriesForCompany($company)->firstOrFail()->original_amount_cents);
        $saleId = $sale->id;

        $policy = new SalesOrderPolicy;
        $this->assertTrue($policy->reopen($admin, $order->refresh()));
        $this->assertFalse($policy->reopen($leitor, $order->refresh()));

        Livewire::test(ListSalesOrders::class)
            ->assertTableActionVisible('reopenForCorrection', $order->refresh());

        $reopened = $saleService->reopenOrderForCorrection($order->refresh(), $admin);

        $this->assertSame(SalesOrderStatus::Orcamento, $reopened->status);
        $this->assertNull($reopened->confirmed_at);
        $this->assertSame(0, Sale::withTrashed()->where('sales_order_id', $order->id)->count());
        $this->assertDatabaseMissing('sales', ['id' => $saleId]);
        $this->assertDatabaseMissing('sale_items', ['sale_id' => $saleId]);
        $this->assertSame(0, CardReconciliation::withTrashed()->where('sale_id', $saleId)->count());
        $this->assertSame(0, CardReconciliationSchedule::query()->count());
        $this->assertSame(0, $this->financialEntriesForCompany($company)->count());
        $this->assertSame(1, $reopened->items()->count());

        $item = $reopened->items()->firstOrFail();
        $saleService->updateItem($item, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço valor corrigido',
            'quantity' => 1,
            'unit_price_cents' => 65177,
        ], $admin);

        $reopened->refresh();
        $this->assertSame(65177, $reopened->total_cents);

        $fixedSale = $saleService->confirmOrder($reopened->refresh(), $admin);

        $this->assertSame(1, $fixedSale->number);
        $this->assertSame(65177, $fixedSale->total_cents);
        $fixedRecord = CardReconciliation::query()->where('sale_id', $fixedSale->id)->firstOrFail();
        $this->assertSame(65177, $fixedRecord->expected_gross_amount_cents);
        $this->assertSame(1955, $fixedRecord->expected_fee_amount_cents);
        $this->assertSame(63222, $fixedRecord->expected_net_amount_cents);
        $fixedEntry = $this->financialEntriesForCompany($company)->firstOrFail();
        $this->assertSame(63222, $fixedEntry->original_amount_cents);
        $this->assertSame('2026-12-24', $fixedEntry->due_date->toDateString());

        $this->travelBack();
    }

    public function test_reopen_order_for_correction_is_blocked_when_reconciliation_is_realized_or_receivable_is_settled(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-24 10:00:00');

        $customer = $company->customers()->create(['name' => 'Cliente Bloqueio', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);

        $makeOrder = function () use ($company, $customer, $credit, $infinitePay, $mastercard, $saleService, $admin): array {
            $order = $saleService->createOrder($company, [
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $infinitePay->id,
                'card_brand_id' => $mastercard->id,
                'issue_date' => '2026-12-23',
                'installments' => 1,
                'first_due_date' => '2026-12-24',
                'interval_days' => 30,
            ]);
            $saleService->addItem($order, [
                'type' => SaleItemType::Service->value,
                'description' => 'Serviço',
                'quantity' => 1,
                'unit_price_cents' => 10000,
            ]);
            $sale = $saleService->confirmOrder($order->refresh(), $admin);

            return [$order->refresh(), $sale];
        };

        [$orderRealized, $saleRealized] = $makeOrder();
        $record = CardReconciliation::query()->where('sale_id', $saleRealized->id)->firstOrFail();
        app(CardReconciliationService::class)->mergeRealized($record, [
            'gross_amount_cents' => 10000,
            'fee_amount_cents' => 300,
            'net_amount_cents' => 9700,
            'compensation_date' => '2026-12-24',
        ], $admin);

        try {
            $saleService->reopenOrderForCorrection($orderRealized, $admin);
            $this->fail('Era esperado bloqueio de venda com conciliação realizada.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sale', $exception->errors());
            $this->assertStringContainsString('conciliação', $exception->errors()['sale'][0]);
        }

        $this->assertDatabaseHas('sales', ['id' => $saleRealized->id]);
        $this->assertDatabaseHas('card_reconciliations', ['id' => $record->id]);

        [$orderSettled, $saleSettled] = $makeOrder();
        $entry = $this->financialEntriesForCompany($company)
            ->first(fn (FinancialEntry $financialEntry): bool => $financialEntry->document_number === (string) $saleSettled->number);
        $this->assertNotNull($entry);
        $entry->update(['settled_amount_cents' => 100]);

        try {
            $saleService->reopenOrderForCorrection($orderSettled, $admin);
            $this->fail('Era esperado bloqueio de venda com título baixado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sale', $exception->errors());
            $this->assertStringContainsString('títulos baixados', $exception->errors()['sale'][0]);
        }

        $this->assertDatabaseHas('sales', ['id' => $saleSettled->id]);

        $this->travelBack();
    }

    public function test_per_installment_customer_gross_up_uses_total_rounding(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'settlement_plan' => SettlementPlan::PerInstallment->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();

        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 6.12,
            'fee_bearer' => CardFeeBearer::Customer->value,
            'is_active' => true,
        ]);

        $this->travelTo('2026-12-23 10:00:00');
        $customer = $company->customers()->create(['name' => 'Cliente Venda 3', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-23',
            'installments' => 3,
            'first_due_date' => '2026-12-31',
            'interval_days' => 30,
        ]);
        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço Venda 3',
            'quantity' => 1,
            'unit_price_cents' => 61189,
        ]);
        $sale = $saleService->confirmOrder($order->refresh(), $admin);
        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();

        $this->assertSame(65178, $record->expected_gross_amount_cents);
        $this->assertSame(3989, $record->expected_fee_amount_cents);
        $this->assertSame(61189, $record->expected_net_amount_cents);
        $this->assertEqualsWithDelta(6.12, $record->expectedFeePercent(), 0.0001);

        $schedules = $record->schedules()->get();
        $this->assertCount(3, $schedules);
        $this->assertSame([20397, 20396, 20396], $schedules->pluck('expected_net_amount_cents')->all());
        $this->assertSame(65178, (int) $schedules->sum('expected_gross_amount_cents'));
        $this->assertSame(3989, (int) $schedules->sum('expected_fee_amount_cents'));
        $this->assertSame(61189, (int) $schedules->sum('expected_net_amount_cents'));

        app(CardReconciliationService::class)->mergeRealized($record, [
            'gross_amount_cents' => 65177,
            'fee_amount_cents' => 3988,
            'net_amount_cents' => 61189,
            'compensation_date' => '2026-12-31',
        ], $admin);

        $record->refresh();
        $this->assertSame(-1, $record->feeDifferenceCents());
        $this->assertTrue($record->hasRoundingOnlyFeeDifference());

        $this->get("/admin/{$company->id}/card-reconciliations")
            ->assertOk()
            ->assertSeeText('Igual à prevista')
            ->assertDontSeeText('-R$ 0,02 abaixo');

        $this->travelBack();
    }

    public function test_advance_plan_hides_due_date_fields_and_confirms_order_without_first_due_date(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $infinitePay = $this->acquirer('InfinitePay');
        $infinitePay->update([
            'allows_installments' => true,
            'max_installments' => 12,
            'repayment_days' => 1,
            'settlement_plan' => SettlementPlan::BusinessDays->value,
        ]);
        $mastercard = CardBrand::query()->where('name', 'Mastercard')->firstOrFail();
        AcquirerFee::create([
            'acquirer_id' => $infinitePay->id,
            'card_type' => CardPaymentMethod::Credit->value,
            'installment_from' => 1,
            'installment_to' => 12,
            'fee_percent' => 3.00,
            'fee_bearer' => CardFeeBearer::Merchant->value,
            'is_active' => true,
        ]);

        $customer = $company->customers()->create(['name' => 'Cliente Sem Vencimento', 'is_active' => true]);
        $credit = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();

        Livewire::test(CreateSalesOrder::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'payment_method_id' => $credit->id,
                'acquirer_id' => $infinitePay->id,
                'card_brand_id' => $mastercard->id,
            ])
            ->assertFormFieldHidden('first_due_date')
            ->assertFormFieldHidden('interval_days');

        $this->travelTo('2026-12-23 10:00:00');
        $saleService = app(SaleService::class);
        $order = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'acquirer_id' => $infinitePay->id,
            'card_brand_id' => $mastercard->id,
            'issue_date' => '2026-12-23',
            'installments' => 3,
        ]);
        $this->assertNull($order->first_due_date);

        $saleService->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço D+1',
            'quantity' => 1,
            'unit_price_cents' => 61189,
        ]);

        $sale = $saleService->confirmOrder($order->refresh(), $admin);
        $record = CardReconciliation::query()->where('sale_id', $sale->id)->firstOrFail();

        $this->assertSame('2026-12-24', $record->expected_compensation_date->toDateString());
        $this->assertSame('2026-12-24', $record->due_date->toDateString());
        $this->assertCount(1, $record->schedules()->get());
        $this->assertSame('2026-12-24', $record->schedules()->firstOrFail()->due_date->toDateString());

        $entry = $this->financialEntriesForCompany($company)->firstOrFail();
        $this->assertSame('2026-12-24', $entry->due_date->toDateString());
        $this->assertSame(59353, (int) $entry->original_amount_cents);

        $this->travelBack();
    }

    public function test_credit_sale_and_boleto_generate_accounts_receivable_titles_and_reopen_removes_them(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $customer = $company->customers()->create(['name' => 'Cliente Crediário', 'is_active' => true]);
        $creditSale = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Crediário')->firstOrFail();
        $boleto = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Boleto')->firstOrFail();
        $pix = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'PIX')->firstOrFail();
        $card = PaymentMethod::query()->where('company_id', $company->id)->where('name', 'Cartão de Crédito')->firstOrFail();

        $this->assertTrue($creditSale->generatesReceivable());
        $this->assertTrue($boleto->generatesReceivable());
        $this->assertFalse($pix->generatesReceivable());
        $this->assertFalse($card->generatesReceivable());

        $saleService = app(SaleService::class);

        // Crediário 3x: gera 3 títulos no valor total rateado e nos vencimentos do pedido.
        $creditOrder = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $creditSale->id,
            'issue_date' => '2026-12-30',
            'installments' => 3,
            'first_due_date' => '2027-01-10',
            'interval_days' => 30,
        ]);
        $saleService->addItem($creditOrder, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço crediário',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);
        $creditSaleRecord = $saleService->confirmOrder($creditOrder->refresh(), $admin);

        $this->assertSame(0, CardReconciliation::query()->where('sale_id', $creditSaleRecord->id)->count());

        $creditEntries = FinancialEntry::query()
            ->where('sale_id', $creditSaleRecord->id)
            ->orderBy('installment_number')
            ->get();

        $this->assertCount(3, $creditEntries);
        $this->assertSame([3334, 3333, 3333], $creditEntries->pluck('original_amount_cents')->all());
        $this->assertSame(['2027-01-10', '2027-02-09', '2027-03-11'], $creditEntries->map(fn (FinancialEntry $entry): string => $entry->due_date->toDateString())->all());
        $this->assertSame([1, 2, 3], $creditEntries->pluck('installment_number')->all());
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->total_installments === 3));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->entry_type === FinancialEntryType::Installment));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->status === FinancialEntryStatus::Open));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->customer_id === $customer->id));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->chartAccount?->code === '1.01.02.004'));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => $entry->document_number === (string) $creditSaleRecord->number));
        $this->assertTrue($creditEntries->every(fn (FinancialEntry $entry): bool => str_contains($entry->description, 'Crediário')));
        $this->assertSame(1, $creditEntries->pluck('group_uuid')->filter()->unique()->count());

        // Boleto 1x: gera 1 título único no vencimento informado.
        $boletoOrder = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $boleto->id,
            'issue_date' => '2026-12-30',
            'installments' => 1,
            'first_due_date' => '2027-01-20',
            'interval_days' => 30,
        ]);
        $saleService->addItem($boletoOrder, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço boleto',
            'quantity' => 1,
            'unit_price_cents' => 5000,
        ]);
        $boletoSale = $saleService->confirmOrder($boletoOrder->refresh(), $admin);

        $boletoEntries = FinancialEntry::query()->where('sale_id', $boletoSale->id)->get();
        $this->assertCount(1, $boletoEntries);
        $this->assertSame(5000, $boletoEntries->first()->original_amount_cents);
        $this->assertSame('2027-01-20', $boletoEntries->first()->due_date->toDateString());
        $this->assertSame(FinancialEntryType::OneTime, $boletoEntries->first()->entry_type);
        $this->assertNull($boletoEntries->first()->group_uuid);
        $this->assertStringContainsString('Boleto', $boletoEntries->first()->description);

        // PIX não gera título no Contas a Receber.
        $pixOrder = $saleService->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $pix->id,
            'issue_date' => '2026-12-30',
            'installments' => 1,
            'first_due_date' => '2026-12-30',
            'interval_days' => 30,
        ]);
        $saleService->addItem($pixOrder, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço PIX',
            'quantity' => 1,
            'unit_price_cents' => 3000,
        ]);
        $pixSale = $saleService->confirmOrder($pixOrder->refresh(), $admin);
        $this->assertSame(0, FinancialEntry::query()->where('sale_id', $pixSale->id)->count());

        // Reabrir o pedido do crediário remove os títulos gerados.
        $saleService->reopenOrderForCorrection($creditOrder->refresh(), $admin);
        $this->assertSame(0, FinancialEntry::query()->where('sale_id', $creditSaleRecord->id)->count());
        $this->assertSame(SalesOrderStatus::Orcamento, $creditOrder->refresh()->status);
        $this->assertCount(1, FinancialEntry::query()->where('sale_id', $boletoSale->id)->get());
    }

    private function financialEntriesForCompany(Company $company)
    {
        return FinancialEntry::query()
            ->where('company_id', $company->id)
            ->orderBy('due_date')
            ->get();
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

    private function setUpTenant(Company $company, User $user): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
    }

    private function acquirer(string $name, ?Company $company = null): Acquirer
    {
        $company ??= Filament::getTenant();

        if (! $company instanceof Company) {
            throw new \RuntimeException('Informe a empresa para configurar o adquirente no teste.');
        }

        $existing = Acquirer::query()
            ->where('company_id', $company->getKey())
            ->where('name', $name)
            ->first();

        if ($existing !== null) {
            return $existing->loadMissing('brand');
        }

        $brand = AcquirerBrand::query()->where('name', $name)->firstOrFail();
        $maxCode = Acquirer::withTrashed()
            ->where('company_id', $company->getKey())
            ->pluck('code')
            ->filter(fn (mixed $code): bool => filled($code) && ctype_digit((string) $code))
            ->map(fn (mixed $code): int => (int) $code)
            ->max() ?? 0;

        return Acquirer::create([
            'company_id' => $company->getKey(),
            'acquirer_brand_id' => $brand->getKey(),
            'name' => $brand->name,
            'code' => (string) ($maxCode + 1),
            'is_active' => true,
        ])->load('brand');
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
}
