<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Enums\ProductType;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Modules\Estoque\Filament\Resources\ProductResource\RelationManagers\ProductUnitsRelationManager;
use App\Modules\Estoque\Filament\Resources\ProductSerialResource;
use App\Modules\Estoque\Filament\Resources\WarehouseResource;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\ProductUnitService;
use App\Modules\Estoque\Services\Stock\StockMovementService;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages\EditServiceOrder;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers\ItemsRelationManager as ServiceOrderItemsRelationManager;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages\EditSalesOrder;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\RelationManagers\ItemsRelationManager;
use App\Modules\Vendas\Services\SaleService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_form_creates_catalog_product_and_list_uses_standard_layout(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $category = $company->productCategories()->create(['name' => 'Eletrônicos', 'is_active' => true]);
        $brand = $company->productBrands()->create(['name' => 'ACME', 'is_active' => true]);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Teste']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0042',
                'type' => ProductType::Product->value,
                'name' => 'Notebook Teste',
                'is_active' => true,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'supplier_id' => $supplier->id,
                'unit' => 'un',
                'barcode' => '7891234567890',
                'ncm' => '84713012',
                'cest' => '2106400',
                'cost_cents' => '1.000,00',
                'price_cents' => '1.500,00',
                'min_stock' => 2,
                'manages_batches' => true,
                'manages_serials' => true,
                'location_units' => ['matriz', 'filial'],
                'location_shelf' => 'A',
                'location_number' => '22',
                'description' => 'Descrição teste',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $product = Product::query()->where('name', 'Notebook Teste')->firstOrFail();

        $this->assertSame('0042', $product->sku);
        $this->assertSame(ProductType::Product, $product->type);
        $this->assertSame($category->id, $product->category_id);
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertSame($supplier->id, $product->supplier_id);
        $this->assertSame(100000, (int) $product->getRawOriginal('cost_cents'));
        $this->assertSame(150000, (int) $product->getRawOriginal('price_cents'));
        $this->assertSame(['matriz', 'filial'], $product->location_units);
        $this->assertSame('Matriz / Filial · Prateleira/Corredor A · Nº 22', $product->locationLabel());
        $this->assertSame(33.3, $product->marginPercent());
        $this->assertSame(50.0, $product->markupPercent());
        $this->assertTrue($product->manages_batches);
        $this->assertTrue($product->manages_serials);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet([
                'cost_cents' => '1.000,00',
                'price_cents' => '1.500,00',
            ])
            ->fillForm([
                'price_cents' => '2.000,00',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame(100000, (int) $product->getRawOriginal('cost_cents'));
        $this->assertSame(200000, (int) $product->getRawOriginal('price_cents'));
        $this->assertSame(50.0, $product->marginPercent());
        $this->assertSame(100.0, $product->markupPercent());

        $this->get("/admin/{$company->id}/products")
            ->assertOk()
            ->assertSeeText('Produtos')
            ->assertSeeText('Estoque')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('Buscar por SKU, nome, código de barras, descrição, categoria ou marca', false)
            ->assertSeeText('Novo produto')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Restaurar padrão')
            ->assertSee('data-summary="total"', false)
            ->assertSeeText('Notebook Teste')
            ->assertSeeText('Eletrônicos')
            ->assertSeeText('ACME')
            ->assertSeeText('50,0%');

        $this->get("/admin/{$company->id}/products/{$product->id}/edit")
            ->assertOk()
            ->assertSeeText('Editar produto')
            ->assertSeeText('Dados do produto')
            ->assertSeeText('Categoria')
            ->assertSeeText('Marca')
            ->assertSeeText('Controle de unidades');
    }

    public function test_category_and_brand_can_be_quick_created_from_product_form(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        Livewire::test(CreateProduct::class)
            ->callFormComponentAction('category_id', 'createOption', data: ['name' => 'Periféricos'])
            ->assertHasNoFormComponentActionErrors();

        Livewire::test(CreateProduct::class)
            ->callFormComponentAction('brand_id', 'createOption', data: ['name' => 'Logitech'])
            ->assertHasNoFormComponentActionErrors();

        $this->assertDatabaseHas('product_categories', [
            'company_id' => $company->id,
            'name' => 'Periféricos',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('product_brands', [
            'company_id' => $company->id,
            'name' => 'Logitech',
            'is_active' => true,
        ]);
    }

    public function test_service_product_hides_stock_fields_and_does_not_move_stock(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'type' => ProductType::Service->value,
            ])
            ->assertFormFieldHidden('manages_batches')
            ->assertFormFieldHidden('manages_serials')
            ->assertFormFieldHidden('min_stock')
            ->assertFormFieldHidden('location_units')
            ->assertFormFieldVisible('price_cents');

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0007',
                'type' => ProductType::Service->value,
                'name' => 'Serviço de Instalação',
                'unit' => 'svc',
                'cost_cents' => '10,00',
                'price_cents' => '100,00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $service = Product::query()->where('name', 'Serviço de Instalação')->firstOrFail();

        $this->assertSame(ProductType::Service, $service->type);
        $this->assertFalse($service->tracksStock());

        $warehouse = Warehouse::query()->where('company_id', $company->id)->where('code', 'MATRIZ')->firstOrFail();

        try {
            app(StockMovementService::class)->register($company, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $service->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => 1,
            ]);
            $this->fail('Serviço não deveria movimentar estoque.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('product_id', $exception->errors());
        }
    }

    public function test_product_list_filters_search_and_adjust_stock_action(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertSame(2, Warehouse::query()->where('company_id', $company->id)->count());
        $this->assertDatabaseHas('warehouses', ['company_id' => $company->id, 'code' => 'MATRIZ', 'name' => 'Matriz']);
        $this->assertDatabaseHas('warehouses', ['company_id' => $company->id, 'code' => 'FILIAL', 'name' => 'Filial']);

        $categoryA = $company->productCategories()->create(['name' => 'Categoria A', 'is_active' => true]);
        $alpha = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Alpha',
            'type' => ProductType::Product->value,
            'category_id' => $categoryA->id,
            'unit' => 'un',
            'cost_cents' => 40,
            'price_cents' => 100,
            'min_stock' => 2,
            'is_active' => true,
        ]);
        $beta = $company->products()->create([
            'sku' => '0002',
            'name' => 'Serviço Beta',
            'type' => ProductType::Service->value,
            'unit' => 'svc',
            'price_cents' => 25,
            'is_active' => false,
        ]);
        $gamma = $company->products()->create([
            'sku' => '0003',
            'name' => 'Produto Gama',
            'type' => ProductType::Product->value,
            'unit' => 'kg',
            'price_cents' => 50,
            'min_stock' => 5,
            'manages_serials' => true,
            'is_active' => true,
        ]);

        $matriz = Warehouse::query()->where('company_id', $company->id)->where('code', 'MATRIZ')->firstOrFail();

        app(StockMovementService::class)->register($company, [
            'warehouse_id' => $matriz->id,
            'product_id' => $alpha->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 10,
            'unit_cost_cents' => 4000,
        ]);

        $component = Livewire::test(ListProducts::class)
            ->assertSeeText('Produto Alpha')
            ->assertSeeText('Serviço Beta')
            ->assertSeeText('Produto Gama');

        $assertSummary = function (int $total, int $active, int $inactive) use ($component): void {
            $html = $component->html();

            $this->assertMatchesRegularExpression('/data-summary="total">\s*'.$total.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*'.$active.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*'.$inactive.'\s*</', $html);
        };

        $assertSummary(3, 2, 1);

        $component->set('statusFilter', 'active')
            ->assertSeeText('Produto Alpha')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Serviço Beta');

        $component->set('statusFilter', '')
            ->set('typeFilter', ProductType::Service->value)
            ->assertSeeText('Serviço Beta')
            ->assertDontSeeText('Produto Alpha');

        $component->set('typeFilter', '')
            ->set('categoryFilter', $categoryA->id)
            ->assertSeeText('Produto Alpha')
            ->assertDontSeeText('Produto Gama');

        $component->call('resetCadastroFilters')
            ->set('unitFilter', 'kg')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Produto Alpha');

        $component->call('resetCadastroFilters')
            ->set('controlFilter', 'serials')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Produto Alpha');

        $component->call('resetCadastroFilters')
            ->set('stockFilter', 'low')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Produto Alpha')
            ->assertDontSeeText('Serviço Beta');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'Gama')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Produto Alpha');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', '')
            ->assertTableActionVisible('adjustStock', $alpha)
            ->assertTableActionHidden('adjustStock', $beta)
            ->callTableAction('adjustStock', $alpha, data: [
                'type' => StockMovement::TYPE_IN,
                'warehouse_id' => $matriz->id,
                'quantity' => '5',
                'unit_cost_cents' => '10,00',
                'notes' => 'Compra teste',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(15.0, $alpha->fresh()->stockBalance());
        $movement = StockMovement::query()
            ->where('company_id', $company->id)
            ->where('product_id', $alpha->id)
            ->where('notes', 'Compra teste')
            ->firstOrFail();
        $this->assertSame(StockMovement::TYPE_IN, $movement->type);
        $this->assertSame($matriz->id, $movement->warehouse_id);
        $this->assertSame(1000, (int) $movement->unit_cost_cents);
        $this->assertSame(5.0, (float) $movement->quantity);

        $component->callTableAction('adjustStock', $alpha, data: [
            'type' => StockMovement::TYPE_OUT,
            'warehouse_id' => $matriz->id,
            'quantity' => '3',
        ])->assertHasNoTableActionErrors();

        $this->assertSame(12.0, $alpha->fresh()->stockBalance());
        $this->assertFalse($alpha->fresh()->isLowStock());
        $this->assertTrue($gamma->isLowStock());
        $this->assertFalse($beta->isLowStock());
    }

    public function test_units_relation_manager_creates_edits_bulk_units_and_shows_counts(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $supplier = $company->suppliers()->create(['name' => 'PRIMEX DISTRIBUIDORA DE TECNOLOGIA LTDA.']);
        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Notebook Unidade',
            'type' => ProductType::Product->value,
            'unit' => 'un',
            'price_cents' => 3000,
            'manages_serials' => true,
            'is_active' => true,
        ]);

        $this->assertSame('Controle de unidades', ProductUnitsRelationManager::getTitle($product, EditProduct::class));

        $component = Livewire::test(ProductUnitsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditProduct::class,
        ])
            ->assertSeeText('Nova unidade')
            ->assertSeeText('Entrada em lote');

        $component->callTableAction('createUnit', data: [
            'serial_number' => '000003058504',
            'condition' => ProductSerial::CONDITION_NEW,
            'status' => ProductSerial::STATUS_IN_STOCK,
            'supplier_id' => $supplier->id,
            'invoice_number' => '514.362',
            'purchased_at' => '2026-12-16',
            'warranty_until' => '2027-12-16',
            'location' => 'Prateleira A · Nº 22',
        ])->assertHasNoTableActionErrors();

        $first = ProductSerial::query()->where('serial_number', '000003058504')->firstOrFail();
        $this->assertSame($company->id, $first->company_id);
        $this->assertSame($product->id, $first->product_id);
        $this->assertSame('ACO-U000001', $first->acotech_code);
        $this->assertSame(ProductSerial::CONDITION_NEW, $first->condition);
        $this->assertSame(ProductSerial::STATUS_IN_STOCK, $first->status);
        $this->assertSame($supplier->id, $first->supplier_id);
        $this->assertSame('514.362', $first->invoice_number);
        $this->assertSame('2026-12-16', $first->purchased_at->toDateString());
        $this->assertSame('2027-12-16', $first->warranty_until->toDateString());
        $this->assertSame('Prateleira A · Nº 22', $first->location);
        $this->assertSame('No estoque', $first->trackingLabel());

        $component->callTableAction('createUnit', data: [
            'serial_number' => '',
            'condition' => ProductSerial::CONDITION_USED,
            'status' => ProductSerial::STATUS_IN_STOCK,
        ])->assertHasNoTableActionErrors();

        $internal = ProductSerial::query()->where('serial_number', 'INT-000001')->firstOrFail();
        $this->assertSame('ACO-U000002', $internal->acotech_code);
        $this->assertSame(ProductSerial::CONDITION_USED, $internal->condition);

        $component->callTableAction('bulkEntry', data: [
            'entry_mode' => 'internal',
            'prefix' => 'SN',
            'start_number' => 10,
            'quantity' => 3,
            'condition' => ProductSerial::CONDITION_NEW,
            'status' => ProductSerial::STATUS_IN_STOCK,
            'supplier_id' => $supplier->id,
            'invoice_number' => 'NF 1',
            'purchased_at' => '2026-12-01',
            'warranty_until' => '2027-12-01',
            'location' => 'Corredor B',
        ])->assertHasNoTableActionErrors();

        $this->assertSame(
            ['SN-000010', 'SN-000011', 'SN-000012'],
            ProductSerial::query()->where('serial_number', 'like', 'SN-%')->orderBy('serial_number')->pluck('serial_number')->all(),
        );

        $component->callTableAction('bulkEntry', data: [
            'entry_mode' => 'manufacturer',
            'serial_numbers' => "000003058505\n000003058506",
            'condition' => ProductSerial::CONDITION_NEW,
            'status' => ProductSerial::STATUS_IN_STOCK,
        ])->assertHasNoTableActionErrors();

        $this->assertSame(2, ProductSerial::query()->whereIn('serial_number', ['000003058505', '000003058506'])->count());

        $component->callTableAction('editUnit', $first, data: [
            'serial_number' => '000003058504',
            'condition' => ProductSerial::CONDITION_USED,
            'status' => ProductSerial::STATUS_RESERVED,
            'supplier_id' => $supplier->id,
            'invoice_number' => '514.362',
            'purchased_at' => '2026-12-16',
            'warranty_until' => '2027-12-16',
            'location' => 'Balcão',
        ])->assertHasNoTableActionErrors();

        $first->refresh();
        $this->assertSame(ProductSerial::CONDITION_USED, $first->condition);
        $this->assertSame(ProductSerial::STATUS_RESERVED, $first->status);
        $this->assertSame('Balcão', $first->location);
        $this->assertSame('Em ordem de serviço', $first->trackingLabel());

        $this->assertSame(7, ProductSerial::query()->where('product_id', $product->id)->count());

        $matriz = Warehouse::query()->where('company_id', $company->id)->where('code', 'MATRIZ')->firstOrFail();
        app(StockMovementService::class)->register($company, [
            'warehouse_id' => $matriz->id,
            'product_id' => $product->id,
            'product_serial_id' => $internal->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 1,
        ]);

        $component->callTableAction('history', $internal)->assertHasNoTableActionErrors();

        $historyHtml = view('filament.resources.products.unit-history', [
            'serial' => $internal->fresh(),
            'movements' => $internal->stockMovements()->with('warehouse')->get(),
        ])->render();
        $this->assertStringContainsString('Movimentações da unidade', $historyHtml);
        $this->assertStringContainsString('Entrada', $historyHtml);
        $this->assertStringContainsString('Matriz', $historyHtml);

        $html = $component->html();
        $this->assertMatchesRegularExpression('/data-unit-summary="available">\s*6\s*</', $html);
        $this->assertMatchesRegularExpression('/data-unit-summary="in_service">\s*1\s*</', $html);
        $this->assertMatchesRegularExpression('/data-unit-summary="sold">\s*0\s*</', $html);
        $this->assertMatchesRegularExpression('/data-unit-summary="unavailable">\s*0\s*</', $html);
    }

    public function test_duplicate_serial_is_rejected_and_navigation_hides_legacy_stock_screens(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertFalse(WarehouseResource::shouldRegisterNavigation());
        $this->assertFalse(ProductSerialResource::shouldRegisterNavigation());

        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Serial',
            'unit' => 'un',
            'manages_serials' => true,
            'is_active' => true,
        ]);

        $company->productSerials()->create([
            'product_id' => $product->id,
            'serial_number' => 'SN-001',
        ]);

        try {
            app(ProductUnitService::class)->create($product, [
                'serial_number' => 'sn-001',
            ]);
            $this->fail('Não deveria permitir número de série duplicado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('serial_number', $exception->errors());
        }
    }

    public function test_product_selection_autofills_sale_and_service_order_item_data(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Preenchido',
            'type' => ProductType::Product->value,
            'unit' => 'un',
            'cost_cents' => 30,
            'price_cents' => 50,
            'is_active' => true,
        ]);
        $inactive = $company->products()->create([
            'sku' => '0002',
            'name' => 'Produto Inativo',
            'is_active' => false,
        ]);

        $customer = $company->customers()->create(['name' => 'Cliente Teste', 'is_active' => true]);
        $credit = PaymentMethod::query()
            ->where('company_id', $company->id)
            ->where('name', 'Dinheiro')
            ->firstOrFail();

        $order = app(SaleService::class)->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $credit->id,
            'issue_date' => '2026-12-31',
            'installments' => 1,
            'first_due_date' => '2026-12-31',
        ]);

        Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => EditSalesOrder::class,
        ])
            ->mountTableAction('create')
            ->setTableActionData([
                'type' => SaleItemType::Product->value,
                'product_id' => $product->id,
            ])
            ->assertTableActionDataSet([
                'description' => 'Produto Preenchido',
                'unit_price_cents' => '50.00',
                'unit_cost_cents' => '30.00',
            ]);

        $serviceOrder = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'equipment' => 'Notebook',
            'reported_issue' => 'Não liga',
        ]);

        Livewire::test(ServiceOrderItemsRelationManager::class, [
            'ownerRecord' => $serviceOrder,
            'pageClass' => EditServiceOrder::class,
        ])
            ->mountTableAction('create')
            ->setTableActionData([
                'type' => ServiceOrderItemType::Product->value,
                'product_id' => $product->id,
            ])
            ->assertTableActionDataSet([
                'description' => 'Produto Preenchido',
                'unit_price_cents' => '50.00',
                'unit_cost_cents' => '30.00',
            ]);
    }

    private function setUpTenant(Company $company, User $user): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
    }
}
