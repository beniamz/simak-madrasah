<?php

namespace Database\Factories;

use App\Enums\PaymentFrequency;
use App\Models\PaymentCategory;
use App\Models\PaymentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentType>
 */
class PaymentTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_category_id' => PaymentCategory::factory(),
            'code' => strtoupper(fake()->unique()->lexify('JNS-???')),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'default_frequency' => PaymentFrequency::Monthly->value,
            'allow_installment' => false,
            'is_active' => true,
        ];
    }
}
