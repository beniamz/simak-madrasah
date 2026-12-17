<?php

namespace App\Enums;

enum ExpenseStatus: string
{
    case Posted = 'posted';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Sah / Terposting',
            self::Voided => 'Dibatalkan (Void)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Posted => 'success',
            self::Voided => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Posted->value => self::Posted->label(),
            self::Voided->value => self::Voided->label(),
        ];
    }
}
