<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Formatters
{
    /**
     * Format angka ke mata uang Rupiah (IDR).
     */
    public static function rupiah(float|int|string|null $amount, bool $withDecimals = false): string
    {
        $numeric = (float) ($amount ?? 0);
        $decimals = $withDecimals ? 2 : 0;

        return 'Rp'.number_format($numeric, $decimals, ',', '.');
    }

    /**
     * Format tanggal standar Indonesia DD-MM-YYYY.
     */
    public static function date(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        return $date->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d-m-Y');
    }

    /**
     * Format tanggal dan waktu DD-MM-YYYY HH:mm.
     */
    public static function dateTime(?CarbonInterface $dateTime): string
    {
        if (! $dateTime) {
            return '-';
        }

        return $dateTime->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d-m-Y H:i');
    }
}
