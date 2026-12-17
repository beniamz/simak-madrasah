<?php

namespace App\Filament\Widgets;

use App\Services\ReportService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class PaymentTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Tren Pembayaran Siswa Harian';

    protected ?string $description = 'Grafik penerimaan pembayaran siswa harian pada rentang tanggal filter.';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;
        $start = filled($this->pageFilters['start_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['start_date'])
            : now()->subDays(13);
        $end = filled($this->pageFilters['end_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['end_date'])
            : now();

        $series = app(ReportService::class)->getPaymentTrendSeries($start, $end, $academicYearId);

        return [
            'datasets' => [
                [
                    'label' => 'Pembayaran Masuk (Rp)',
                    'data' => $series['totals'],
                    'borderColor' => '#2563EB',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.12)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $series['labels'],
        ];
    }
}
