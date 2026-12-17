<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Services\ReportService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;

class MonthlyIncomeExpenseChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Pemasukan & Pengeluaran Bulanan';

    protected ?string $description = 'Perbandingan arus kas masuk aktual dan pengeluaran sepanjang tahun berjalan.';

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Bendahara->value,
            UserRole::KepalaMadrasah->value,
        ]);
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $year = filled($this->pageFilters['end_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['end_date'])->year
            : now()->year;

        $series = app(ReportService::class)->getMonthlyIncomeExpenseSeries($year);

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan (Rp)',
                    'data' => $series['income'],
                    'backgroundColor' => '#16A34A',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Pengeluaran (Rp)',
                    'data' => $series['expense'],
                    'backgroundColor' => '#DC2626',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $series['labels'],
        ];
    }
}
