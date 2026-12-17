<?php

namespace App\Filament\Pages\Reports;

use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;

class ExpenseReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Pengeluaran';

    protected static ?string $title = 'Laporan Pengeluaran Madrasah';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::TrendingDown;

    protected static ?int $navigationSort = 7;

    protected function reportType(): string
    {
        return 'expenses';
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
            Select::make('expense_category_id')
                ->label('Kategori Pengeluaran')
                ->options(fn (): array => ExpenseCategory::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Kategori')
                ->live(),
            Select::make('cash_account_id')
                ->label('Akun Kas Pembayar')
                ->options(fn (): array => CashAccount::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Akun Kas')
                ->live(),
        ];
    }
}
