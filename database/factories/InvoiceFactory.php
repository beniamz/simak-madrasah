<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'INV-'.now()->format('Ym').'-'.fake()->unique()->numerify('#####'),
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'class_id' => null,
            'title' => 'Tagihan Pendidikan',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => '150000.00',
            'discount_amount' => '0.00',
            'adjustment_amount' => '0.00',
            'total_amount' => '150000.00',
            'paid_amount' => '0.00',
            'remaining_amount' => '150000.00',
            'status' => InvoiceStatus::Unpaid->value,
        ];
    }
}
