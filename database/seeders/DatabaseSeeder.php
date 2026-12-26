<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $production = app()->environment('production');

        $company = $production
            ? $this->createProductionCompany()
            : $this->createDemoCompany();

        if ($company === null) {
            return;
        }

        $email = config('admin.email');
        $password = config('admin.password');

        if ($production) {
            if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
                $this->command?->warn('Ambiente production: defina ACOS_ADMIN_EMAIL e ACOS_ADMIN_PASSWORD para criar o administrador inicial.');

                return;
            }
        } else {
            $email = is_string($email) && $email !== '' ? $email : 'test@example.com';

            if (! is_string($password) || $password === '') {
                $password = Str::password(24);
                $this->command?->warn('ACOS_ADMIN_PASSWORD não definida; senha gerada para o administrador de desenvolvimento: '.$password);
            }
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Usuário {$email} já existe; administrador inicial não recriado.");

            return;
        }

        $user = User::query()->create([
            'name' => (string) config('admin.name', 'Administrador'),
            'email' => $email,
            'password' => $password,
        ]);

        $user->companies()->attach($company, [
            'role' => CompanyRole::Admin->value,
        ]);
    }

    protected function createDemoCompany(): Company
    {
        return Company::factory()->create([
            'corporate_name' => 'Empresa Demo Ltda',
            'trade_name' => 'Empresa Demo',
        ]);
    }

    protected function createProductionCompany(): ?Company
    {
        $corporateName = config('admin.company.corporate_name');
        $cnpj = config('admin.company.cnpj');

        if (
            ! is_string($corporateName)
            || trim($corporateName) === ''
            || ! is_string($cnpj)
            || preg_match('/^\d{14}$/', $cnpj) !== 1
        ) {
            $this->command?->warn('Ambiente production: defina ACOS_COMPANY_CORPORATE_NAME e ACOS_COMPANY_CNPJ (14 dígitos) para criar a empresa inicial.');

            return null;
        }

        $tradeName = config('admin.company.trade_name');

        return Company::query()->firstOrCreate(
            ['cnpj' => $cnpj],
            [
                'corporate_name' => $corporateName,
                'trade_name' => is_string($tradeName) && trim($tradeName) !== '' ? $tradeName : $corporateName,
                'is_active' => true,
            ],
        );
    }
}
