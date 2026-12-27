<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\SupplyType;
use App\Modules\Core\Filament\Resources\EmployeeResource\Pages\ListEmployees;
use App\Modules\Core\Filament\Resources\SupplierResource\Pages\ListSuppliers;
use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CadastrosListLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_cadastro_lists_render_shared_layout_adapted_to_each_resource(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $company->suppliers()->create([
            'name' => 'Fornecedor Um',
            'person_type' => PersonType::Individual->value,
            'supply_type' => SupplyType::Product->value,
            'is_active' => true,
        ]);
        $company->sellers()->create(['name' => 'Vendedor Um', 'is_active' => true]);
        $company->carriers()->create(['name' => 'Transportadora Um', 'is_active' => true]);
        $company->employees()->create([
            'name' => 'Funcionário Um',
            'position' => 'Analista',
            'department' => 'TI',
            'is_active' => true,
        ]);

        $pages = [
            ["/admin/{$company->id}/suppliers", 'Fornecedores', 'Buscar fornecedor por Nome, Razão social, Telefone, CPF ou CNPJ', 'Novo fornecedor', ['Fornecimento', 'Tipo', 'Status', 'Município-UF', 'Bairro', 'Registros']],
            ["/admin/{$company->id}/sellers", 'Vendedores', 'Buscar vendedor por Nome, Razão social, Telefone, CPF ou CNPJ', 'Novo vendedor', ['Tipo', 'Status', 'Município-UF', 'Bairro', 'Registros']],
            ["/admin/{$company->id}/carriers", 'Transportadoras', 'Buscar transportadora por Nome, Telefone, CPF ou CNPJ', 'Nova transportadora', ['Tipo', 'Status', 'Município-UF', 'Bairro', 'Registros']],
            ["/admin/{$company->id}/employees", 'Funcionários', 'Buscar funcionário por Nome, CPF, Cargo, E-mail ou Telefone', 'Novo funcionário', ['Cargo', 'Setor', 'Status', 'Município-UF', 'Bairro', 'Registros']],
        ];

        foreach ($pages as [$url, $title, $placeholder, $newLabel, $filterLabels]) {
            $response = $this->actingAs($admin)->get($url);

            $response
                ->assertOk()
                ->assertSeeText($title)
                ->assertSeeText('Cadastro')
                ->assertSee('acos-list-breadcrumbs', false)
                ->assertSee($placeholder, false)
                ->assertSeeText('Filtrar')
                ->assertSeeText('Alternar colunas')
                ->assertSeeText('Restaurar padrão')
                ->assertSeeText($newLabel)
                ->assertSee('data-summary="total"', false)
                ->assertSee('data-summary="active"', false)
                ->assertSee('data-summary="inactive"', false);

            $html = $response->getContent();

            $this->assertMatchesRegularExpression('/data-summary="total">\s*1\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*1\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $html);

            foreach ($filterLabels as $label) {
                $response->assertSeeText($label);
            }
        }
    }

    public function test_supplier_list_integrates_filters_cards_columns_and_bulk_status(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $productActive = $company->suppliers()->create([
            'name' => 'Fornecedor Produto Ativo',
            'person_type' => PersonType::LegalEntity->value,
            'supply_type' => SupplyType::Product->value,
            'is_active' => true,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Centro',
        ]);
        $serviceInactive = $company->suppliers()->create([
            'name' => 'Fornecedor Serviço Inativo',
            'person_type' => PersonType::Individual->value,
            'supply_type' => SupplyType::Service->value,
            'is_active' => false,
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_district' => 'Batel',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListSuppliers::class)
            ->assertSeeText('Fornecedor Produto Ativo')
            ->assertSeeText('Fornecedor Serviço Inativo');

        $assertSummary = function (int $total, int $active, int $inactive) use ($component): void {
            $html = $component->html();

            $this->assertMatchesRegularExpression('/data-summary="total">\s*'.$total.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*'.$active.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*'.$inactive.'\s*</', $html);
        };

        $assertSummary(2, 1, 1);

        $component->set('supplyTypeFilter', SupplyType::Service->value)
            ->assertSeeText('Fornecedor Serviço Inativo')
            ->assertDontSeeText('Fornecedor Produto Ativo');
        $assertSummary(1, 0, 1);

        $component->set('supplyTypeFilter', '')
            ->set('typeFilter', PersonType::LegalEntity->value)
            ->assertSeeText('Fornecedor Produto Ativo')
            ->assertDontSeeText('Fornecedor Serviço Inativo');
        $assertSummary(1, 1, 0);

        $component->set('typeFilter', '')
            ->set('cityFilter', 'Curitiba|PR')
            ->assertSeeText('Fornecedor Serviço Inativo')
            ->assertDontSeeText('Fornecedor Produto Ativo');
        $assertSummary(1, 0, 1);

        $component->set('cityFilter', '')
            ->set('districtFilter', 'Centro')
            ->assertSeeText('Fornecedor Produto Ativo')
            ->assertDontSeeText('Fornecedor Serviço Inativo');
        $assertSummary(1, 1, 0);

        $component->set('districtFilter', '')
            ->set('statusFilter', 'active')
            ->assertSeeText('Fornecedor Produto Ativo')
            ->assertDontSeeText('Fornecedor Serviço Inativo');
        $assertSummary(2, 1, 1);

        $component->call('resetCadastroFilters')
            ->assertSet('typeFilter', '')
            ->assertSet('statusFilter', '')
            ->assertSet('supplyTypeFilter', '')
            ->assertSet('cityFilter', '')
            ->assertSet('districtFilter', '');

        $component
            ->assertTableBulkActionVisible('activate')
            ->callTableBulkAction('activate', collect([$serviceInactive]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($serviceInactive->fresh()->is_active);

        $component->callTableBulkAction('deactivate', collect([$productActive]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertFalse($productActive->fresh()->is_active);
        $assertSummary(2, 1, 1);

        $component
            ->call('toggleCadastroColumn', 'email')
            ->assertSet('tableColumns', fn (array $columns): bool => collect($columns)
                ->contains(fn (array $column): bool => ($column['name'] ?? null) === 'email' && ($column['isToggled'] ?? false) === true))
            ->call('reorderCadastroColumns', ['column::code', 'column::person_type', 'column::name'])
            ->call('resetCadastroColumns');
    }

    public function test_employee_list_has_adapted_filters_columns_and_bulk_permissions(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $analyst = $company->employees()->create([
            'name' => 'Ana Analista',
            'position' => 'Analista',
            'department' => 'TI',
            'is_active' => true,
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'address_district' => 'Centro',
        ]);
        $support = $company->employees()->create([
            'name' => 'Bruno Suporte',
            'position' => 'Suporte',
            'department' => 'Operações',
            'is_active' => false,
            'address_city' => 'Curitiba',
            'address_state' => 'PR',
            'address_district' => 'Batel',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $component = Livewire::test(ListEmployees::class)
            ->assertSeeText('Ana Analista')
            ->assertSeeText('Bruno Suporte');

        $assertSummary = function (int $total, int $active, int $inactive) use ($component): void {
            $html = $component->html();

            $this->assertMatchesRegularExpression('/data-summary="total">\s*'.$total.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="active">\s*'.$active.'\s*</', $html);
            $this->assertMatchesRegularExpression('/data-summary="inactive">\s*'.$inactive.'\s*</', $html);
        };

        $assertSummary(2, 1, 1);

        $component->set('positionFilter', 'Analista')
            ->assertSeeText('Ana Analista')
            ->assertDontSeeText('Bruno Suporte');
        $assertSummary(1, 1, 0);

        $component->set('positionFilter', '')
            ->set('departmentFilter', 'Operações')
            ->assertSeeText('Bruno Suporte')
            ->assertDontSeeText('Ana Analista');
        $assertSummary(1, 0, 1);

        $component->set('departmentFilter', '')
            ->set('cityFilter', 'São Paulo|SP')
            ->assertSeeText('Ana Analista')
            ->assertDontSeeText('Bruno Suporte');
        $assertSummary(1, 1, 0);

        $component->set('cityFilter', '')
            ->set('districtFilter', 'Batel')
            ->assertSeeText('Bruno Suporte')
            ->assertDontSeeText('Ana Analista');
        $assertSummary(1, 0, 1);

        $component->call('resetCadastroFilters')
            ->assertSet('positionFilter', '')
            ->assertSet('departmentFilter', '');

        $component
            ->assertTableBulkActionVisible('activate')
            ->callTableBulkAction('activate', collect([$support]))
            ->assertHasNoTableBulkActionErrors();

        $this->assertTrue($support->fresh()->is_active);
        $assertSummary(2, 2, 0);

        $component
            ->call('toggleCadastroColumn', 'department')
            ->call('reorderCadastroColumns', ['column::code', 'column::name', 'column::position'])
            ->call('resetCadastroColumns');

        $reader = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $this->actingAs($reader);

        Livewire::test(ListEmployees::class)
            ->assertTableBulkActionHidden('activate')
            ->assertTableBulkActionHidden('deactivate');
    }
}
