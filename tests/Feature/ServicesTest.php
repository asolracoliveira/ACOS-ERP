<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Modules\Estoque\Filament\Resources\ServiceResource\Pages\EditService;
use App\Modules\Estoque\Filament\Resources\ServiceResource\Pages\ListServices;
use App\Modules\Estoque\Models\Product;
use App\Modules\Estoque\Models\Service;
use App\Modules\Financeiro\Models\PaymentMethod;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages\EditServiceOrder;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers\ItemsRelationManager as ServiceOrderItemsRelationManager;
use App\Modules\OrdemServico\Models\ServiceOrderItem;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use App\Modules\Vendas\Enums\SaleItemType;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\Pages\EditSalesOrder;
use App\Modules\Vendas\Filament\Resources\SalesOrderResource\RelationManagers\ItemsRelationManager;
use App\Modules\Vendas\Models\SaleItem;
use App\Modules\Vendas\Services\SaleService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_form_creates_service_with_numeric_code_and_standard_list(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        Livewire::test(CreateService::class)
            ->fillForm([
                'name' => 'Formatação de Notebook',
                'description' => 'Instalação de sistema e drivers.',
                'cost_cents' => '20,00',
                'price_cents' => '80,00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $service = Service::query()->where('name', 'Formatação de Notebook')->firstOrFail();

        $this->assertSame('0001', $service->code);
        $this->assertSame(2000, (int) $service->getRawOriginal('cost_cents'));
        $this->assertSame(8000, (int) $service->getRawOriginal('price_cents'));
        $this->assertSame(75.0, $service->marginPercent());
        $this->assertSame(300.0, $service->markupPercent());
        $this->assertSame(0, Product::query()->count());

        $manual = $company->services()->create([
            'name' => 'Manutenção Preventiva',
            'code' => 'SRV-42',
            'cost_cents' => 20,
            'price_cents' => 50,
            'is_active' => false,
        ]);

        $this->assertSame('0042', $manual->fresh()->code);
        $this->assertSame(2000, (int) $manual->getRawOriginal('cost_cents'));
        $this->assertSame(5000, (int) $manual->getRawOriginal('price_cents'));
        $this->assertSame(60.0, $manual->fresh()->marginPercent());

        Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
            ->assertFormSet([
                'cost_cents' => '20,00',
                'price_cents' => '80,00',
            ])
            ->fillForm(['price_cents' => '100,00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $service->refresh();
        $this->assertSame(2000, (int) $service->getRawOriginal('cost_cents'));
        $this->assertSame(10000, (int) $service->getRawOriginal('price_cents'));
        $this->assertSame(80.0, $service->marginPercent());

        $this->get("/admin/{$company->id}/services")
            ->assertOk()
            ->assertSeeText('Serviços')
            ->assertSeeText('Estoque')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('Buscar por Código, Nome ou Descrição', false)
            ->assertSeeText('Novo serviço')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Restaurar padrão')
            ->assertSee('data-summary="total"', false)
            ->assertSeeText('Formatação de Notebook')
            ->assertSeeText('80,0%')
            ->assertSeeText('Manutenção Preventiva');

        $component = Livewire::test(ListServices::class)
            ->assertSeeText('Formatação de Notebook')
            ->assertSeeText('Manutenção Preventiva');

        $assertSummary = function (int $total, int $active, int $inactive) use ($component): void {
            $html = $component->html();
            $this->assertMatchesRegularExpression('/data-summary="total">\s*'.$total.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*'.$active.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*'.$inactive.'\s*</', $html);
        };

        $assertSummary(2, 1, 1);

        $component->set('statusFilter', 'inactive')
            ->assertSeeText('Manutenção Preventiva')
            ->assertDontSeeText('Formatação de Notebook');

        $component->call('resetCadastroFilters')
            ->set('tableSearch', 'Formatação')
            ->assertSeeText('Formatação de Notebook')
            ->assertDontSeeText('Manutenção Preventiva');
    }

    public function test_service_catalog_is_separate_and_items_use_service(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->setUpTenant($company, $admin);

        $service = $company->services()->create([
            'name' => 'Troca de Tela',
            'description' => 'Substituição do display.',
            'cost_cents' => 30,
            'price_cents' => 50,
            'is_active' => true,
        ]);

        $this->assertSame('0001', $service->fresh()->code);
        $this->assertSame(0, Product::query()->count());

        $customer = $company->customers()->create(['name' => 'Cliente Serviço', 'is_active' => true]);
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
                'type' => SaleItemType::Service->value,
                'service_id' => $service->id,
            ])
            ->assertTableActionDataSet([
                'description' => 'Troca de Tela',
                'unit_price_cents' => '50.00',
                'unit_cost_cents' => '30.00',
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $order->refresh();
        $item = $order->items()->firstOrFail();

        $this->assertSame(SaleItemType::Service, $item->type);
        $this->assertSame($service->id, $item->service_id);
        $this->assertNull($item->product_id);
        $this->assertSame('Troca de Tela', $item->description);
        $this->assertSame(5000, $item->unit_price_cents);
        $this->assertSame(3000, $item->unit_cost_cents);
        $this->assertSame(5000, $item->subtotal_cents);
        $this->assertSame(5000, $order->services_total_cents);
        $this->assertSame(5000, $order->total_cents);

        $sale = app(SaleService::class)->confirmOrder($order->refresh(), $admin);
        $saleItem = SaleItem::query()->where('sale_id', $sale->id)->firstOrFail();
        $this->assertSame($service->id, $saleItem->service_id);
        $this->assertSame(SaleItemType::Service, $saleItem->type);
        $this->assertSame(5000, $saleItem->subtotal_cents);

        $serviceOrder = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ]);

        Livewire::test(ServiceOrderItemsRelationManager::class, [
            'ownerRecord' => $serviceOrder,
            'pageClass' => EditServiceOrder::class,
        ])
            ->mountTableAction('create')
            ->setTableActionData([
                'type' => ServiceOrderItemType::Service->value,
                'service_id' => $service->id,
            ])
            ->assertTableActionDataSet([
                'description' => 'Troca de Tela',
                'unit_price_cents' => '50.00',
                'unit_cost_cents' => '30.00',
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $serviceOrder->refresh();
        $orderItem = ServiceOrderItem::query()->where('service_order_id', $serviceOrder->id)->firstOrFail();

        $this->assertSame(ServiceOrderItemType::Service, $orderItem->type);
        $this->assertSame($service->id, $orderItem->service_id);
        $this->assertNull($orderItem->product_id);
        $this->assertSame('Troca de Tela', $orderItem->description);
        $this->assertSame(5000, $orderItem->unit_price_cents);
        $this->assertSame(3000, $orderItem->unit_cost_cents);
        $this->assertSame(5000, $serviceOrder->services_total_cents);
        $this->assertSame(5000, $serviceOrder->total_cents);
    }

    private function setUpTenant(Company $company, User $user): void
    {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
    }
}
