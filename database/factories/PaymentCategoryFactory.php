<?php

namespace Database\Factories;

use App\Models\PaymentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentCategory>
 */
class PaymentCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('KAT-???')),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
