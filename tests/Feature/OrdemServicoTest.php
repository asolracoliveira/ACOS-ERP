<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\AccountType;
use App\Modules\Financeiro\Enums\FinancialEntryDirection;
use App\Modules\Financeiro\Enums\FinancialEntryStatus;
use App\Modules\Financeiro\Models\ChartOfAccount;
use App\Modules\Financeiro\Models\FinancialEntry;
use App\Modules\OrdemServico\Enums\Priority;
use App\Modules\OrdemServico\Enums\ServiceOrderFinancialStatus;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Enums\TicketOrigin;
use App\Modules\OrdemServico\Enums\TicketStatus;
use App\Modules\OrdemServico\Models\ServiceOrder;
use App\Modules\OrdemServico\Policies\ServiceOrderPolicy;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrdemServicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tickets_have_sequential_numbers_per_company_and_can_be_converted_to_service_orders(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $admin = User::factory()->withCompany($companyA, CompanyRole::Admin)->create();
        $this->actingAs($admin);

        $customerA = $companyA->customers()->create(['name' => 'Cliente A']);
        $customerB = $companyB->customers()->create(['name' => 'Cliente B']);
        $service = app(ServiceOrderService::class);

        $ticket1 = $service->createTicket($companyA, [
            'customer_id' => $customerA->id,
            'title' => 'Notebook não liga',
            'description' => 'Sem sinal de energia.',
            'priority' => Priority::High->value,
            'origin' => TicketOrigin::WhatsApp->value,
            'opened_at' => '2027-01-10',
            'due_date' => '2027-01-15',
        ], $admin);

        $ticket2 = $service->createTicket($companyA, [
            'customer_id' => $customerA->id,
            'title' => 'Impressora travando',
        ], $admin);

        $ticketB = $service->createTicket($companyB, [
            'customer_id' => $customerB->id,
            'title' => 'Chamado de outra empresa',
        ]);

        $this->assertSame(1, $ticket1->number);
        $this->assertSame(2, $ticket2->number);
        $this->assertSame(1, $ticketB->number);
        $this->assertSame(TicketStatus::Open, $ticket1->status);
        $this->assertSame(Priority::High, $ticket1->priority);
        $this->assertSame(TicketOrigin::WhatsApp, $ticket1->origin);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $ticket1->id,
        ]);

        $order1 = $service->convertTicket($ticket1, $admin);
        $order2 = $service->convertTicket($ticket2, $admin);

        $this->assertSame(1, $order1->number);
        $this->assertSame(2, $order2->number);
        $this->assertSame(ServiceOrderStatus::Open, $order1->status);
        $this->assertSame($ticket1->id, $order1->ticket_id);
        $this->assertSame($customerA->id, $order1->customer_id);
        $this->assertStringContainsString('Notebook não liga', (string) $order1->reported_issue);
        $this->assertStringContainsString('Sem sinal de energia.', (string) $order1->reported_issue);
        $this->assertSame(Priority::High, $order1->priority);
        $this->assertSame(TicketStatus::ConvertedToServiceOrder, $ticket1->fresh()->status);

        $this->assertValidationError(fn () => $service->convertTicket($ticket1, $admin), 'status');
        $this->assertSame(2, ServiceOrder::query()->where('company_id', $companyA->id)->count());
    }

    public function test_service_order_status_transitions_and_dates(): void
    {
        $company = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $service = app(ServiceOrderService::class);

        $order = $service->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'equipment' => 'Desktop',
            'reported_issue' => 'Sem imagem',
        ]);

        $this->assertSame(ServiceOrderStatus::Draft, $order->status);

        $this->assertValidationError(
            fn () => $service->updateStatus($order, ServiceOrderStatus::InProgress),
            'status',
        );

        $order = $service->updateStatus($order, ServiceOrderStatus::Open);
        $this->assertSame(ServiceOrderStatus::Open, $order->status);

        $order = $service->updateStatus($order, ServiceOrderStatus::InProgress);
        $this->assertSame(ServiceOrderStatus::InProgress, $order->status);
        $this->assertNotNull($order->started_at);
        $this->assertSame(today()->toDateString(), $order->started_at->toDateString());

        $order = $service->updateStatus($order, ServiceOrderStatus::Completed);
        $this->assertSame(ServiceOrderStatus::Completed, $order->status);
        $this->assertNotNull($order->completed_at);

        $order = $service->updateStatus($order, ServiceOrderStatus::Delivered);
        $this->assertSame(ServiceOrderStatus::Delivered, $order->status);

        $this->assertValidationError(
            fn () => $service->updateStatus($order, ServiceOrderStatus::Open),
            'status',
        );
    }

    public function test_service_order_items_recalculate_totals_and_are_locked_after_completion(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $product = $company->products()->create(['sku' => '0001', 'name' => 'Peça', 'price_cents' => 10]);
        $foreignProduct = $otherCompany->products()->create(['sku' => '0001', 'name' => 'Outra', 'price_cents' => 10]);
        $service = app(ServiceOrderService::class);

        $order = $service->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'discount_cents' => 500,
        ]);
        $order = $service->updateStatus($order, ServiceOrderStatus::Open);

        $productItem = $service->addItem($order, [
            'type' => ServiceOrderItemType::Product->value,
            'product_id' => $product->id,
            'description' => '',
            'quantity' => 2,
            'unit_price_cents' => 1000,
        ]);
        $this->assertSame('Peça', $productItem->description);
        $this->assertSame(2000, $productItem->subtotal_cents);

        $serviceItem = $service->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Mão de obra',
            'quantity' => 1.5,
            'unit_price_cents' => 3333,
        ]);
        $this->assertSame(5000, $serviceItem->subtotal_cents);

        $order->refresh();
        $this->assertSame(2000, $order->products_total_cents);
        $this->assertSame(5000, $order->services_total_cents);
        $this->assertSame(6500, $order->total_cents);

        $serviceItem = $service->updateItem($serviceItem, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Mão de obra revisada',
            'quantity' => 2,
            'unit_price_cents' => 3000,
        ]);
        $this->assertSame(6000, $serviceItem->subtotal_cents);
        $this->assertSame(7500, $order->fresh()->total_cents);

        $service->removeItem($serviceItem);
        $order->refresh();
        $this->assertSame(0, $order->services_total_cents);
        $this->assertSame(1500, $order->total_cents);

        $this->assertValidationError(fn () => $service->addItem($order, [
            'type' => ServiceOrderItemType::Product->value,
            'product_id' => $foreignProduct->id,
            'quantity' => 1,
            'unit_price_cents' => 1000,
        ]), 'product_id');

        $order = $service->updateStatus($order, ServiceOrderStatus::InProgress);
        $order = $service->updateStatus($order, ServiceOrderStatus::Completed);

        $this->assertValidationError(fn () => $service->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Novo serviço',
            'quantity' => 1,
            'unit_price_cents' => 100,
        ]), 'status');
    }

    public function test_completed_service_order_can_generate_a_receivable_entry_once(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $technician = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->actingAs($admin);

        $customer = $company->customers()->create(['name' => 'Cliente']);
        $chart = $this->incomeAccount($company);
        $service = app(ServiceOrderService::class);

        $order = $service->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ]);
        $service->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Reparo',
            'quantity' => 1,
            'unit_price_cents' => 10000,
        ]);
        $service->updateStatus($order, ServiceOrderStatus::Open);
        $service->updateStatus($order, ServiceOrderStatus::InProgress);
        $order = $service->updateStatus($order, ServiceOrderStatus::Completed);

        $policy = new ServiceOrderPolicy;
        $this->assertTrue($policy->bill($financeiro, $order));
        $this->assertFalse($policy->bill($technician, $order));
        $this->assertFalse($policy->bill($leitura, $order));

        $entry = $service->bill($order, [
            'chart_of_account_id' => $chart->id,
            'due_date' => '2027-02-10',
            'document_number' => 'OS-1',
        ], $financeiro);

        $this->assertInstanceOf(FinancialEntry::class, $entry);
        $this->assertSame($order->id, $entry->service_order_id);
        $this->assertSame(FinancialEntryDirection::Receivable, $entry->type);
        $this->assertSame(FinancialEntryStatus::Open, $entry->status);
        $this->assertSame($customer->id, $entry->customer_id);
        $this->assertSame(10000, $entry->original_amount_cents);
        $this->assertSame(ServiceOrderFinancialStatus::Billed, $order->fresh()->financial_status);

        $this->assertValidationError(fn () => $service->bill($order->fresh(), [
            'chart_of_account_id' => $chart->id,
            'due_date' => '2027-02-10',
        ], $financeiro), 'financial');

        $another = $service->createServiceOrder($company, ['customer_id' => $customer->id]);
        $this->assertValidationError(fn () => $service->bill($another, [
            'chart_of_account_id' => $chart->id,
            'due_date' => '2027-02-10',
        ], $financeiro), 'status');
    }

    public function test_filament_os_and_ticket_pages_and_roles(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $customer = $company->customers()->create(['name' => 'Cliente']);
        $service = app(ServiceOrderService::class);
        $this->actingAs($admin);
        $ticket = $service->createTicket($company, [
            'customer_id' => $customer->id,
            'title' => 'Chamado de teste',
        ], $admin);
        $order = $service->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ], $admin);
        $service->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Serviço',
            'quantity' => 1,
            'unit_price_cents' => 1000,
        ], $admin);

        foreach ([
            '/tickets',
            '/tickets/create',
            "/tickets/{$ticket->id}/edit",
            '/service-orders',
            '/service-orders/create',
            "/service-orders/{$order->id}/edit",
        ] as $path) {
            $this->actingAs($admin)->get("/admin/{$company->id}{$path}")->assertOk();
        }

        $this->actingAs($tecnico)->get("/admin/{$company->id}/service-orders/create")->assertOk();
        $this->actingAs($financeiro)->get("/admin/{$company->id}/service-orders")->assertOk();
        $this->actingAs($financeiro)->get("/admin/{$company->id}/service-orders/create")->assertForbidden();
        $this->actingAs($leitura)->get("/admin/{$company->id}/service-orders")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/service-orders/create")->assertForbidden();
        $this->actingAs($leitura)->get("/admin/{$company->id}/tickets/create")->assertForbidden();
    }

    private function incomeAccount(Company $company): ChartOfAccount
    {
        return $company->chartOfAccounts()->create([
            'code' => '3.1.1',
            'name' => 'Receita de serviços',
            'type' => AccountType::Income->value,
            'allows_posting' => true,
            'is_active' => true,
        ]);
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
