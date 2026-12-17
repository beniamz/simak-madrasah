<?php

namespace App\Filament\Pages\Reports;

use App\Enums\CashSourceType;
use App\Models\CashAccount;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

class IncomeReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Pemasukan';

    protected static ?string $title = 'Laporan Pemasukan Madrasah';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::TrendingUp;

    protected static ?int $navigationSort = 6;

    protected function reportType(): string
    {
        return 'income';
    }

    protected function defaultFilters(): array
    {
        return [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ];
    }

    protected function filterComponents(): array
    {
        return [
            DatePicker::make('start_date')
                ->label('Dari Tanggal')
                ->displayFormat('d-m-Y')
                ->live()
                ->required(),
            DatePicker::make('end_date')
                ->label('Sampai Tanggal')
                ->displayFormat('d-m-Y')
                ->live()
                ->required(),
            Select::make('cash_account_id')
                ->label('Akun Kas / Bank')
                ->options(fn (): array => CashAccount::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Akun Kas')
                ->live(),
            Select::make('source_type')
                ->label('Sumber Pemasukan')
                ->options([
                    CashSourceType::StudentPayment->value => 'Pembayaran Siswa',
                    CashSourceType::OtherIncome->value => 'Pendapatan Lain / Donasi',
                ])
                ->placeholder('Semua Sumber Pemasukan')
                ->live(),
        ];
    }
}
