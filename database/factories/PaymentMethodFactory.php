<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('PM-???')),
            'name' => fake()->word(),
            'requires_reference' => false,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
