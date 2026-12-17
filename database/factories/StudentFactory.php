<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nis' => fake()->unique()->numerify('2026####'),
            'nisn' => fake()->unique()->numerify('00########'),
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement([Gender::Male->value, Gender::Female->value]),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->dateTimeBetween('-18 years', '-7 years')->format('Y-m-d'),
            'address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
            'enrollment_date' => now()->format('Y-m-d'),
            'status' => StudentStatus::Active->value,
        ];
    }
}
