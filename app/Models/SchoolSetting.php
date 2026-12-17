<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'school_name',
    'foundation_name',
    'npsn',
    'nsm',
    'address',
    'phone',
    'email',
    'website',
    'logo_path',
    'principal_name',
    'principal_nip',
    'treasurer_name',
    'treasurer_nip',
    'active_academic_year_id',
    'bank_account_info',
    'receipt_footer_note',
])]
class SchoolSetting extends Model
{
    public const CACHE_KEY = 'simak.school_setting.current.v2';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bank_account_info' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function current(): ?self
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            $record = static::query()->first();
            if (! $record) {
                return null;
            }

            $cached = $record->getAttributes();
            Cache::forever(self::CACHE_KEY, $cached);
        }

        $model = new static;
        $model->setRawAttributes($cached, true);
        $model->exists = true;

        return $model;
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function activeAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'active_academic_year_id');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }
}
