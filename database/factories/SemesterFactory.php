<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'name' => 'Ganjil',
            'code' => '1',
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => false,
        ];
    }
}
