<?php

namespace App\Filament\Pages\Reports;

use App\Models\CashAccount;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

class CashFlowReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Arus Kas';

    protected static ?string $title = 'Laporan Arus Kas & Saldo Akun';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ArrowLeftRight;

    protected static ?int $navigationSort = 8;

    protected function reportType(): string
    {
        return 'cash-flow';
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
                ->placeholder('Semua Akun Aktif')
                ->live(),
        ];
    }
}
