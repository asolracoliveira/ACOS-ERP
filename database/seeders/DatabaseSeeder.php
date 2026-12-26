<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Company;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $company = Company::factory()->create([
            'corporate_name' => 'Empresa Demo Ltda',
            'trade_name' => 'Empresa Demo',
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $user->companies()->attach($company, [
            'role' => CompanyRole::Admin->value,
        ]);
    }
}
