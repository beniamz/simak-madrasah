<?php

namespace App\Filament\Pages\Reports;

use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\Select;

class AnnualReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Tahunan';

    protected static ?string $title = 'Laporan Keuangan Tahunan';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::CalendarRange;

    protected static ?int $navigationSort = 9;

    protected function reportType(): string
    {
        return 'annual';
    }

    protected function defaultFilters(): array
    {
        return [
            'year' => (int) now()->year,
        ];
    }

    protected function filterComponents(): array
    {
        $currentYear = (int) now()->year;
        $years = [];
        for ($y = $currentYear + 1; $y >= $currentYear - 5; $y--) {
            $years[$y] = (string) $y;
        }

        return [
            Select::make('year')
                ->label('Tahun Kalender')
                ->options($years)
                ->live()
                ->required(),
        ];
    }
}
