<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Discount>
 */
class DiscountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('DSC-???')),
            'name' => 'Potongan '.fake()->word(),
            'discount_type' => DiscountType::Percentage->value,
            'value' => '25.00',
            'is_active' => true,
        ];
    }
}
