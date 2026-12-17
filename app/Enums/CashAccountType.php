<?php

namespace App\Enums;

enum CashAccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Kas Tunai',
            self::Bank => 'Rekening Bank',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Cash->value => self::Cash->label(),
            self::Bank->value => self::Bank->label(),
        ];
    }
}
