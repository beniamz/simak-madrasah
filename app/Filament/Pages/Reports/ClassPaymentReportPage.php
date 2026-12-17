<?php

namespace App\Filament\Pages\Reports;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

class ClassPaymentReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Pembayaran per Kelas';

    protected static ?string $title = 'Laporan Pembayaran per Kelas';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::School;

    protected static ?int $navigationSort = 3;

    protected function reportType(): string
    {
        return 'class-payments';
    }

    protected function defaultFilters(): array
    {
        return [
            'academic_year_id' => AcademicYear::active()?->getKey(),
        ];
    }

    protected function filterComponents(): array
    {
        return [
            Select::make('academic_year_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Tahun Ajaran')
                ->live(),
            Select::make('class_id')
                ->label('Kelas')
                ->options(fn (): array => SchoolClass::query()->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Kelas')
                ->live(),
            DatePicker::make('start_date')
                ->label('Tanggal Tagihan Dari')
                ->displayFormat('d-m-Y')
                ->live(),
            DatePicker::make('end_date')
                ->label('Tanggal Tagihan Sampai')
                ->displayFormat('d-m-Y')
                ->live(),
        ];
    }
}
