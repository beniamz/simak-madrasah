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
    public const CACHE_KEY = 'simak.school_setting.current';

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
        return Cache::rememberForever(self::CACHE_KEY, function (): ?self {
            return static::query()->first();
        });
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
