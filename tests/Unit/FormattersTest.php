<?php

namespace Tests\Unit;

use App\Support\Formatters;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class FormattersTest extends TestCase
{
    public function test_rupiah_formatting(): void
    {
        $this->assertSame('Rp0', Formatters::rupiah(0));
        $this->assertSame('Rp250.000', Formatters::rupiah(250000));
        $this->assertSame('Rp1.000.000,00', Formatters::rupiah('1000000.00', true));
    }

    public function test_date_formatting_uses_dd_mm_yyyy_asia_jakarta(): void
    {
        $date = CarbonImmutable::parse('2026-12-17 18:30:00', 'UTC');

        $this->assertSame('18-12-2026', Formatters::date($date));
        $this->assertSame('18-12-2026 01:30', Formatters::dateTime($date));
        $this->assertSame('-', Formatters::date(null));
    }
}
