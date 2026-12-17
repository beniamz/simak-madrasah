<?php

namespace Database\Factories;

use App\Enums\PaymentFrequency;
use App\Models\AcademicYear;
use App\Models\PaymentRule;
use App\Models\PaymentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRule>
 */
class PaymentRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_type_id' => PaymentType::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'class_id' => null,
            'amount' => '150000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2026-07-01',
            'effective_until' => null,
            'default_due_day' => 10,
            'allow_installment' => false,
            'min_installment_amount' => null,
            'is_active' => true,
        ];
    }
}
