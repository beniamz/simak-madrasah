<?php

namespace App\Enums;

enum FinancialPeriodStatus: string
{
    case Open = 'open';
    case Reconciled = 'reconciled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Reconciled => 'Terekonsiliasi',
            self::Closed => 'Tutup Buku',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::Reconciled => 'success',
            self::Closed => 'primary',
        };
    }
}
