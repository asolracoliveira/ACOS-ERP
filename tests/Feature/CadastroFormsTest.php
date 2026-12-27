<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\Gender;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\SupplyType;
use App\Modules\Core\Enums\TaxpayerStatus;
use App\Modules\Core\Filament\Resources\CarrierResource;
use App\Modules\Core\Filament\Resources\CustomerResource;
use App\Modules\Core\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Modules\Core\Filament\Resources\EmployeeResource;
use App\Modules\Core\Filament\Resources\SellerResource;
use App\Modules\Core\Filament\Resources\SupplierResource;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Services\LocationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CadastroFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastros_generate_sequential_codes_per_company_and_prefix(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $customer1 = $companyA->customers()->create(['name' => 'Cliente 1']);
        $customer2 = $companyA->customers()->create(['name' => 'Cliente 2']);
        $manual = $companyA->customers()->create(['name' => 'Cliente manual', 'code' => 'ESPECIAL-9']);
        $customerB = $companyB->customers()->create(['name' => 'Cliente B']);

        $this->assertSame('0001', $customer1->fresh()->code);
        $this->assertSame('0002', $customer2->fresh()->code);
        $this->assertSame('0009', $manual->fresh()->code);
        $this->assertSame('0001', $customerB->fresh()->code);

        $this->assertSame('0001', $companyA->suppliers()->create(['name' => 'Fornecedor'])->fresh()->code);
        $this->assertSame('0001', $companyA->sellers()->create(['name' => 'Vendedor'])->fresh()->code);
        $this->assertSame('0001', $companyA->carriers()->create(['name' => 'Transportadora'])->fresh()->code);
        $this->assertSame('0001', $companyA->employees()->create(['name' => 'Funcionário'])->fresh()->code);
    }

    public function test_all_cadastros_and_products_codes_are_numeric_only(): void
    {
        $company = Company::factory()->create();

        $supplierFirst = $company->suppliers()->create(['name' => 'Fornecedor A']);
        $supplierManual = $company->suppliers()->create(['name' => 'Fornecedor B', 'code' => 'FOR-ABC-7']);
        $supplierNext = $company->suppliers()->create(['name' => 'Fornecedor C']);

        $this->assertSame('0001', $supplierFirst->fresh()->code);
        $this->assertSame('0007', $supplierManual->fresh()->code);
        $this->assertSame('0008', $supplierNext->fresh()->code);

        $seller = $company->sellers()->create(['name' => 'Vendedor', 'code' => 'VEN-42']);
        $carrier = $company->carriers()->create(['name' => 'Transportadora']);
        $employee = $company->employees()->create(['name' => 'Funcionário', 'code' => 'FUN-9']);

        $this->assertSame('0042', $seller->fresh()->code);
        $this->assertSame('0001', $carrier->fresh()->code);
        $this->assertSame('0009', $employee->fresh()->code);

        $productFirst = $company->products()->create(['name' => 'Produto A']);
        $productManual = $company->products()->create(['name' => 'Produto B', 'sku' => 'ELET-42']);
        $productNext = $company->products()->create(['name' => 'Produto C']);

        $this->assertSame('0001', $productFirst->fresh()->sku);
        $this->assertSame('0042', $productManual->fresh()->sku);
        $this->assertSame('0043', $productNext->fresh()->sku);
    }

    public function test_customer_code_is_numeric_only_and_uses_zero_padded_pattern(): void
    {
        $company = Company::factory()->create();

        $first = $company->customers()->create(['name' => 'Cliente A']);
        $manualSmall = $company->customers()->create(['name' => 'Cliente B', 'code' => '123']);
        $manualAlpha = $company->customers()->create(['name' => 'Cliente C', 'code' => 'ESPECIAL-9']);
        $next = $company->customers()->create(['name' => 'Cliente D']);

        $this->assertSame('0001', $first->fresh()->code);
        $this->assertSame('0123', $manualSmall->fresh()->code);
        $this->assertSame('0009', $manualAlpha->fresh()->code);
        $this->assertSame('0124', $next->fresh()->code);
    }

    public function test_new_party_and_employee_fields_are_persisted_with_casts(): void
    {
        $company = Company::factory()->create();

        $customer = $company->customers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Cliente PJ Ltda',
            'trade_name' => 'Cliente PJ',
            'document' => '12.345.678/0001-99',
            'rg' => '1234567',
            'birth_date' => '1990-05-10',
            'gender' => Gender::Female->value,
            'opened_at' => '2020-01-15',
            'state_registration' => '123456789',
            'municipal_registration' => '987654',
            'taxpayer' => TaxpayerStatus::Yes->value,
            'phone' => '1133334444',
            'mobile' => '11999990000',
            'whatsapp' => '11999990000',
            'address_postal_code' => '01001000',
            'address_street' => 'Praça da Sé',
            'address_number' => '100',
            'address_complement' => 'Centro',
            'address_district' => 'Sé',
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'is_active' => true,
        ]);

        $freshCustomer = $customer->fresh();

        $this->assertSame(PersonType::LegalEntity, $freshCustomer->person_type);
        $this->assertSame(TaxpayerStatus::Yes, $freshCustomer->taxpayer);
        $this->assertSame(Gender::Female, $freshCustomer->gender);
        $this->assertSame('1990-05-10', $freshCustomer->birth_date->toDateString());
        $this->assertSame('2020-01-15', $freshCustomer->opened_at->toDateString());
        $this->assertSame('12345678000199', $freshCustomer->document);
        $this->assertSame('11999990000', $freshCustomer->mobile);
        $this->assertSame('SP', $freshCustomer->address_state);

        $supplier = $company->suppliers()->create([
            'name' => 'Fornecedor',
            'supply_type' => SupplyType::Service->value,
            'taxpayer' => TaxpayerStatus::Exempt->value,
        ]);

        $this->assertSame(SupplyType::Service, $supplier->fresh()->supply_type);
        $this->assertSame(TaxpayerStatus::Exempt, $supplier->fresh()->taxpayer);

        $seller = $company->sellers()->create([
            'name' => 'Vendedor',
            'commission_percent' => 12.5,
            'coupon' => 'VENDEDOR10',
        ]);

        $this->assertSame('12.50', $seller->fresh()->commission_percent);
        $this->assertSame('VENDEDOR10', $seller->fresh()->coupon);

        $carrier = $company->carriers()->create([
            'name' => 'Transportadora',
            'gender' => Gender::Other->value,
        ]);

        $this->assertSame(Gender::Other, $carrier->fresh()->gender);

        $employee = $company->employees()->create([
            'name' => 'Funcionária',
            'rg' => '7654321',
            'birth_date' => '1988-03-20',
            'gender' => Gender::Female->value,
            'position' => 'Técnica',
            'hired_at' => '2024-02-01',
            'salary_cents' => 350000,
            'mobile' => '11988887777',
            'whatsapp' => '11988887777',
        ]);

        $freshEmployee = $employee->fresh();

        $this->assertSame('7654321', $freshEmployee->rg);
        $this->assertSame('1988-03-20', $freshEmployee->birth_date->toDateString());
        $this->assertSame(Gender::Female, $freshEmployee->gender);
        $this->assertSame(350000, $freshEmployee->salary_cents);
        $this->assertSame('11988887777', $freshEmployee->mobile);
    }

    public function test_location_service_looks_up_cep_and_searches_cities_with_cache(): void
    {
        Cache::flush();

        Http::fake([
            'https://viacep.com.br/ws/01001000/json/' => Http::response([
                'logradouro' => 'Praça da Sé',
                'bairro' => 'Sé',
                'localidade' => 'São Paulo',
                'uf' => 'SP',
            ]),
            'https://servicodados.ibge.gov.br/api/v1/localidades/estados/SP/municipios' => Http::response([
                ['nome' => 'São Paulo'],
                ['nome' => 'Campinas'],
                ['nome' => 'Santos'],
            ]),
        ]);

        $service = app(LocationService::class);
        $address = $service->lookupCep('01001-000');

        $this->assertSame('Praça da Sé', $address['street']);
        $this->assertSame('Sé', $address['district']);
        $this->assertSame('São Paulo', $address['city']);
        $this->assertSame('SP', $address['state']);
        $this->assertNull($service->lookupCep('123'));

        $this->assertSame(['Campinas' => 'Campinas'], $service->searchCities('SP', 'camp'));
        $this->assertSame(['São Paulo' => 'São Paulo'], $service->searchCities('SP', 'sao'));
        $this->assertCount(3, $service->searchCities('SP'));
        $this->assertSame([], $service->searchCities('XX'));
        $this->assertArrayHasKey('SP', LocationService::states());
        $this->assertSame('SP - São Paulo', LocationService::states()['SP']);

        Http::assertSentCount(2);
    }

    public function test_acosped_style_cadastro_forms_render_for_all_resources(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $customer = $company->customers()->create(['name' => 'Cliente', 'person_type' => PersonType::LegalEntity->value, 'taxpayer' => TaxpayerStatus::Yes->value]);
        $supplier = $company->suppliers()->create(['name' => 'Fornecedor']);
        $seller = $company->sellers()->create(['name' => 'Vendedor']);
        $carrier = $company->carriers()->create(['name' => 'Transportadora']);
        $employee = $company->employees()->create(['name' => 'Funcionário']);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/customers/create")
            ->assertOk()
            ->assertSeeText('Identificação do cliente')
            ->assertSeeText('Código')
            ->assertSeeText('Tipo de cliente')
            ->assertSeeText('CPF/CNPJ')
            ->assertSeeText('Nome')
            ->assertSeeText('Data de nascimento')
            ->assertSeeText('Gênero')
            ->assertSeeText('Telefone fixo')
            ->assertSeeText('Celular/WhatsApp')
            ->assertSeeText('CEP')
            ->assertSeeText('UF')
            ->assertSeeText('Município')
            ->assertSeeText('Observações')
            ->assertSeeText('Cliente novo')
            ->assertSeeText('Novo Cliente')
            ->assertDontSeeText('Novo cliente')
            ->assertDontSeeText('Preencha os dados e cadastre. Você pode editar depois.')
            ->assertDontSeeText('Somente números (ex.: 0001). Vazio = automático.')
            ->assertDontSeeText('Digite o CEP para preencher o endereço automaticamente.')
            ->assertDontSeeText('Selecione a UF e digite para buscar o município.')
            ->assertDontSeeText('Criar Cliente')
            ->assertSeeText('Salvar e inserir novo')
            ->assertDontSeeText('Salvar e criar outro');

        $createHtml = $this->actingAs($admin)
            ->get("/admin/{$company->id}/customers/create")
            ->getContent();

        $this->assertSame(1, preg_match_all('/>\s*Salvar\s*</', $createHtml));

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/suppliers/create")
            ->assertOk()
            ->assertSeeText('Fornecedor novo')
            ->assertSeeText('Novo Fornecedor')
            ->assertSeeText('Identificação do fornecedor')
            ->assertSeeText('Tipo de fornecimento')
            ->assertDontSeeText('Vazio = automático.');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/sellers/create")
            ->assertOk()
            ->assertSeeText('Vendedor novo')
            ->assertSeeText('Novo Vendedor')
            ->assertSeeText('Identificação do vendedor')
            ->assertSeeText('Comissão')
            ->assertSeeText('Cupom')
            ->assertDontSeeText('Vazio = automático.');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/carriers/create")
            ->assertOk()
            ->assertSeeText('Transportadora nova')
            ->assertSeeText('Nova Transportadora')
            ->assertSeeText('Identificação da transportadora')
            ->assertDontSeeText('Vazio = automático.');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/employees/create")
            ->assertOk()
            ->assertSeeText('Funcionário novo')
            ->assertSeeText('Novo Funcionário')
            ->assertSeeText('Identificação do funcionário')
            ->assertSeeText('Admissão')
            ->assertSeeText('Salário')
            ->assertSeeText('Demissão')
            ->assertDontSeeText('Vazio = automático.');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/customers/{$customer->id}/edit")
            ->assertOk()
            ->assertSeeText('Identificação do cliente')
            ->assertSeeText('Razão social')
            ->assertSeeText('Nome fantasia')
            ->assertSeeText('Contribuinte')
            ->assertSeeText('Data de abertura')
            ->assertSeeText('Inscrição estadual')
            ->assertSeeText('Inscrição municipal');

        foreach ([
            ["/admin/{$company->id}/customers/{$customer->id}/edit", 'Identificação do cliente'],
            ["/admin/{$company->id}/suppliers/{$supplier->id}/edit", 'Identificação do fornecedor'],
            ["/admin/{$company->id}/sellers/{$seller->id}/edit", 'Identificação do vendedor'],
            ["/admin/{$company->id}/carriers/{$carrier->id}/edit", 'Identificação da transportadora'],
            ["/admin/{$company->id}/employees/{$employee->id}/edit", 'Identificação do funcionário'],
        ] as [$url, $heading]) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSeeText($heading)
                ->assertSeeText('Código');
        }
    }

    public function test_customer_list_uses_acosped_columns_labels_formats_and_novo_button(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $company->customers()->create([
            'person_type' => PersonType::Individual->value,
            'name' => 'João Pedro Almeida',
            'document' => '12345678901',
            'mobile' => '11999990001',
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
        ]);

        $company->customers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Beta Pizzas Ltda',
            'trade_name' => 'Beta Pizzas',
            'document' => '98765432000110',
            'mobile' => '41988887777',
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
        ]);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/customers");

        $response
            ->assertOk()
            ->assertSeeText('Novo cliente')
            ->assertDontSeeText('Criar Cliente')
            ->assertSeeText('Código')
            ->assertSeeText('Tipo')
            ->assertSeeText('Cliente')
            ->assertSeeText('CPF/CNPJ')
            ->assertSeeText('Telefone')
            ->assertSeeText('Município-UF')
            ->assertSeeText('PF')
            ->assertSeeText('PJ')
            ->assertSeeText('João Pedro Almeida')
            ->assertSeeText('Beta Pizzas')
            ->assertSeeText('123.456.789-01')
            ->assertSeeText('98.765.432/0001-10')
            ->assertSeeText('(11) 99999-0001')
            ->assertSeeText('(41) 98888-7777')
            ->assertSeeText('São Paulo-SP')
            ->assertSeeText('Curitiba-PR')
            ->assertSee('fi-ac-icon-btn-action', false);

        $employee = $company->employees()->create([
            'name' => 'Funcionária Lista',
            'document' => '11122233344',
            'position' => 'Atendente',
            'hired_at' => '2025-03-10',
        ]);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/employees")
            ->assertOk()
            ->assertSeeText('Novo funcionário')
            ->assertSeeText('Funcionária Lista')
            ->assertSeeText('111.222.333-44')
            ->assertSeeText('Atendente')
            ->assertSeeText('10/03/2025')
            ->assertDontSeeText('Criar Funcionário');
    }

    public function test_customer_list_shows_summary_cards_search_and_bulk_status_actions(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $active = $company->customers()->create([
            'name' => 'Alfa Ativo',
            'person_type' => PersonType::Individual->value,
            'is_active' => true,
        ]);
        $inactive = $company->customers()->create([
            'name' => 'Beta Inativo',
            'person_type' => PersonType::Individual->value,
            'is_active' => false,
        ]);
        $another = $company->customers()->create([
            'name' => 'Gama Ativo',
            'person_type' => PersonType::LegalEntity->value,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/customers");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Total')
            ->assertSeeText('Ativos')
            ->assertSeeText('Inativos')
            ->assertDontSeeText('Lista de Clientes')
            ->assertDontSeeText('Clique em “Editar” para abrir os dados completos.')
            ->assertSee('acos-list-breadcrumbs', false)
            ->assertSee('acos-breadcrumb-parent', false)
            ->assertSeeText('Cadastro')
            ->assertSeeText('Clientes')
            ->assertDontSeeText('Consulte e gerencie os clientes da empresa.')
            ->assertSee('Novo cliente')
            ->assertSee('Buscar cliente por Nome, Nome fantasia, Razão social, Telefone, CPF ou CNPJ', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*3\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*2\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*1\s*</', $html);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
        $this->actingAs($admin);

        $component = Livewire::test(ListCustomers::class)
            ->assertSeeText('Alfa Ativo')
            ->assertSeeText('Beta Inativo')
            ->assertSeeText('Gama Ativo')
            ->set('tableSearch', 'Beta')
            ->assertSeeText('Beta Inativo')
            ->assertDontSeeText('Alfa Ativo')
            ->assertDontSeeText('Gama Ativo');

        $component
            ->set('tableSearch', '')
            ->callTableBulkAction('activate', collect([$inactive]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($inactive->fresh()->is_active);

        $component
            ->callTableBulkAction('deactivate', collect([$active, $another]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertFalse($active->fresh()->is_active);
        $this->assertFalse($another->fresh()->is_active);
        $this->assertTrue($inactive->fresh()->is_active);

        $htmlAfter = $component->html();
        $this->assertMatchesRegularExpression('/data-summary="active">\s*1\s*</', $htmlAfter);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*2\s*</', $htmlAfter);

        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->actingAs($leitura);

        Livewire::test(ListCustomers::class)
            ->assertTableBulkActionHidden('activate')
            ->assertTableBulkActionHidden('deactivate');
    }

    public function test_customer_list_filter_button_sits_before_novo_cliente_and_filters_work(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $company->customers()->create([
            'name' => 'Alfa PF Ativo',
            'person_type' => PersonType::Individual->value,
            'is_active' => true,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Centro',
        ]);
        $company->customers()->create([
            'name' => 'Beta PJ Ativo',
            'person_type' => PersonType::LegalEntity->value,
            'trade_name' => 'Beta PJ',
            'is_active' => true,
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_district' => 'Batel',
        ]);
        $company->customers()->create([
            'name' => 'Gama PF Inativo',
            'person_type' => PersonType::Individual->value,
            'is_active' => false,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Moema',
        ]);
        $deleted = $company->customers()->create([
            'name' => 'Delta Excluido',
            'person_type' => PersonType::Individual->value,
            'is_active' => true,
        ]);
        $deleted->delete();

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/customers");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Filtrar')
            ->assertSeeText('Município-UF')
            ->assertSeeText('Bairro')
            ->assertSeeText('São Paulo-SP')
            ->assertSeeText('Curitiba-PR')
            ->assertSeeText('Centro')
            ->assertSeeText('Batel')
            ->assertDontSeeText('Delta Excluido');

        $searchPosition = strpos($html, 'acos-list-search-input');
        $filterPosition = strpos($html, 'acos-filter-button');
        $newPosition = strpos($html, 'acos-new-button');

        $this->assertIsInt($searchPosition);
        $this->assertIsInt($filterPosition);
        $this->assertIsInt($newPosition);
        $this->assertTrue($searchPosition < $filterPosition);
        $this->assertTrue($filterPosition < $newPosition);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
        $this->actingAs($admin);

        Livewire::test(ListCustomers::class)
            ->assertSeeText('Alfa PF Ativo')
            ->assertSeeText('Beta PJ')
            ->assertSeeText('Gama PF Inativo')
            ->assertDontSeeText('Delta Excluido')
            ->set('statusFilter', 'inactive')
            ->assertSeeText('Gama PF Inativo')
            ->assertDontSeeText('Alfa PF Ativo')
            ->assertDontSeeText('Beta PJ')
            ->set('statusFilter', '')
            ->set('typeFilter', 'legal_entity')
            ->assertSeeText('Beta PJ')
            ->assertDontSeeText('Alfa PF Ativo')
            ->assertDontSeeText('Gama PF Inativo')
            ->set('typeFilter', '')
            ->set('cityFilter', 'São Paulo|SP')
            ->assertSeeText('Alfa PF Ativo')
            ->assertSeeText('Gama PF Inativo')
            ->assertDontSeeText('Beta PJ')
            ->set('districtFilter', 'Moema')
            ->assertSeeText('Gama PF Inativo')
            ->assertDontSeeText('Alfa PF Ativo')
            ->assertDontSeeText('Beta PJ')
            ->set('cityFilter', '')
            ->set('districtFilter', '')
            ->set('trashedFilter', 'only')
            ->assertSeeText('Delta Excluido')
            ->assertDontSeeText('Alfa PF Ativo')
            ->call('resetCustomerFilters')
            ->assertSet('typeFilter', '')
            ->assertSet('statusFilter', '')
            ->assertSet('cityFilter', '')
            ->assertSet('districtFilter', '')
            ->assertSet('trashedFilter', '')
            ->assertSeeText('Alfa PF Ativo')
            ->assertDontSeeText('Delta Excluido');
    }

    public function test_customer_list_has_working_toggle_columns_button(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $company->customers()->create(['name' => 'Cliente Colunas']);

        $response = $this->actingAs($admin)->get("/admin/{$company->id}/customers");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Alternar colunas')
            ->assertSeeText('Restaurar padrão')
            ->assertSee('acos-columns-button', false)
            ->assertSee('toggleCustomerColumn', false);

        $searchPosition = strpos($html, 'acos-list-search-input');
        $filterPosition = strpos($html, 'acos-filter-button');
        $columnsPosition = strpos($html, 'acos-columns-button');
        $newPosition = strpos($html, 'acos-new-button');

        $this->assertIsInt($searchPosition);
        $this->assertIsInt($filterPosition);
        $this->assertIsInt($columnsPosition);
        $this->assertIsInt($newPosition);
        $this->assertTrue($searchPosition < $filterPosition);
        $this->assertTrue($filterPosition < $columnsPosition);
        $this->assertTrue($columnsPosition < $newPosition);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
        $this->actingAs($admin);

        $component = Livewire::test(ListCustomers::class);

        $this->assertTrue($component->instance()->isTableColumnToggledHidden('email'));
        $this->assertFalse($component->instance()->isTableColumnToggledHidden('code'));

        $component->call('toggleCustomerColumn', 'email');
        $this->assertFalse($component->instance()->isTableColumnToggledHidden('email'));

        $component->call('toggleCustomerColumn', 'code');
        $this->assertTrue($component->instance()->isTableColumnToggledHidden('code'));

        $component->call('resetCustomerColumns');
        $this->assertTrue($component->instance()->isTableColumnToggledHidden('email'));
        $this->assertFalse($component->instance()->isTableColumnToggledHidden('code'));
    }

    public function test_customer_list_can_reorder_columns_and_reset_order(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $company->customers()->create(['name' => 'Cliente Ordem']);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/customers")
            ->assertOk()
            ->assertSeeText('Arraste pela alça ou use as setas para reordenar.')
            ->assertSee('x-sortable', false)
            ->assertSee('x-sortable-handle', false)
            ->assertSee('moveCustomerColumn', false);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);
        $this->actingAs($admin);

        $component = Livewire::test(ListCustomers::class);

        $columnNames = fn (): array => array_map(
            fn ($column): string => $column->getName(),
            array_values($component->instance()->getTable()->getColumns()),
        );

        $defaultOrder = [
            'code',
            'name',
            'person_type',
            'document',
            'contact_phone',
            'address_city',
            'email',
            'is_active',
            'created_at',
        ];

        $this->assertSame($defaultOrder, $columnNames());

        $component->call('reorderCustomerColumns', [
            'column::code',
            'column::person_type',
            'column::name',
            'column::document',
            'column::contact_phone',
            'column::address_city',
            'column::email',
            'column::is_active',
            'column::created_at',
        ]);

        $reordered = [
            'code',
            'person_type',
            'name',
            'document',
            'contact_phone',
            'address_city',
            'email',
            'is_active',
            'created_at',
        ];

        $this->assertSame($reordered, $columnNames());

        $component->call('toggleCustomerColumn', 'email');
        $this->assertFalse($component->instance()->isTableColumnToggledHidden('email'));
        $this->assertSame($reordered, $columnNames());

        $component->call('moveCustomerColumn', 'name', 'down');
        $this->assertSame([
            'code',
            'person_type',
            'document',
            'name',
            'contact_phone',
            'address_city',
            'email',
            'is_active',
            'created_at',
        ], $columnNames());

        $component->call('resetCustomerColumns');
        $this->assertSame($defaultOrder, $columnNames());
        $this->assertTrue($component->instance()->isTableColumnToggledHidden('email'));

        $component->call('moveCustomerColumn', 'code', 'down');
        $reorderedAgain = [
            'name',
            'code',
            'person_type',
            'document',
            'contact_phone',
            'address_city',
            'email',
            'is_active',
            'created_at',
        ];
        $this->assertSame($reorderedAgain, $columnNames());

        $second = Livewire::test(ListCustomers::class);
        $secondOrder = array_map(
            fn ($column): string => $column->getName(),
            array_values($second->instance()->getTable()->getColumns()),
        );
        $this->assertSame($reorderedAgain, $secondOrder);
    }

    public function test_customer_summary_cards_follow_type_and_other_filters(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $company->customers()->create([
            'name' => 'PF Ativo São Paulo',
            'person_type' => PersonType::Individual->value,
            'is_active' => true,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Centro',
        ]);
        $company->customers()->create([
            'name' => 'PF Inativo São Paulo',
            'person_type' => PersonType::Individual->value,
            'is_active' => false,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Moema',
        ]);
        $company->customers()->create([
            'name' => 'PJ Ativo Curitiba',
            'person_type' => PersonType::LegalEntity->value,
            'is_active' => true,
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_district' => 'Batel',
        ]);
        $company->customers()->create([
            'name' => 'PJ Inativo Curitiba',
            'person_type' => PersonType::LegalEntity->value,
            'is_active' => false,
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_district' => 'Centro',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListCustomers::class);
        $assertSummary = function (int $total, int $active, int $inactive) use ($component): void {
            $html = $component->html();

            $this->assertMatchesRegularExpression('/data-summary="total">\s*'.$total.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*'.$active.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*'.$inactive.'\s*</', $html);
        };

        $assertSummary(4, 2, 2);

        $component->set('typeFilter', 'individual');
        $assertSummary(2, 1, 1);

        $component->set('typeFilter', 'legal_entity');
        $assertSummary(2, 1, 1);

        $component->set('typeFilter', '');
        $component->set('cityFilter', 'São Paulo|SP');
        $assertSummary(2, 1, 1);

        $component->set('districtFilter', 'Centro');
        $assertSummary(1, 1, 0);

        $component->set('districtFilter', '');
        $component->set('cityFilter', '');
        $component->set('statusFilter', 'active')
            ->assertSeeText('PF Ativo São Paulo')
            ->assertSeeText('PJ Ativo Curitiba')
            ->assertDontSeeText('PF Inativo São Paulo');
        $assertSummary(4, 2, 2);

        $component->set('statusFilter', '')
            ->set('tableSearch', 'PF')
            ->assertSeeText('PF Ativo São Paulo')
            ->assertDontSeeText('PJ Ativo Curitiba');
        $assertSummary(2, 1, 1);

        $component->call('resetCustomerFilters');
        $assertSummary(2, 1, 1);

        $component->set('tableSearch', '');
        $assertSummary(4, 2, 2);
    }

    public function test_cadastro_navigation_places_employees_before_carriers(): void
    {
        $this->assertSame(1, CustomerResource::getNavigationSort());
        $this->assertSame(2, SupplierResource::getNavigationSort());
        $this->assertSame(3, SellerResource::getNavigationSort());
        $this->assertSame(4, EmployeeResource::getNavigationSort());
        $this->assertSame(5, CarrierResource::getNavigationSort());
    }
}
