<?php

namespace App\Models;

use Database\Factories\ParentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'name',
    'nik',
    'phone',
    'email',
    'address',
    'occupation',
    'is_active',
    'notes',
])]
class ParentProfile extends Model
{
    /** @use HasFactory<ParentProfileFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'parents';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
            ->withPivot(['relationship', 'is_primary', 'can_access_portal'])
            ->withTimestamps();
    }

    public function accessibleStudents(): BelongsToMany
    {
        return $this->students()->wherePivot('can_access_portal', true);
    }
}
