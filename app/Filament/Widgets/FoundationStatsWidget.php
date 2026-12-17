<?php

namespace App\Filament\Widgets;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\CashService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FoundationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Ringkasan Keuangan & Administrasi Madrasah';
    }

    protected function getDescription(): ?string
    {
        return 'Statistik aktual langsung dari database SIMAK MADRASAH.';
    }

    protected function getStats(): array
    {
        $activeStudents = Student::query()->where('status', StudentStatus::Active->value)->count();
        $todayTransactions = Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->whereDate('payment_date', today())
            ->count();
        $todayIncome = (float) Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->whereDate('payment_date', today())
            ->sum('total_amount');
        $monthIncome = (float) Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->sum('total_amount');
        $monthExpense = (float) Expense::query()
            ->where('status', ExpenseStatus::Posted->value)
            ->whereYear('expense_date', now()->year)
            ->whereMonth('expense_date', now()->month)
            ->sum('amount');
        $totalArrears = (float) Invoice::query()->unsettled()->sum('remaining_amount');
        $arrearsCount = Invoice::query()->unsettled()->count();
        $cashBalance = (float) app(CashService::class)->getTotalCashBalance();

        return [
            Stat::make('Total Siswa Aktif', (string) $activeStudents)
                ->description("{$todayTransactions} transaksi hari ini")
                ->descriptionIcon(Lucide::GraduationCap)
                ->color('primary'),

            Stat::make('Pemasukan Hari Ini', Formatters::rupiah($todayIncome))
                ->description('Bulan ini: '.Formatters::rupiah($monthIncome))
                ->descriptionIcon(Lucide::TrendingUp)
                ->color('success'),

            Stat::make('Pengeluaran Bulan Ini', Formatters::rupiah($monthExpense))
                ->description('Total tunggakan: '.Formatters::rupiah($totalArrears)." ({$arrearsCount} tagihan)")
                ->descriptionIcon(Lucide::TrendingDown)
                ->color('warning'),

            Stat::make('Saldo Kas Keseluruhan', Formatters::rupiah($cashBalance))
                ->description('Total saldo kas tunai & rekening bank')
                ->descriptionIcon(Lucide::Wallet)
                ->color('info'),
        ];
    }
}
