<?php

namespace App\Filament\Pages\Reports;

use App\Models\AcademicYear;
use App\Models\PaymentCategory;
use App\Models\PaymentType;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

class PaymentTypeReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Pembayaran per Jenis';

    protected static ?string $title = 'Laporan Pembayaran per Jenis';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Tags;

    protected static ?int $navigationSort = 4;

    protected function reportType(): string
    {
        return 'payment-types';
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
            Select::make('payment_category_id')
                ->label('Kategori Pembayaran')
                ->options(fn (): array => PaymentCategory::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Kategori')
                ->live(),
            Select::make('payment_type_id')
                ->label('Jenis Pembayaran')
                ->options(fn (): array => PaymentType::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Jenis')
                ->live(),
            DatePicker::make('start_date')
                ->label('Dari Tanggal Tagihan')
                ->displayFormat('d-m-Y')
                ->live(),
        ];
    }
}
