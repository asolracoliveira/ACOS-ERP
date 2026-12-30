<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Models\Acquirer;
use App\Modules\Financeiro\Models\AcquirerBrand;
use App\Modules\Financeiro\Models\CardBrand;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Enums\SalesOrderStatus;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages\ListSalesOrders;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\RelationManagers\ItemsRelationManager;
use App\Modules\Vendas\Models\Sale;
use App\Modules\Vendas\Models\SalesOrder;
use App\Modules\Vendas\Services\SaleService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VendasTest extends TestCase
{
    use RefreshDatabase;

    public function test_pedido_create_items_and_confirm_converts_to_sale_with_all_negotiation_data(): void
    {
        $company = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente Venda']);
        $seller = $company->sellers()->create(['name' => 'Vendedor Venda']);
        $paymentMethod = $company->paymentMethods()->create(['name' => 'Boleto 30/60/90', 'type' => 'boleto']);
        $product = $company->products()->create(['name' => 'Produto Venda', 'price_cents' => 50]);
        $service = $company->products()->create(['name' => 'Serviço Venda', 'price_cents' => 25]);

        $serviceLayer = app(SaleService::class);
        $order = $serviceLayer->createOrder($company, [
            'customer_id' => $customer->id,
            'seller_id' => $seller->id,
            'issue_date' => '2026-12-27',
            'expected_delivery_date' => '2027-01-10',
            'payment_method_id' => $paymentMethod->id,
            'payment_terms' => '30/60/90 dias',
            'installments' => 3,
            'first_due_date' => '2027-01-27',
            'interval_days' => 30,
            'discount_cents' => 1000,
            'negotiation_notes' => 'Cliente negociou desconto para fechamento no mês.',
        ]);

        $this->assertSame(1, $order->number);
        $this->assertSame(SalesOrderStatus::Orcamento, $order->status);
        $this->assertSame(0, $order->total_cents);

        $serviceLayer->addItem($order, [
            'type' => SaleItemType::Product->value,
            'product_id' => $product->id,
            'description' => 'Produto Venda',
            'quantity' => 2,
            'unit_price_cents' => 5000,
            'unit_cost_cents' => 3000,
        ]);
        $serviceLayer->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço de instalação',
            'quantity' => 1,
            'unit_price_cents' => 2500,
        ]);

        $order->refresh();
        $this->assertSame(10000, $order->products_total_cents);
        $this->assertSame(2500, $order->services_total_cents);
        $this->assertSame(11500, $order->total_cents);
        $this->assertCount(2, $order->items);

        $sale = $serviceLayer->confirmOrder($order, null);

        $this->assertSame(1, $sale->number);
        $this->assertSame(1, $sale->sales_order_number);
        $this->assertSame($order->id, $sale->sales_order_id);
        $this->assertSame($customer->id, $sale->customer_id);
        $this->assertSame($seller->id, $sale->seller_id);
        $this->assertSame($paymentMethod->id, $sale->payment_method_id);
        $this->assertSame('30/60/90 dias', $sale->payment_terms);
        $this->assertSame(3, $sale->installments);
        $this->assertSame('2027-01-27', $sale->first_due_date?->toDateString());
        $this->assertSame(30, $sale->interval_days);
        $this->assertSame('2027-01-10', $sale->expected_delivery_date?->toDateString());
        $this->assertSame(1000, $sale->discount_cents);
        $this->assertSame(10000, $sale->products_total_cents);
        $this->assertSame(2500, $sale->services_total_cents);
        $this->assertSame(11500, $sale->total_cents);
        $this->assertSame('Cliente negociou desconto para fechamento no mês.', $sale->negotiation_notes);
        $this->assertNotNull($sale->confirmed_at);
        $this->assertCount(2, $sale->items);
        $this->assertSame('Produto Venda', $sale->items->firstWhere('type', SaleItemType::Product)->description);
        $this->assertSame(10000, $sale->items->firstWhere('type', SaleItemType::Product)->subtotal_cents);
        $this->assertSame('Serviço de instalação', $sale->items->firstWhere('type', SaleItemType::Service)->description);

        $order->refresh();
        $this->assertSame(SalesOrderStatus::Pedido, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertTrue($order->sale->is($sale));

        $order2 = $serviceLayer->createOrder($company, [
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-28',
        ]);
        $serviceLayer->addItem($order2, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço avulso',
            'quantity' => 1,
            'unit_price_cents' => 5000,
        ]);
        $order2->refresh()->update([
            'payment_method_id' => $paymentMethod->id,
            'first_due_date' => '2027-02-01',
        ]);

        $sale2 = $serviceLayer->confirmOrder($order2->refresh(), null);

        $this->assertSame(2, $order2->number);
        $this->assertSame(2, $sale2->number);
        $this->assertSame(2, $sale2->sales_order_number);
        $this->assertFalse($sale->is($sale2));
    }

    public function test_order_confirmation_validations_and_companies_are_isolated(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $customerA = $companyA->customers()->create(['name' => 'Cliente A']);
        $customerB = $companyB->customers()->create(['name' => 'Cliente B']);
        $paymentMethodA = $companyA->paymentMethods()->create(['name' => 'PIX Loja', 'type' => 'pix']);
        $serviceLayer = app(SaleService::class);

        $order = $serviceLayer->createOrder($companyA, [
            'customer_id' => $customerA->id,
            'issue_date' => '2026-12-27',
            'first_due_date' => '2027-01-01',
        ]);

        $this->assertValidationError(fn () => $serviceLayer->confirmOrder($order, null), 'payment_method_id');

        $order->update(['payment_method_id' => $paymentMethodA->id]);

        $this->assertValidationError(fn () => $serviceLayer->confirmOrder($order->refresh(), null), 'items');

        $serviceLayer->addItem($order, [
            'type' => SaleItemType::Service->value,
            'description' => 'Serviço',
            'quantity' => 1,
            'unit_price_cents' => 1000,
        ]);
        $order->refresh()->update(['first_due_date' => null]);

        $this->assertValidationError(fn () => $serviceLayer->confirmOrder($order->refresh(), null), 'first_due_date');

        $order->refresh()->update(['first_due_date' => '2027-01-01']);
        $sale = $serviceLayer->confirmOrder($order->refresh(), null);
        $this->assertSame(1, $sale->number);

        $this->assertValidationError(fn () => $serviceLayer->confirmOrder($order->refresh(), null), 'status');
        $this->assertValidationError(fn () => $serviceLayer->addItem($order->refresh(), [
            'type' => SaleItemType::Service->value,
            'description' => 'Outro',
            'quantity' => 1,
            'unit_price_cents' => 1000,
        ]), 'status');

        $orderB = $serviceLayer->createOrder($companyB, [
            'customer_id' => $customerB->id,
            'issue_date' => '2026-12-27',
        ]);
        $this->assertSame(1, $orderB->number);

        $this->assertValidationError(fn () => $serviceLayer->createOrder($companyA, [
            'customer_id' => $customerB->id,
            'issue_date' => '2026-12-27',
        ]), 'customer_id');

        $draft = $serviceLayer->createOrder($companyA, [
            'customer_id' => $customerA->id,
            'issue_date' => '2026-12-27',
        ]);
        $cancelled = $serviceLayer->cancelOrder($draft, null);
        $this->assertSame(SalesOrderStatus::Cancelado, $cancelled->status);
        $this->assertValidationError(fn () => $serviceLayer->confirmOrder($cancelled, null), 'status');

        $orderC = $serviceLayer->createOrder($companyA, [
            'customer_id' => $customerA->id,
            'issue_date' => '2026-12-27',
        ]);
        $this->assertSame(3, $orderC->number);
    }

    public function test_sales_pages_render_and_policies_enforce_roles_and_company(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $reader = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $otherCompany = Company::factory()->create();
        $outsider = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Cliente Página Venda']);
        $paymentMethod = $company->paymentMethods()->create(['name' => 'Cartão 3x', 'type' => 'credit_card']);
        $brand = AcquirerBrand::query()->where('name', 'Bin')->firstOrFail();
        $acquirer = Acquirer::create([
            'company_id' => $company->id,
            'acquirer_brand_id' => $brand->id,
            'name' => 'Bin',
            'code' => '1',
            'is_active' => true,
            'allows_installments' => true,
            'max_installments' => 3,
        ]);
        $serviceLayer = app(SaleService::class);
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();

        $order = $serviceLayer->createOrder($company, [
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-27',
            'expected_delivery_date' => '2027-01-15',
            'payment_method_id' => $paymentMethod->id,
            'acquirer_id' => $acquirer->id,
            'card_brand_id' => $visa->id,
            'payment_terms' => '3x sem juros',
            'installments' => 3,
            'first_due_date' => '2027-01-27',
            'interval_days' => 30,
            'negotiation_notes' => 'Entrega combinada para 15/01.',
        ]);
        $serviceLayer->addItem($order, [
            'type' => SaleItemType::Product->value,
            'description' => 'Item vendido',
            'quantity' => 2,
            'unit_price_cents' => 7500,
        ]);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sales-orders")
            ->assertOk()
            ->assertSeeText('Vendas')
            ->assertSeeText('Pedidos de venda')
            ->assertSeeText('Novo pedido de venda')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar pedido por Número, Cliente, Vendedor ou Forma de pagamento', false)
            ->assertDontSee('acos-summary-card', false)
            ->assertSeeText('Cliente Página Venda')
            ->assertSeeText('Orçamento');

        $createHtml = $this->actingAs($admin)
            ->get("/admin/{$company->id}/sales-orders/create")
            ->assertOk()
            ->assertSeeText('Vendas')
            ->assertSeeText('Pedido de venda novo')
            ->assertSeeText('Novo Pedido de Venda')
            ->assertDontSeeText('Criar Pedido de venda')
            ->assertSeeText('Negociação do pedido')
            ->assertSeeText('Status')
            ->assertSeeText('Cancelar')
            ->assertSeeText('Salvar e inserir novo')
            ->getContent();

        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));
        $this->assertSame([
            'Orçamento',
            'Pedido',
            'Aberto',
            'Faturado',
            'Em Andamento',
            'Finalizado',
            'Cancelado',
            'Aguardando Peças',
            'Aprovado',
        ], array_values(SalesOrderStatus::options()));

        $this->assertContains(
            ItemsRelationManager::class,
            SalesOrderResource::getRelations(),
        );

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sales-orders/{$order->id}/edit")
            ->assertOk()
            ->assertSeeText('Negociação do pedido')
            ->assertSeeText('Confirmar pedido');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Filament::setTenant($company);

        Livewire::test(ListSalesOrders::class)
            ->assertTableActionVisible('confirm', $order)
            ->callTableAction('confirm', $order)
            ->assertHasNoTableActionErrors();

        $sale = Sale::query()->where('sales_order_id', $order->id)->firstOrFail();
        $this->assertSame(SalesOrderStatus::Pedido, $order->refresh()->status);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sales")
            ->assertOk()
            ->assertSeeText('Vendas')
            ->assertSeeText('Cliente Página Venda')
            ->assertSeeText('Cartão 3x');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sales/{$sale->id}")
            ->assertOk()
            ->assertSeeText('Dados da venda')
            ->assertSeeText('Condições da negociação')
            ->assertSeeText('Bandeira')
            ->assertSeeText('Visa')
            ->assertSeeText('3x sem juros')
            ->assertSeeText('3x')
            ->assertSeeText('Entrega combinada para 15/01.')
            ->assertSeeText('Item vendido')
            ->assertSeeText('Conciliação de cartões')
            ->assertSeeText('150.00');

        $this->actingAs($reader)
            ->get("/admin/{$company->id}/sales")
            ->assertOk();

        $this->actingAs($reader)
            ->get("/admin/{$company->id}/sales-orders")
            ->assertOk();

        $this->actingAs($reader)
            ->get("/admin/{$company->id}/sales-orders/create")
            ->assertForbidden();

        $this->actingAs($outsider)
            ->get("/admin/{$company->id}/sales/{$sale->id}")
            ->assertNotFound();

        $this->assertFalse($reader->can('create', SalesOrder::class));
        $this->assertTrue($reader->can('view', $order));
        $this->assertFalse($reader->can('confirm', $order));
        $this->assertFalse($admin->can('confirm', $order->refresh()));
        $this->assertTrue($admin->can('update', $order->refresh()));
        $this->assertTrue($reader->can('view', $sale));
        $this->assertFalse($admin->can('update', $sale));
        $this->assertSame(
            CarbonImmutable::parse('2027-01-27')->toDateString(),
            $sale->first_due_date?->toDateString(),
        );
    }

    public function test_sales_order_rejects_payment_method_restricted_to_payments(): void
    {
        $company = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente Venda']);
        $payrollOnly = $company->paymentMethods()->create([
            'name' => 'Folha de Pagamento',
            'type' => 'Débito Automático',
            'purpose' => 'payable',
        ]);

        $this->assertValidationError(
            fn () => app(SaleService::class)->createOrder($company, [
                'customer_id' => $customer->id,
                'issue_date' => '2026-12-27',
                'payment_method_id' => $payrollOnly->id,
            ]),
            'payment_method_id',
        );

        $creditCard = $company->paymentMethods()->where('name', 'Cartão de Crédito')->firstOrFail();
        $visa = CardBrand::query()->where('name', 'Visa')->firstOrFail();

        $order = app(SaleService::class)->createOrder($company, [
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-27',
            'payment_method_id' => $creditCard->id,
            'card_brand_id' => $visa->id,
        ]);

        $this->assertSame($creditCard->id, $order->payment_method_id);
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
