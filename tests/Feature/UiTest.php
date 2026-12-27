<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Enums\ServiceOrderStatus;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_redesigned_overview_with_quick_actions_and_operations(): void
    {
        $company = Company::factory()->create(['trade_name' => 'ACOtech']);
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create([
            'name' => 'Ana Souza',
        ]);
        $customer = $company->customers()->create(['name' => 'Cliente Teste']);

        app(ServiceOrderService::class)->createTicket($company, [
            'customer_id' => $customer->id,
            'title' => 'Chamado no dashboard',
        ], $admin);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}");

        $response
            ->assertOk()
            ->assertSeeText('Visão geral')
            ->assertSeeText('Ações rápidas')
            ->assertSeeText('Abrir chamado')
            ->assertSeeText('Nova ordem de serviço')
            ->assertSeeText('Novo cliente')
            ->assertSeeText('Nova conta a pagar')
            ->assertSeeText('Nova conta a receber')
            ->assertSeeText('Relatórios financeiros')
            ->assertSeeText('Catálogo de produtos')
            ->assertSeeText('Operação')
            ->assertSeeText('Chamados ativos')
            ->assertSeeText('Aguardando atendimento: 1')
            ->assertSeeText('OS em andamento')
            ->assertSeeText('Pendências externas')
            ->assertSeeText('OS a faturar')
            ->assertSeeText('Resumo financeiro')
            ->assertDontSeeText('ACOtech')
            ->assertDontSee('fi-tenant-menu-trigger', false)
            ->assertDontSee('fi-account-widget', false)
            ->assertDontSee('fi-filament-info-widget', false)
            ->assertSee('fonts/instrument-sans/instrument-sans.css', false)
            ->assertDontSee('fonts.bunny.net', false)
            ->assertSee('favicon.svg', false);
    }

    public function test_dashboard_quick_actions_respect_the_user_role(): void
    {
        $company = Company::factory()->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $this->actingAs($tecnico)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertSeeText('Abrir chamado')
            ->assertSeeText('Nova ordem de serviço')
            ->assertSeeText('Catálogo de produtos')
            ->assertDontSeeText('Consultar chamados')
            ->assertDontSeeText('Novo cliente')
            ->assertDontSeeText('Nova conta a pagar')
            ->assertDontSeeText('Nova conta a receber')
            ->assertDontSeeText('Relatórios financeiros');

        $this->actingAs($financeiro)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertSeeText('Consultar chamados')
            ->assertSeeText('Consultar ordens de serviço')
            ->assertSeeText('Nova conta a pagar')
            ->assertSeeText('Nova conta a receber')
            ->assertSeeText('Relatórios financeiros')
            ->assertDontSeeText('Abrir chamado')
            ->assertDontSeeText('Nova ordem de serviço')
            ->assertDontSeeText('Novo cliente');

        $this->actingAs($leitura)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertSeeText('Consultar chamados')
            ->assertSeeText('Consultar ordens de serviço')
            ->assertSeeText('Relatórios financeiros')
            ->assertSeeText('Catálogo de produtos')
            ->assertDontSeeText('Abrir chamado')
            ->assertDontSeeText('Nova conta a pagar')
            ->assertDontSeeText('Nova conta a receber');
    }

    public function test_operations_and_financial_cards_update_with_records(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);

        $service = app(ServiceOrderService::class);
        $order = $service->createServiceOrder($company, ['customer_id' => $customer->id], $admin);
        $service->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Reparo',
            'quantity' => 1,
            'unit_price_cents' => 5000,
        ], $admin);
        $service->updateStatus($order, ServiceOrderStatus::Open, $admin);
        $service->updateStatus($order, ServiceOrderStatus::InProgress, $admin);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertSeeText('Abertas sem início: 0')
            ->assertSeeText('Concluídas sem cobrança');
    }

    public function test_resource_pages_use_sentence_case_labels_and_contextual_empty_states(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/service-orders")
            ->assertOk()
            ->assertSeeText('Ordens de serviço')
            ->assertSeeText('Criar Ordem de serviço')
            ->assertSeeText('Nenhuma ordem de serviço registrada')
            ->assertDontSeeText('Ordens De Serviço')
            ->assertDontSeeText('Criar Ordem De Serviço');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/customers")
            ->assertOk()
            ->assertSeeText('Clientes')
            ->assertSeeText('Nenhum cliente cadastrado');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/accounts-payable")
            ->assertOk()
            ->assertSeeText('Contas a pagar')
            ->assertSeeText('Nenhuma conta a pagar cadastrada')
            ->assertDontSeeText('Contas a pagar e receber');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/accounts-receivable")
            ->assertOk()
            ->assertSeeText('Contas a receber')
            ->assertSeeText('Nenhuma conta a receber cadastrada')
            ->assertDontSeeText('Contas a pagar e receber');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/tickets")
            ->assertOk()
            ->assertSeeText('Chamados')
            ->assertSeeText('Nenhum chamado registrado');
    }

    public function test_tenant_switcher_only_appears_when_user_has_more_than_one_company(): void
    {
        $company = Company::factory()->create([
            'trade_name' => 'Empresa Demo',
            'corporate_name' => 'Empresa Demo Ltda',
        ]);
        $user = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $this->actingAs($user)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertDontSeeText('Empresa Demo')
            ->assertDontSee('fi-tenant-menu-trigger', false);

        $secondCompany = Company::factory()->create([
            'trade_name' => 'Segunda Empresa',
            'corporate_name' => 'Segunda Empresa Ltda',
        ]);
        $user->companies()->attach($secondCompany, ['role' => CompanyRole::Admin->value]);

        $this->actingAs($user)
            ->get("/admin/{$company->id}")
            ->assertOk()
            ->assertSee('fi-tenant-menu-trigger', false)
            ->assertSeeText('Empresa Demo');
    }

    public function test_self_hosted_ui_assets_are_present(): void
    {
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('fonts/instrument-sans/instrument-sans.css'));

        foreach ([
            'instrument-sans-latin-normal.woff2',
            'instrument-sans-latin-ext-normal.woff2',
            'instrument-sans-latin-italic.woff2',
            'instrument-sans-latin-ext-italic.woff2',
        ] as $font) {
            $this->assertFileExists(public_path('fonts/instrument-sans/'.$font));
        }
    }
}
