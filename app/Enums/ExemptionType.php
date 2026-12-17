<?php

namespace App\Enums;

enum ExemptionType: string
{
    case FullExempt = 'full_exempt';
    case FixedDiscount = 'fixed_discount';
    case PercentageDiscount = 'percentage_discount';

    public function label(): string
    {
        return match ($this) {
            self::FullExempt => 'Bebas Penuh (100%)',
            self::FixedDiscount => 'Potongan Nominal (Rp)',
            self::PercentageDiscount => 'Potongan Persentase (%)',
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
