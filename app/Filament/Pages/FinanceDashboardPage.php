<?php

namespace App\Filament\Pages;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\ExpenseStatus;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Expense;
use App\Services\CashService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class FinanceDashboardPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Dashboard Keuangan';

    protected static ?string $title = 'Dashboard Keuangan Madrasah';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::PieChart;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', CashTransaction::class) ?? false;
    }

    public function content(Schema $schema): Schema
    {
        $cashService = app(CashService::class);
        $totalBalance = $cashService->getTotalCashBalance();

        $monthIn = (float) CashTransaction::query()
            ->where('status', 'posted')
            ->where('direction', CashDirection::In->value)
            ->whereYear('transaction_date', now()->year)
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');

        $monthExpense = (float) Expense::query()
            ->where('status', ExpenseStatus::Posted->value)
            ->whereYear('expense_date', now()->year)
            ->whereMonth('expense_date', now()->month)
            ->sum('amount');

        $monthRefund = (float) CashTransaction::query()
            ->where('status', 'posted')
            ->where('source_type', CashSourceType::Refund->value)
            ->whereYear('transaction_date', now()->year)
            ->whereMonth('transaction_date', now()->month)
            ->sum('amount');

        $accountStats = CashAccount::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (CashAccount $acc): Stat => Stat::make($acc->name, Formatters::rupiah($acc->currentBalance()))
                ->description("{$acc->account_type?->label()} ({$acc->code})")
                ->color('info'))
            ->all();

        return $schema->components([
            Section::make('Ringkasan Arus Kas Bulan Ini')
                ->description('Menggunakan saldo aktual yang benar-benar diterima dan dikeluarkan (bukan nilai tagihan belum bayar).')
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
                ->schema([
                    Stat::make('Total Saldo Seluruh Kas', Formatters::rupiah($totalBalance))
                        ->description('Saldo Awal + Masuk - Keluar - Refund')
                        ->color('primary'),
                    Stat::make('Total Kas Masuk (Bulan Ini)', Formatters::rupiah($monthIn))
                        ->description('Pembayaran siswa & pemasukan lain')
                        ->color('success'),
                    Stat::make('Total Pengeluaran (Bulan Ini)', Formatters::rupiah($monthExpense))
                        ->description('Pengeluaran operasional sah')
                        ->color('danger'),
                    Stat::make('Pengembalian Dana (Bulan Ini)', Formatters::rupiah($monthRefund))
                        ->description('Total refund tercatat')
                        ->color('warning'),
                ]),

            Section::make('Saldo per Akun Kas & Rekening Bank')
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 3])
                ->schema($accountStats !== [] ? $accountStats : [
                    Stat::make('Akun Kas', 'Belum Ada')->description('Tambahkan akun kas di menu Akun Kas dan Bank'),
                ]),
        ]);
    }
}
