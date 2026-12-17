<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        $level = fake()->numberBetween(7, 12);
        $suffix = fake()->unique()->bothify('?##');

        return [
            'code' => "KLS-{$level}-{$suffix}",
            'name' => "Kelas {$level}-{$suffix}",
            'level' => $level,
            'major' => null,
            'capacity' => 36,
            'is_active' => true,
        ];
    }
}
