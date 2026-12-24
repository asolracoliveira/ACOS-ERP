<?php

namespace App\Modules\Core\Database\Factories;

use App\Modules\Core\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Company>
     */
    protected $model = Company::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'corporate_name' => fake()->company(),
            'trade_name' => fake()->company(),
            'cnpj' => fake()->unique()->numerify('##############'),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->numerify('###########'),
            'tax_regime' => 'simples_nacional',
            'is_active' => true,
        ];
    }
}
