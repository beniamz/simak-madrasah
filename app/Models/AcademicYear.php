<?php

namespace App\Models;

use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'name',
    'start_date',
    'end_date',
    'is_active',
])]
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }

    /**
     * Mengaktifkan satu tahun ajaran dan menonaktifkan tahun ajaran lain secara atomik.
     */
    public function activate(): void
    {
        DB::transaction(function (): void {
            static::query()->where('id', '!=', $this->getKey())->update(['is_active' => false]);
            $this->forceFill(['is_active' => true])->save();

            if ($setting = SchoolSetting::query()->first()) {
                $setting->update(['active_academic_year_id' => $this->getKey()]);
            }
        });
    }
}
