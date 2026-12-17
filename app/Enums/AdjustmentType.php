<?php

namespace App\Enums;

enum AdjustmentType: string
{
    case Discount = 'discount';
    case Addition = 'addition';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Discount => 'Potongan / Keringanan',
            self::Addition => 'Penambahan Biaya',
            self::Correction => 'Koreksi Nominal (+/-)',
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
