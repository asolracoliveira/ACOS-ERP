<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Models\Employee;
use App\Modules\Core\Policies\EmployeePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FuncionariosTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_normalizes_document_and_email_and_isolates_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        $employee = $companyA->employees()->create([
            'name' => 'João da Silva',
            'document' => '123.456.789-01',
            'email' => '  JOAO.SILVA@EMPRESA.COM ',
            'position' => 'Técnico de informática',
            'department' => 'Suporte',
            'hired_at' => '2026-01-15',
            'terminated_at' => '2026-06-30',
        ]);

        $companyB->employees()->create([
            'name' => 'Funcionário B',
            'document' => '11111111111',
        ]);

        $fresh = $employee->fresh();

        $this->assertSame('12345678901', $fresh->document);
        $this->assertSame('joao.silva@empresa.com', $fresh->email);
        $this->assertSame('2026-01-15', $fresh->hired_at->toDateString());
        $this->assertSame('2026-06-30', $fresh->terminated_at->toDateString());
        $this->assertTrue($employee->company->is($companyA));
        $this->assertSame(1, Employee::forCompany($companyA)->count());
        $this->assertSame(1, Employee::forCompany($companyB)->count());

        $employee->delete();

        $this->assertSoftDeleted('employees', ['id' => $employee->id]);
        $this->assertSame(0, Employee::forCompany($companyA)->count());
    }

    public function test_filament_employee_resource_is_available_and_protected(): void
    {
        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/employees")
            ->assertOk()
            ->assertSeeText('Funcionários')
            ->assertSeeText('Nenhum funcionário cadastrado');

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/employees/create")
            ->assertOk();

        $employee = $company->employees()->create(['name' => 'Funcionário Teste']);

        $this->actingAs($admin)
            ->get("/admin/{$company->id}/employees/{$employee->id}/edit")
            ->assertOk();

        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();

        $this->actingAs($gestor)->get("/admin/{$company->id}/employees/create")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/employees")->assertOk();
        $this->actingAs($leitura)->get("/admin/{$company->id}/employees/create")->assertForbidden();
        $this->actingAs($tecnico)->get("/admin/{$company->id}/employees/create")->assertForbidden();
    }

    public function test_employee_policy_enforces_roles(): void
    {
        $company = Company::factory()->create();
        $employee = $company->employees()->create(['name' => 'Funcionário']);
        $policy = new EmployeePolicy;

        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $gestor = User::factory()->withCompany($company, CompanyRole::Gestor)->create();
        $tecnico = User::factory()->withCompany($company, CompanyRole::Tecnico)->create();
        $leitura = User::factory()->withCompany($company, CompanyRole::Leitura)->create();

        $this->assertTrue($policy->view($leitura, $employee));
        $this->assertTrue($policy->view($tecnico, $employee));
        $this->assertFalse($policy->update($leitura, $employee));
        $this->assertFalse($policy->update($tecnico, $employee));
        $this->assertTrue($policy->update($gestor, $employee));
        $this->assertTrue($policy->forceDelete($admin, $employee));
        $this->assertFalse($policy->forceDelete($gestor, $employee));
    }

    public function test_employee_audit_logs_are_recorded(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->withCompany($company)->create();
        $this->actingAs($user);

        $employee = $company->employees()->create([
            'name' => 'Funcionário Auditado',
            'position' => 'Atendente',
        ]);
        $employee->update(['name' => 'Funcionário Atualizado']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_id' => $employee->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'updated',
            'auditable_id' => $employee->id,
        ]);
    }
}
