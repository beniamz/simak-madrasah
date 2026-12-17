<?php

namespace App\Filament\Widgets;

use App\Services\ReportService;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ArrearsByClassChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Tunggakan Berdasarkan Kelas';

    protected ?string $description = 'Akumulasi sisa tagihan aktif per kelas sesuai tahun ajaran terpilih.';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;

        $series = app(ReportService::class)->getArrearsByClassSeries($academicYearId);

        return [
            'datasets' => [
                [
                    'label' => 'Sisa Tunggakan (Rp)',
                    'data' => $series['totals'],
                    'backgroundColor' => '#F59E0B',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $series['labels'],
        ];
    }
}
