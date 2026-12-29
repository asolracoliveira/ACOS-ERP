<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Enums\BankInstitution;
use App\Modules\Financeiro\Enums\BankIntegrationProvider;
use App\Modules\Financeiro\Enums\FinancialAccountType;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource;
use App\Modules\Financeiro\Filament\Resources\BankConnectionResource\Pages\CreateBankConnection;
use App\Modules\Financeiro\Filament\Resources\BankResource;
use App\Modules\Financeiro\Filament\Resources\BankResource\Pages\CreateBank;
use App\Modules\Financeiro\Filament\Resources\BankResource\Pages\EditBank;
use App\Modules\Financeiro\Filament\Resources\BankResource\Pages\ListBanks;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages\CreateFinancialAccount;
use App\Modules\Financeiro\Filament\Resources\FinancialAccountResource\Pages\EditFinancialAccount;
use App\Modules\Financeiro\Models\Bank;
use App\Modules\Financeiro\Models\FinancialAccount;
use App\Modules\Financeiro\Policies\BankPolicy;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BankCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_bank_catalog_is_seeded_with_logos_and_integration_mappings(): void
    {
        $this->assertSame(73, Bank::query()->count());
        $this->assertDatabaseMissing('banks', ['ispb' => '53518684']);
        $this->assertSame(0, Bank::query()->where('name', 'like', '%LIQUIDAÇÃO%')->count());
        $this->assertSame(0, Bank::query()->where('legal_name', 'like', '%LIQUIDAÇÃO%')->count());
        $this->assertDatabaseMissing('banks', ['ispb' => '00394460']);
        $this->assertDatabaseMissing('banks', ['ispb' => '00954288']);
        $this->assertDatabaseMissing('banks', ['ispb' => '48756121']);
        $this->assertSame(73, Bank::query()->where('is_active', true)->count());
        $this->assertDatabaseHas('banks', ['ispb' => '10398952', 'is_active' => true]);
        $this->assertDatabaseHas('banks', ['ispb' => '37880206', 'is_active' => true]);
        $this->assertDatabaseHas('banks', ['ispb' => '37241230', 'is_active' => true]);
        $this->assertSame(0, Bank::query()->where('name', 'like', '%SOCIEDADE DE CRÉDITO DIRETO%')->count());
        $this->assertDatabaseMissing('banks', ['ispb' => '32997490']);

        $inter = Bank::query()->where('institution', BankInstitution::Inter->value)->firstOrFail();
        $this->assertSame('077', $inter->code);
        $this->assertSame('00416968', $inter->ispb);
        $this->assertSame('Inter', $inter->name);
        $this->assertSame('images/banks/00416968.svg', $inter->logo);
        $this->assertStringContainsString('images/banks/00416968.svg', (string) $inter->logoUrl());
        $this->assertFileExists(public_path($inter->logo));

        $nubank = Bank::query()->where('institution', BankInstitution::Nubank->value)->firstOrFail();
        $this->assertSame('Nubank', $nubank->name);
        $this->assertNotNull($nubank->logo);
        $this->assertFileExists(public_path($nubank->logo));

        $ton = Bank::query()->where('institution', BankInstitution::Ton->value)->firstOrFail();
        $this->assertSame('Ton', $ton->name);
        $this->assertNull($ton->logo);
        $this->assertStringContainsString('background:#e4e4e7', $ton->logoHtml());

        $options = Bank::activeOptions();
        $this->assertCount(73, $options);
        $this->assertArrayHasKey($inter->id, $options);
        $this->assertStringContainsString('<img', $options[$inter->id]);
        $this->assertStringContainsString('images/banks/00416968.svg', $options[$inter->id]);
        $this->assertStringContainsString('Inter', $options[$inter->id]);

        $ton->update(['is_active' => false]);
        $this->assertCount(72, Bank::activeOptions());
        $this->assertArrayNotHasKey($ton->id, Bank::activeOptions());
        $this->assertArrayHasKey($ton->id, Bank::activeOptions($ton));
    }

    public function test_bank_catalog_follows_standard_layout_and_crud_with_logo_upload(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $this->actingAs($admin);

        $response = $this->get("/admin/{$company->id}/banks");
        $html = $response->getContent();

        $response
            ->assertOk()
            ->assertSeeText('Financeiro')
            ->assertSeeText('Bancos')
            ->assertSeeText('Novo banco')
            ->assertSeeText('Filtrar')
            ->assertSeeText('Alternar colunas')
            ->assertSee('Buscar por Nome, Código ou ISPB', false)
            ->assertSee('acos-columns-panel', false);

        $this->assertMatchesRegularExpression('/data-summary="total">\s*73\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="active">\s*73\s*</', $html);
        $this->assertMatchesRegularExpression('/data-summary="inactive">\s*0\s*</', $html);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        Livewire::test(ListBanks::class)
            ->set('tableSearch', 'Inter')
            ->assertSeeText('Inter')
            ->assertSee('images/banks/00416968.svg', false)
            ->assertSeeText('077')
            ->set('tableSearch', 'Nubank')
            ->assertSeeText('Nubank')
            ->assertDontSeeText('077')
            ->assertSee('images/banks/18236120.svg', false);

        Bank::create(['name' => 'Zeta Banco', 'code' => '998', 'ispb' => '99999999', 'is_active' => false]);
        $deletedBank = Bank::create(['name' => 'Omega Banco', 'code' => '997', 'ispb' => '88888888', 'is_active' => true]);
        $deletedBank->delete();

        Livewire::test(ListBanks::class)
            ->set('tableSearch', 'Zeta Banco')
            ->assertSeeText('998')
            ->set('statusFilter', 'active')
            ->assertDontSeeText('998')
            ->set('statusFilter', 'inactive')
            ->assertSeeText('998')
            ->set('statusFilter', '')
            ->set('tableSearch', 'Omega Banco')
            ->assertDontSeeText('997')
            ->set('trashedFilter', 'only')
            ->assertSeeText('997');

        $this->get("/admin/{$company->id}/banks/create")
            ->assertOk()
            ->assertSeeText('Novo banco')
            ->assertSeeText('Dados do banco')
            ->assertSeeText('Código')
            ->assertSeeText('ISPB')
            ->assertSeeText('Razão social')
            ->assertSeeText('Instituição de integração')
            ->assertSeeText('Ativo')
            ->assertSeeText('Logo')
            ->assertSeeText('Salvar e inserir novo');

        Livewire::test(CreateBank::class)
            ->fillForm([
                'name' => 'Banco Teste',
                'code' => '999',
                'ispb' => '12345678',
                'legal_name' => 'Banco Teste S.A.',
                'is_active' => true,
                'logo_upload' => UploadedFile::fake()->image('logo.png', 64, 64),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankResource::getUrl('index'));

        $bank = Bank::query()->where('name', 'Banco Teste')->firstOrFail();
        $this->assertSame('999', $bank->code);
        $this->assertSame('12345678', $bank->ispb);
        $this->assertStringStartsWith('bank-logos/', (string) $bank->logo);
        Storage::disk('public')->assertExists($bank->logo);
        $this->assertStringContainsString('bank-logos/', (string) $bank->logoUrl());

        $inter = Bank::query()->where('institution', BankInstitution::Inter->value)->firstOrFail();

        Livewire::test(EditBank::class, ['record' => $inter->getRouteKey()])
            ->assertFormSet(['name' => 'Inter'])
            ->fillForm(['name' => 'Inter editado'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankResource::getUrl('index'));

        $inter->refresh();
        $this->assertSame('Inter editado', $inter->name);
        $this->assertSame('images/banks/00416968.svg', $inter->logo);

        Livewire::test(EditBank::class, ['record' => $bank->getRouteKey()])
            ->fillForm(['name' => 'Banco Teste 2', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankResource::getUrl('index'));

        $bank->refresh();
        $this->assertSame('Banco Teste 2', $bank->name);
        $this->assertFalse($bank->is_active);
    }

    public function test_bank_catalog_policies_and_active_only_bank_selects(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $financeiro = User::factory()->withCompany($company, CompanyRole::Financeiro)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $otherAdmin = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();

        $this->actingAs($financeiro)->get("/admin/{$company->id}/banks")->assertOk();
        $this->actingAs($financeiro)->get("/admin/{$company->id}/banks/create")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/banks")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/banks/create")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/banks")->assertForbidden();

        // Catálogo global: visível e igual para outra empresa.
        $otherHtml = $this->actingAs($otherAdmin)->get("/admin/{$otherCompany->id}/banks")
            ->assertOk()
            ->assertSeeText('Bancos')
            ->getContent();
        $this->assertMatchesRegularExpression('/data-summary="total">\s*73\s*</', $otherHtml);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $inter = Bank::query()->where('institution', BankInstitution::Inter->value)->firstOrFail();
        $nubank = Bank::query()->where('institution', BankInstitution::Nubank->value)->firstOrFail();
        $itau = Bank::query()->where('institution', BankInstitution::Itau->value)->firstOrFail();

        $this->actingAs($admin);

        $policy = new BankPolicy;
        $this->assertTrue($policy->update($financeiro, $inter));
        $this->assertFalse($policy->update($leitura, $inter));
        $this->assertTrue($policy->forceDelete($admin, $inter));

        $account = $company->financialAccounts()->create([
            'name' => 'Conta Inter',
            'type' => FinancialAccountType::Bank->value,
            'bank_id' => $inter->id,
            'is_active' => true,
        ]);
        $this->assertFalse($policy->forceDelete($admin, $inter));

        // Banco inativo não aparece nas opções e é rejeitado ao criar conta financeira.
        $nubank->update(['is_active' => false]);
        $this->assertArrayNotHasKey($nubank->id, Bank::activeOptions());

        Livewire::test(CreateFinancialAccount::class)
            ->fillForm([
                'name' => 'Conta Nubank',
                'type' => FinancialAccountType::Bank->value,
                'bank_id' => $nubank->id,
                'initial_balance_cents' => '0,00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['bank_id']);

        $this->assertSame(0, FinancialAccount::query()->where('name', 'Conta Nubank')->count());

        $nubank->update(['is_active' => true]);

        Livewire::test(CreateFinancialAccount::class)
            ->fillForm([
                'name' => 'Conta Nubank',
                'type' => FinancialAccountType::Bank->value,
                'bank_id' => $nubank->id,
                'initial_balance_cents' => '0,00',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(FinancialAccountResource::getUrl('index'));

        $accountNubank = FinancialAccount::query()->where('name', 'Conta Nubank')->firstOrFail();
        $this->assertSame($nubank->id, $accountNubank->bank_id);
        $this->assertSame('Nubank', $accountNubank->bank_name);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/financial-accounts")
            ->assertOk()
            ->assertSeeText('Conta Nubank')
            ->assertSee('images/banks/18236120.svg', false);

        // Na edição, o banco atual continua disponível mesmo inativo.
        $nubank->update(['is_active' => false]);
        $this->assertArrayNotHasKey($nubank->id, Bank::activeOptions());
        $this->assertArrayHasKey($nubank->id, Bank::activeOptions($nubank));

        Livewire::test(EditFinancialAccount::class, ['record' => $account->getRouteKey()])
            ->assertFormSet(['bank_id' => $inter->id])
            ->fillForm(['name' => 'Conta Inter editada'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(FinancialAccountResource::getUrl('index'));

        $account->refresh();
        $this->assertSame('Conta Inter editada', $account->name);
        $this->assertSame($inter->id, $account->bank_id);

        // Conexão bancária usa o mesmo seletor e deriva a instituição do banco escolhido.
        Livewire::test(CreateBankConnection::class)
            ->fillForm([
                'name' => 'Importação Itaú OFX',
                'bank_id' => $itau->id,
                'provider' => BankIntegrationProvider::Ofx->value,
                'financial_account_id' => $account->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(BankConnectionResource::getUrl('index'));

        $this->assertDatabaseHas('bank_connections', [
            'company_id' => $company->id,
            'name' => 'Importação Itaú OFX',
            'bank_id' => $itau->id,
            'institution' => 'itau',
            'provider' => 'ofx',
        ]);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/bank-connections")
            ->assertOk()
            ->assertSee('images/banks/60701190.svg', false);

        $nubank->update(['is_active' => false]);

        Livewire::test(CreateBankConnection::class)
            ->fillForm([
                'name' => 'Conexão Nubank inativa',
                'bank_id' => $nubank->id,
                'provider' => BankIntegrationProvider::Ofx->value,
                'financial_account_id' => $account->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['bank_id']);
    }
}
