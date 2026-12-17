<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'group',
    'key',
    'value',
    'description',
])]
class SystemSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $cacheKey = "simak.sys.{$group}.{$key}";

        return Cache::rememberForever($cacheKey, function () use ($group, $key, $default): mixed {
            $record = static::query()
                ->where('group', $group)
                ->where('key', $key)
                ->first();

            if (! $record) {
                return $default;
            }

            return $record->value['data'] ?? $record->value ?? $default;
        });
    }

    public static function setValue(string $group, string $key, mixed $value, ?string $description = null): self
    {
        $record = static::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => ['data' => $value],
                'description' => $description,
            ],
        );

        Cache::forget("simak.sys.{$group}.{$key}");

        return $record;
    }
}
