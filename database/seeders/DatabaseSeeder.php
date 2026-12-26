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
        $company = Company::factory()->create([
            'corporate_name' => 'Empresa Demo Ltda',
            'trade_name' => 'Empresa Demo',
        ]);

        $password = config('admin.password');

        if (! is_string($password) || $password === '') {
            $password = Str::password(24);
            $this->command?->warn('ACOS_ADMIN_PASSWORD não definida; senha gerada para o administrador de desenvolvimento: '.$password);
        }

        $user = User::factory()->create([
            'name' => (string) config('admin.name', 'Administrador'),
            'email' => (string) config('admin.email', 'test@example.com'),
            'password' => $password,
        ]);

        $user->companies()->attach($company, [
            'role' => CompanyRole::Admin->value,
        ]);
    }
}
