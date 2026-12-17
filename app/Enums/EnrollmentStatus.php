<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Promoted = 'promoted';
    case Retained = 'retained';
    case Graduated = 'graduated';
    case Transferred = 'transferred';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Promoted => 'Naik Kelas',
            self::Retained => 'Tinggal Kelas',
            self::Graduated => 'Lulus',
            self::Transferred => 'Pindah',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Promoted => 'info',
            self::Retained => 'warning',
            self::Graduated => 'primary',
            self::Transferred => 'gray',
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
