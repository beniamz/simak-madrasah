<?php

namespace App\Filament\Widgets;

use App\Services\ReportService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class PaymentsByTypeChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 5;

    protected ?string $heading = 'Pembayaran Berdasarkan Jenis';

    protected ?string $description = 'Komposisi realisasi pembayaran berdasarkan jenis tagihan.';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;
        $start = filled($this->pageFilters['start_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['start_date'])
            : null;
        $end = filled($this->pageFilters['end_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['end_date'])
            : null;

        $series = app(ReportService::class)->getPaymentsByTypeSeries($academicYearId, $start, $end);

        if ($series['labels'] === []) {
            return [
                'datasets' => [
                    [
                        'label' => 'Belum ada pembayaran',
                        'data' => [1],
                        'backgroundColor' => ['#E2E8F0'],
                    ],
                ],
                'labels' => ['Belum ada data pembayaran'],
            ];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Terbayar (Rp)',
                    'data' => $series['totals'],
                    'backgroundColor' => [
                        '#17365D',
                        '#2563EB',
                        '#16A34A',
                        '#F59E0B',
                        '#0EA5E9',
                        '#8B5CF6',
                    ],
                ],
            ],
            'labels' => $series['labels'],
        ];
    }
}
