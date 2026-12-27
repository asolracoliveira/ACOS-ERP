<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Enums\Gender;
use App\Modules\Core\Enums\PersonType;
use App\Modules\Core\Enums\TaxpayerStatus;
use App\Modules\Core\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Modules\Core\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Modules\Core\Models\Company;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClienteImpressaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_print_sheet_renders_registration_data_with_numeric_code(): void
    {
        $company = Company::factory()->create(['trade_name' => 'ACOtech']);
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $reader = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $otherCompany = Company::factory()->create();
        $outsider = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();

        $customer = $company->customers()->create([
            'person_type' => PersonType::LegalEntity->value,
            'name' => 'Cliente Impressão Ltda',
            'trade_name' => 'Impressão',
            'document' => '12.345.678/0001-99',
            'email' => 'contato@impressao.test',
            'phone' => '(11) 3333-4444',
            'mobile' => '(11) 98888-7777',
            'whatsapp' => '(11) 97777-6666',
            'address_postal_code' => '01001000',
            'address_street' => 'Rua de Teste',
            'address_number' => '100',
            'address_complement' => 'Sala 5',
            'address_district' => 'Centro',
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
            'taxpayer' => TaxpayerStatus::Yes->value,
            'state_registration' => '123456789',
            'municipal_registration' => '987654',
            'opened_at' => '2020-01-15',
            'notes' => 'Cliente preferencial.',
        ]);

        $this->assertSame('0001', $customer->code);

        $response = $this->actingAs($admin)->get(route('customers.print', $customer));

        $response
            ->assertOk()
            ->assertSeeText('Ficha de Cadastro')
            ->assertSeeText('Imprimir / Salvar PDF')
            ->assertDontSeeText('Tipo: Pessoa jurídica')
            ->assertDontSeeText('Situação: Ativo')
            ->assertDontSeeText('Contribuinte: Sim')
            ->assertDontSeeText('Identificação')
            ->assertSeeText('0001')
            ->assertDontSeeText('CLI-0001')
            ->assertSeeText('Cliente Impressão Ltda')
            ->assertSeeText('Impressão')
            ->assertSeeText('12.345.678/0001-99')
            ->assertSeeText('contato@impressao.test')
            ->assertSeeText('(11) 3333-4444')
            ->assertSeeText('(11) 98888-7777')
            ->assertSeeText('(11) 97777-6666')
            ->assertSeeText('01001-000')
            ->assertSeeText('Rua de Teste')
            ->assertSeeText('Centro')
            ->assertSeeText('São Paulo-SP')
            ->assertSeeText('Sim')
            ->assertSeeText('Cliente preferencial.');

        $this->actingAs($reader)
            ->get(route('customers.print', $customer))
            ->assertOk();

        $this->actingAs($outsider)
            ->get(route('customers.print', $customer))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('customers.print', $customer))
            ->assertRedirect('/admin/login');
    }

    public function test_customer_print_sheet_hides_letters_from_manual_code(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $customer = $company->customers()->create([
            'name' => 'Cliente Código Manual',
            'document' => '12345678901',
            'birth_date' => '1990-05-10',
            'gender' => Gender::Female->value,
            'code' => 'ESPECIAL-42',
        ]);

        $this->actingAs($admin)
            ->get(route('customers.print', $customer))
            ->assertOk()
            ->assertSeeText('0042')
            ->assertDontSeeText('ESPECIAL-42')
            ->assertSeeText('123.456.789-01')
            ->assertSeeText('10/05/1990')
            ->assertSeeText('Feminino');
    }

    public function test_customer_print_action_appears_before_edit_and_links_to_sheet(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Cliente Ação Impressão']);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        Livewire::test(ListCustomers::class)
            ->assertTableActionVisible('print', $customer)
            ->assertTableActionHasIcon('print', 'heroicon-o-printer', $customer)
            ->assertTableActionHasUrl('print', route('customers.print', $customer), $customer)
            ->assertTableActionShouldOpenUrlInNewTab('print', $customer)
            ->assertTableRecordActionsExistInOrder(['print', 'edit', 'delete']);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->assertActionVisible('print')
            ->assertActionHasUrl('print', route('customers.print', $customer));
    }
}
