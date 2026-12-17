<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Posted = 'posted';
    case Voided = 'voided';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Sah / Terposting',
            self::Voided => 'Dibatalkan (Void)',
            self::PartiallyRefunded => 'Refund Sebagian',
            self::Refunded => 'Dikembalikan Penuh',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Posted => 'success',
            self::PartiallyRefunded => 'warning',
            self::Voided, self::Refunded => 'danger',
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
