<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Enums\ProductKind;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Modules\Estoque\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Modules\Estoque\Filament\Resources\ProductResource\RelationManagers\ProductUnitsRelationManager;
use App\Modules\Estoque\Filament\Resources\ProductSerialResource;
use App\Modules\Estoque\Filament\Resources\WarehouseResource;
use App\Modules\Estoque\Livewire\ProductCategoryManager;
use App\Modules\Estoque\Livewire\ProductCompositionManager;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\ProductCategory;
use App\Modules\Estoque\Models\ProductKitItem;
use App\Modules\Estoque\Models\ProductSerial;
use App\Modules\Estoque\Models\ProductUnit;
use App\Modules\Estoque\Models\ProductVariation;
use App\Modules\Estoque\Models\StockMovement;
use App\Modules\Estoque\Models\Warehouse;
use App\Modules\Estoque\Services\ProductBarcodeService;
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
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_form_creates_catalog_product_with_category_and_subcategory_and_standard_list(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $category = $company->productCategories()->create(['name' => 'Eletrônicos', 'is_active' => true]);
        $subcategory = $company->productCategories()->create([
            'name' => 'Notebooks',
            'parent_id' => $category->id,
            'is_active' => true,
        ]);
        $brand = $company->productBrands()->create(['name' => 'ACME', 'is_active' => true]);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor Teste']);

        Livewire::test(CreateProduct::class)
            ->assertFormFieldDoesNotExist('type')
            ->assertFormFieldDoesNotExist('ncm_ex')
            ->fillForm([
                'sku' => '0042',
                'name' => 'Notebook Teste',
                'kind' => ProductKind::Variable->value,
                'sell_on_ecommerce' => '1',
                'is_active' => true,
                'category_id' => $category->id,
                'subcategory_id' => $subcategory->id,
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
        $this->assertSame(ProductKind::Variable, $product->kind);
        $this->assertTrue($product->sell_on_ecommerce);
        $this->assertSame($category->id, $product->category_id);
        $this->assertSame($subcategory->id, $product->subcategory_id);
        $this->assertSame($brand->id, $product->brand_id);
        $this->assertSame($supplier->id, $product->supplier_id);
        $this->assertSame(100000, (int) $product->getRawOriginal('cost_cents'));
        $this->assertSame(150000, (int) $product->getRawOriginal('price_cents'));
        $this->assertSame(['matriz', 'filial'], $product->location_units);
        $this->assertSame('Matriz / Filial · Prateleira/Corredor A · Nº 22', $product->locationLabel());
        $this->assertSame(33.3, $product->marginPercent());
        $this->assertSame(50.0, $product->markupPercent());
        $this->assertFalse(Schema::hasColumn('products', 'type'));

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
            ->assertSee('Buscar por Código, nome do produto, código de barras, descrição, categoria ou marca', false)
            ->assertSeeText('Novo produto')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Restaurar padrão')
            ->assertSee('data-summary="total"', false)
            ->assertSeeText('Notebook Teste')
            ->assertSeeText('Eletrônicos')
            ->assertSeeText('Notebooks')
            ->assertSeeText('ACME')
            ->assertSeeText('50,0%')
            ->assertSeeText('Código')
            ->assertDontSeeText('SKU')
            ->assertDontSeeText('Tipo');

        $this->get("/admin/{$company->id}/products/{$product->id}/edit")
            ->assertOk()
            ->assertSeeText('Editar produto')
            ->assertSeeText('Dados do produto')
            ->assertSeeText('Nome do Produto')
            ->assertSeeText('Código de barras')
            ->assertSeeText('Data cadastro')
            ->assertSeeText('Tipo')
            ->assertSeeText('Vender no e-commerce')
            ->assertSeeText('Código NCM')
            ->assertSeeText('Categoria')
            ->assertSeeText('Subcategoria')
            ->assertSeeText('Marca')
            ->assertSeeText('Código')
            ->assertDontSeeText('SKU')
            ->assertSeeText('Gerenciar unidades')
            ->assertDontSeeText('Ative e salve para gerenciar o Controle de unidades abaixo.')
            ->assertDontSeeText('Nova unidade');

    }

    public function test_edit_product_opens_units_modal_from_form_button_with_relation_manager_inside(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $product = $company->products()->create([
            'sku' => '0044',
            'name' => 'Produto com modal de unidades',
            'unit' => 'un',
            'price_cents' => 3000,
            'manages_serials' => true,
            'is_active' => true,
        ]);

        $action = TestAction::make('manageUnits')->schemaComponent('manages_serials');

        $page = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertSeeText('Gerenciar unidades')
            ->assertDontSeeText('Nova unidade')
            ->assertActionVisible($action)
            ->mountAction($action)
            ->assertActionMounted($action);

        $mountedAction = $page->instance()->getMountedAction();

        $this->assertNotNull($mountedAction);
        $this->assertSame('Controle de unidades', $mountedAction->getModalHeading());
        $this->assertNotNull($mountedAction->getModalContent());
        $this->assertStringContainsString(
            'acos-units-modal',
            (string) $mountedAction->getExtraModalWindowAttributeBag()->get('class'),
        );
    }

    public function test_create_product_can_save_and_open_units_modal_from_form_button(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        Livewire::test(CreateProduct::class)
            ->assertDontSeeText('Gerenciar unidades')
            ->fillForm(['manages_serials' => true])
            ->assertSeeText('Gerenciar unidades');

        $component = Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0045',
                'name' => 'Produto criado pelo modal',
                'unit' => 'un',
                'cost_cents' => '10,00',
                'price_cents' => '20,00',
                'manages_serials' => true,
            ])
            ->call('createAndOpenUnits')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $product = Product::query()->where('sku', '0045')->firstOrFail();
        $redirect = $component->effects['redirect'] ?? null;

        $this->assertNotNull($redirect);
        $this->assertStringContainsString('/products/'.$product->getRouteKey().'/edit', $redirect);
        $this->assertStringContainsString('action=manageUnits', $redirect);
        $this->assertStringContainsString('schemaComponent', $redirect);
    }

    public function test_unit_field_lists_default_units_and_allows_quick_creating_measurement_units(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertDatabaseHas('product_units', ['company_id' => $company->id, 'name' => 'un']);
        $this->assertDatabaseHas('product_units', ['company_id' => $company->id, 'name' => 'kg']);

        Livewire::test(CreateProduct::class)
            ->assertFormFieldExists('unit')
            ->callFormComponentAction('unit', 'createOption', data: ['name' => 'CX'])
            ->assertHasNoFormComponentActionErrors()
            ->assertFormSet(['unit' => 'cx']);

        $this->assertDatabaseHas('product_units', [
            'company_id' => $company->id,
            'name' => 'cx',
            'is_active' => true,
        ]);

        Livewire::test(CreateProduct::class)
            ->callFormComponentAction('unit', 'createOption', data: ['name' => ' cx '])
            ->assertHasNoFormComponentActionErrors();

        $this->assertSame(1, ProductUnit::query()->where('company_id', $company->id)->where('name', 'cx')->count());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0099',
                'name' => 'Produto Caixa',
                'unit' => 'cx',
                'cost_cents' => '10,00',
                'price_cents' => '20,00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'company_id' => $company->id,
            'name' => 'Produto Caixa',
            'unit' => 'cx',
        ]);
    }

    public function test_barcode_can_be_generated_from_product_form_in_ean8_sequence(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $service = app(ProductBarcodeService::class);

        $this->assertSame('29000012', $service->generateEan8($company));

        $company->products()->create([
            'sku' => '0005',
            'name' => 'Produto Existente',
            'barcode' => '29000012',
        ]);

        $this->assertSame('29000029', $service->generateEan8($company));

        Livewire::test(CreateProduct::class)
            ->assertFormComponentActionExists('barcode', 'generateBarcode')
            ->fillForm([
                'sku' => '0009',
                'name' => 'Produto com EAN',
                'unit' => 'un',
                'cost_cents' => '10,00',
                'price_cents' => '20,00',
            ])
            ->callFormComponentAction('barcode', 'generateBarcode')
            ->assertHasNoFormComponentActionErrors()
            ->assertFormSet(['barcode' => '29000029'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'company_id' => $company->id,
            'name' => 'Produto com EAN',
            'barcode' => '29000029',
            'kind' => ProductKind::Simple->value,
            'sell_on_ecommerce' => false,
        ]);
    }

    public function test_category_manager_creates_four_level_hierarchy_and_selection_fills_form(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        Livewire::test(CreateProduct::class)
            ->assertFormComponentActionExists('category_id', 'createOption');

        $manager = Livewire::test(ProductCategoryManager::class, ['companyId' => $company->id])
            ->assertSeeText('Criar nova categoria principal')
            ->assertSeeText('Fechar')
            ->assertSeeText('Selecionar');

        $manager->call('startCreateRoot')
            ->set('newRootName', 'Eletrônicos')
            ->call('createRoot')
            ->assertHasNoErrors();

        $root = ProductCategory::query()->where('name', 'Eletrônicos')->firstOrFail();
        $this->assertNull($root->parent_id);
        $this->assertSame(1, $root->position);

        $manager->call('startAddChild', $root->id)
            ->set('newChildName', 'Notebooks')
            ->call('createChild')
            ->assertHasNoErrors();
        $level2 = ProductCategory::query()->where('name', 'Notebooks')->firstOrFail();
        $this->assertSame($root->id, $level2->parent_id);

        $manager->call('startAddChild', $level2->id)
            ->set('newChildName', 'Gamers')
            ->call('createChild')
            ->assertHasNoErrors();
        $level3 = ProductCategory::query()->where('name', 'Gamers')->firstOrFail();
        $this->assertSame($level2->id, $level3->parent_id);

        $manager->call('startAddChild', $level3->id)
            ->set('newChildName', 'Acessórios')
            ->call('createChild')
            ->assertHasNoErrors();
        $level4 = ProductCategory::query()->where('name', 'Acessórios')->firstOrFail();
        $this->assertSame($level3->id, $level4->parent_id);

        $manager->call('startAddChild', $level4->id)
            ->assertSet('addingChildTo', null);

        $manager->call('selectCategory', $level4->id)
            ->call('confirmSelection');

        Livewire::test(CreateProduct::class)
            ->call('applyProductCategorySelection', $root->id)
            ->assertSet('data.category_id', $root->id)
            ->assertSet('data.subcategory_id', null)
            ->call('applyProductCategorySelection', $level2->id)
            ->assertSet('data.category_id', $root->id)
            ->assertSet('data.subcategory_id', $level2->id)
            ->call('applyProductCategorySelection', $level4->id)
            ->assertSet('data.category_id', $root->id)
            ->assertSet('data.subcategory_id', $level4->id);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0050',
                'name' => 'Notebook Gamer',
                'unit' => 'un',
                'cost_cents' => '100,00',
                'price_cents' => '200,00',
                'category_id' => $root->id,
                'subcategory_id' => $level4->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Notebook Gamer')->firstOrFail();
        $this->assertSame($root->id, $product->category_id);
        $this->assertSame($level4->id, $product->subcategory_id);
    }

    public function test_category_manager_reorders_moves_edits_deletes_and_blocks_invalid_moves(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $rootA = $company->productCategories()->create(['name' => 'Raiz A', 'position' => 1, 'is_active' => true]);
        $rootB = $company->productCategories()->create(['name' => 'Raiz B', 'position' => 2, 'is_active' => true]);
        $childA = $company->productCategories()->create(['name' => 'Filha A', 'parent_id' => $rootA->id, 'position' => 1, 'is_active' => true]);
        $childB = $company->productCategories()->create(['name' => 'Filha B', 'parent_id' => $rootB->id, 'position' => 1, 'is_active' => true]);
        $level3 = $company->productCategories()->create(['name' => 'Neta A', 'parent_id' => $childA->id, 'position' => 1, 'is_active' => true]);
        $level4 = $company->productCategories()->create(['name' => 'Bisneta A', 'parent_id' => $level3->id, 'position' => 1, 'is_active' => true]);

        $manager = Livewire::test(ProductCategoryManager::class, ['companyId' => $company->id]);

        $manager->call('startEdit', $childA->id)
            ->set('editingName', 'Filha A Editada')
            ->call('saveEdit')
            ->assertHasNoErrors();
        $this->assertSame('Filha A Editada', $childA->fresh()->name);

        $manager->call('reorderCategory', $childB->id, $rootA->id, [$childA->id, $childB->id]);
        $childB->refresh();
        $childA->refresh();
        $this->assertSame($rootA->id, $childB->parent_id);
        $this->assertSame(1, $childA->position);
        $this->assertSame(2, $childB->position);

        $manager->call('reorderCategory', $rootA->id, $childB->id, [$childB->id, $rootA->id]);
        $this->assertNull($rootA->fresh()->parent_id);

        $manager->call('reorderCategory', $rootB->id, $level4->id, [$level4->id, $rootB->id]);
        $this->assertNull($rootB->fresh()->parent_id);

        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Categoria',
            'category_id' => $rootA->id,
            'unit' => 'un',
        ]);

        $manager->call('deleteCategory', $rootA->id);
        $this->assertNotSoftDeleted('product_categories', ['id' => $rootA->id]);

        $manager->call('deleteCategory', $product->category_id === $rootA->id ? $childA->id : $rootA->id);
        $this->assertNotSoftDeleted('product_categories', ['id' => $childA->id]);

        $empty = $company->productCategories()->create(['name' => 'Vazia', 'position' => 9, 'is_active' => true]);
        $manager->call('deleteCategory', $empty->id);
        $this->assertSoftDeleted('product_categories', ['id' => $empty->id]);
    }

    public function test_subcategory_can_still_be_quick_created_in_product_form(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $category = $company->productCategories()->create(['name' => 'Periféricos', 'is_active' => true, 'position' => 1]);

        Livewire::test(CreateProduct::class)
            ->fillForm(['category_id' => $category->id])
            ->callFormComponentAction('subcategory_id', 'createOption', data: ['name' => 'Teclados'])
            ->assertHasNoFormComponentActionErrors();

        $subcategory = ProductCategory::query()->where('name', 'Teclados')->firstOrFail();
        $this->assertSame($category->id, $subcategory->parent_id);
        $this->assertSame($company->id, $subcategory->company_id);
        $this->assertSame(1, $subcategory->position);

        $otherCategory = $company->productCategories()->create(['name' => 'Outros', 'is_active' => true]);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'sku' => '0001',
                'name' => 'Produto Subcategoria Errada',
                'unit' => 'un',
                'cost_cents' => '10,00',
                'price_cents' => '20,00',
                'category_id' => $otherCategory->id,
                'subcategory_id' => $subcategory->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['subcategory_id']);
    }

    public function test_product_list_filters_search_category_hierarchy_and_adjust_stock_action(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $this->assertSame(2, Warehouse::query()->where('company_id', $company->id)->count());
        $this->assertDatabaseHas('warehouses', ['company_id' => $company->id, 'code' => 'MATRIZ', 'name' => 'Matriz']);
        $this->assertDatabaseHas('warehouses', ['company_id' => $company->id, 'code' => 'FILIAL', 'name' => 'Filial']);

        $categoryA = $company->productCategories()->create(['name' => 'Categoria A', 'is_active' => true]);
        $subcategoryA = $company->productCategories()->create(['name' => 'Sub A', 'parent_id' => $categoryA->id, 'is_active' => true]);
        $categoryB = $company->productCategories()->create(['name' => 'Categoria B', 'is_active' => true]);

        $alpha = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Alpha',
            'category_id' => $categoryA->id,
            'subcategory_id' => $subcategoryA->id,
            'unit' => 'un',
            'cost_cents' => 40,
            'price_cents' => 100,
            'min_stock' => 2,
            'is_active' => true,
        ]);
        $beta = $company->products()->create([
            'sku' => '0002',
            'name' => 'Produto Beta',
            'category_id' => $categoryB->id,
            'unit' => 'un',
            'price_cents' => 25,
            'is_active' => false,
        ]);
        $gamma = $company->products()->create([
            'sku' => '0003',
            'name' => 'Produto Gama',
            'category_id' => $categoryA->id,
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
            ->assertSeeText('Produto Beta')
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
            ->assertDontSeeText('Produto Beta');

        $component->set('statusFilter', '')
            ->set('categoryFilter', $categoryB->id)
            ->assertSeeText('Produto Beta')
            ->assertDontSeeText('Produto Alpha');

        $component->call('resetCadastroFilters')
            ->set('categoryFilter', $categoryA->id)
            ->set('subcategoryFilter', $subcategoryA->id)
            ->assertSeeText('Produto Alpha')
            ->assertDontSeeText('Produto Gama')
            ->assertDontSeeText('Produto Beta');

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
            ->assertDontSeeText('Produto Beta');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'Gama')
            ->assertSeeText('Produto Gama')
            ->assertDontSeeText('Produto Alpha');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'Sub A')
            ->assertSeeText('Produto Alpha')
            ->assertDontSeeText('Produto Beta')
            ->set('tableSearch', '');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', '')
            ->assertTableActionVisible('adjustStock', $alpha)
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
    }

    public function test_composition_action_appears_only_for_variable_and_kit_products(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Produto Composição',
            'kind' => ProductKind::Simple->value,
            'unit' => 'un',
            'is_active' => true,
        ]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertDontSee('Composição de produtos e variações')
            ->fillForm(['kind' => ProductKind::Variable->value])
            ->assertSee('Composição de produtos e variações')
            ->fillForm(['kind' => ProductKind::Kit->value])
            ->assertSee('Composição de produtos e variações')
            ->fillForm(['kind' => ProductKind::Simple->value])
            ->assertDontSee('Composição de produtos e variações');

        Livewire::test(CreateProduct::class)
            ->assertDontSee('Composição de produtos e variações')
            ->fillForm(['kind' => ProductKind::Variable->value])
            ->assertSee('Composição de produtos e variações')
            ->fillForm(['kind' => ProductKind::Kit->value])
            ->assertSee('Composição de produtos e variações');
    }

    public function test_composition_manager_manages_product_variations_and_kit_items(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $variable = $company->products()->create([
            'sku' => '0010',
            'name' => 'Camiseta',
            'kind' => ProductKind::Variable->value,
            'unit' => 'un',
            'is_active' => true,
        ]);

        $manager = Livewire::test(ProductCompositionManager::class, [
            'companyId' => $company->id,
            'productId' => $variable->id,
        ])
            ->assertSeeText('Camiseta')
            ->assertSeeText('+ Nova variação');

        $manager->call('startCreateVariation')
            ->set('variationName', 'Azul / M')
            ->set('variationBarcode', '790000001')
            ->set('variationCost', '10,00')
            ->set('variationPrice', '25,00')
            ->call('saveVariation')
            ->assertHasNoErrors();

        $first = ProductVariation::query()->where('product_id', $variable->id)->firstOrFail();
        $this->assertSame('0001', $first->code);
        $this->assertSame('Azul / M', $first->name);
        $this->assertSame('790000001', $first->barcode);
        $this->assertSame(1000, (int) $first->getRawOriginal('cost_cents'));
        $this->assertSame(2500, (int) $first->getRawOriginal('price_cents'));
        $this->assertTrue($first->is_active);

        $manager->call('startCreateVariation')
            ->set('variationName', 'Vermelho / G')
            ->call('saveVariation')
            ->assertHasNoErrors();

        $second = ProductVariation::query()->where('product_id', $variable->id)->where('name', 'Vermelho / G')->firstOrFail();
        $this->assertSame('0002', $second->code);

        $manager->call('startEditVariation', $first->id)
            ->set('variationName', 'Azul / M Editada')
            ->set('variationPrice', '30,00')
            ->call('saveVariation')
            ->assertHasNoErrors();

        $first->refresh();
        $this->assertSame('Azul / M Editada', $first->name);
        $this->assertSame(3000, (int) $first->getRawOriginal('price_cents'));

        $manager->call('startCreateVariation')
            ->set('variationName', 'Duplicada')
            ->set('variationCode', '0001')
            ->call('saveVariation')
            ->assertHasErrors(['variationCode']);

        $manager->call('deleteVariation', $second->id);
        $this->assertSoftDeleted('product_variations', ['id' => $second->id]);

        $kit = $company->products()->create([
            'sku' => '0020',
            'name' => 'Kit Escritório',
            'kind' => ProductKind::Kit->value,
            'unit' => 'un',
            'is_active' => true,
        ]);
        $componentA = $company->products()->create(['sku' => '0021', 'name' => 'Caneta', 'unit' => 'un', 'price_cents' => 5, 'is_active' => true]);
        $componentB = $company->products()->create(['sku' => '0022', 'name' => 'Caderno', 'unit' => 'un', 'price_cents' => 15, 'is_active' => true]);

        $kitManager = Livewire::test(ProductCompositionManager::class, [
            'companyId' => $company->id,
            'productId' => $kit->id,
        ])
            ->assertSeeText('Kit Escritório')
            ->assertSeeText('+ Adicionar produto');

        $kitManager->call('startAddKitItem')
            ->set('kitProductId', $componentA->id)
            ->set('kitQuantity', '2')
            ->call('saveKitItem')
            ->assertHasNoErrors();

        $item = ProductKitItem::query()->where('product_id', $kit->id)->firstOrFail();
        $this->assertSame($componentA->id, $item->component_product_id);
        $this->assertSame(2.0, (float) $item->quantity);

        $kitManager->call('startEditKitItem', $item->id)
            ->set('kitQuantity', '3')
            ->call('saveKitItem')
            ->assertHasNoErrors();
        $this->assertSame(3.0, (float) $item->fresh()->quantity);

        $kitManager->call('startAddKitItem')
            ->set('kitProductId', $componentA->id)
            ->set('kitQuantity', '1')
            ->call('saveKitItem')
            ->assertHasErrors(['kitProductId']);

        $kitManager->call('startAddKitItem')
            ->set('kitProductId', $kit->id)
            ->set('kitQuantity', '1')
            ->call('saveKitItem')
            ->assertHasErrors(['kitProductId']);

        $kitManager->call('startAddKitItem')
            ->set('kitProductId', $componentB->id)
            ->set('kitQuantity', '1')
            ->call('saveKitItem')
            ->assertHasNoErrors();

        $this->assertSame(2, ProductKitItem::query()->where('product_id', $kit->id)->count());

        $kitManager->call('deleteKitItem', $item->id);
        $this->assertSame(1, ProductKitItem::query()->where('product_id', $kit->id)->count());
    }

    public function test_units_relation_manager_creates_edits_bulk_units_and_shows_full_ficha_with_timeline(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $supplier = $company->suppliers()->create(['name' => 'PRIMEX DISTRIBUIDORA DE TECNOLOGIA LTDA.']);
        $customer = $company->customers()->create(['name' => 'Cliente OS', 'is_active' => true]);
        $product = $company->products()->create([
            'sku' => '0001',
            'name' => 'Notebook Unidade',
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
            ->assertTableActionVisible('createUnit')
            ->assertTableActionVisible('bulkEntry')
            ->assertSeeTextInOrder(['Nova unidade', 'Entrada em lote', 'Nenhuma unidade cadastrada']);

        $component->callTableAction('createUnit', data: [
            'serial_number' => '000003058504',
            'condition' => ProductSerial::CONDITION_NEW,
            'status' => ProductSerial::STATUS_IN_STOCK,
            'supplier_id' => $supplier->id,
            'invoice_number' => '514.362',
            'purchased_at' => '2026-12-16',
            'warranty_until' => '2027-12-16',
            'location' => 'Prateleira A · Nº 22',
            'cost_cents' => '42,99',
            'notes' => 'Produto revisado',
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
        $this->assertSame(4299, (int) $first->getRawOriginal('cost_cents'));
        $this->assertSame('Produto revisado', $first->notes);
        $this->assertSame('No estoque', $first->trackingLabel());
        $this->assertDatabaseHas('product_serial_events', [
            'product_serial_id' => $first->id,
            'type' => 'entry',
            'title' => 'Entrada',
        ]);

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
            'cost_cents' => '45,00',
            'notes' => 'Em análise',
        ])->assertHasNoTableActionErrors();

        $first->refresh();
        $this->assertSame(ProductSerial::CONDITION_USED, $first->condition);
        $this->assertSame(ProductSerial::STATUS_RESERVED, $first->status);
        $this->assertSame('Balcão', $first->location);
        $this->assertSame(4500, (int) $first->getRawOriginal('cost_cents'));
        $this->assertSame('Em análise', $first->notes);
        $this->assertSame('Em ordem de serviço', $first->trackingLabel());
        $this->assertDatabaseHas('product_serial_events', [
            'product_serial_id' => $first->id,
            'type' => 'status',
            'title' => 'Situação alterada',
        ]);

        $this->assertSame(7, ProductSerial::query()->where('product_id', $product->id)->count());

        $matriz = Warehouse::query()->where('company_id', $company->id)->where('code', 'MATRIZ')->firstOrFail();
        app(StockMovementService::class)->register($company, [
            'warehouse_id' => $matriz->id,
            'product_id' => $product->id,
            'product_serial_id' => $internal->id,
            'type' => StockMovement::TYPE_IN,
            'quantity' => 1,
        ]);

        $this->assertDatabaseHas('product_serial_events', [
            'product_serial_id' => $internal->id,
            'type' => 'stock_in',
            'title' => 'Entrada em estoque',
        ]);

        $serviceOrder = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ]);

        $first->update(['service_order_id' => $serviceOrder->id]);
        $first->refresh();
        $this->assertDatabaseHas('product_serial_events', [
            'product_serial_id' => $first->id,
            'type' => 'os_link',
            'title' => 'Vínculo OS',
            'service_order_id' => $serviceOrder->id,
        ]);
        $this->assertSame('OS #'.$serviceOrder->number, $first->trackingLabel());

        $first->update(['service_order_id' => null]);
        $first->refresh();
        $this->assertDatabaseHas('product_serial_events', [
            'product_serial_id' => $first->id,
            'type' => 'os_unlink',
            'title' => 'Remoção OS',
        ]);

        $component->callTableAction('history', $first)->assertHasNoTableActionErrors();

        $fichaHtml = view('filament.resources.products.unit-history', [
            'serial' => $first->fresh()->load(['supplier', 'product', 'serviceOrder', 'batch']),
            'events' => $first->events()->with(['user', 'serviceOrder'])->get(),
        ])->render();

        $this->assertStringContainsString('Ficha da unidade ACO-U000001', $fichaHtml);
        $this->assertStringContainsString('Identificação', $fichaHtml);
        $this->assertStringContainsString('Aquisição', $fichaHtml);
        $this->assertStringContainsString('Garantia e observações', $fichaHtml);
        $this->assertStringContainsString('Nota/lote:', $fichaHtml);
        $this->assertStringContainsString('514.362 / —', $fichaHtml);
        $this->assertStringContainsString('R$ 45,00', $fichaHtml);
        $this->assertStringContainsString('Em análise', $fichaHtml);
        $this->assertStringContainsString('Trilha desta unidade', $fichaHtml);
        $this->assertStringContainsString('Entrada', $fichaHtml);
        $this->assertStringContainsString('Vínculo OS', $fichaHtml);
        $this->assertStringContainsString('Remoção OS', $fichaHtml);
        $this->assertStringContainsString('OS #'.$serviceOrder->number, $fichaHtml);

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
            'unit' => 'un',
            'cost_cents' => 30,
            'price_cents' => 50,
            'is_active' => true,
        ]);

        $customer = $company->customers()->create(['name' => 'Cliente Teste', 'is_active' => true]);
        $cash = PaymentMethod::query()
            ->where('company_id', $company->id)
            ->where('name', 'Dinheiro')
            ->firstOrFail();

        $order = app(SaleService::class)->createOrder($company, [
            'customer_id' => $customer->id,
            'payment_method_id' => $cash->id,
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
