<?php

namespace App\Enums;

enum GuardianRelationship: string
{
    case Father = 'ayah';
    case Mother = 'ibu';
    case Guardian = 'wali';
    case Relative = 'keluarga';

    public function label(): string
    {
        return match ($this) {
            self::Father => 'Ayah',
            self::Mother => 'Ibu',
            self::Guardian => 'Wali',
            self::Relative => 'Keluarga',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
