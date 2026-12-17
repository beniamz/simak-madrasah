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
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FoundationStatsWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Ringkasan Keuangan & Administrasi Madrasah';
    }

    protected function getDescription(): ?string
    {
        return 'Statistik aktual langsung dari database SIMAK MADRASAH sesuai filter aktif.';
    }

    protected function getStats(): array
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;
        $startDate = filled($this->pageFilters['start_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['start_date'])
            : now()->startOfMonth();
        $endDate = filled($this->pageFilters['end_date'] ?? null)
            ? Carbon::parse((string) $this->pageFilters['end_date'])
            : now();

        $activeStudents = Student::query()->where('status', StudentStatus::Active->value)->count();
        $todayTransactions = Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->whereDate('payment_date', today())
            ->count();
        $todayIncome = (float) Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->whereDate('payment_date', today())
            ->selectRaw('COALESCE(SUM(total_amount - refunded_amount), 0) as total')
            ->value('total');
        $periodIncome = (float) Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->whereDate('payment_date', '>=', $startDate->toDateString())
            ->whereDate('payment_date', '<=', $endDate->toDateString())
            ->selectRaw('COALESCE(SUM(total_amount - refunded_amount), 0) as total')
            ->value('total');
        $periodExpense = (float) Expense::query()
            ->where('status', ExpenseStatus::Posted->value)
            ->whereDate('expense_date', '>=', $startDate->toDateString())
            ->whereDate('expense_date', '<=', $endDate->toDateString())
            ->sum('amount');
        $totalArrears = (float) Invoice::query()
            ->unsettled()
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->sum('remaining_amount');
        $arrearsCount = Invoice::query()
            ->unsettled()
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->count();
        $cashBalance = (float) app(CashService::class)->getTotalCashBalance();

        return [
            Stat::make('Total Siswa Aktif', (string) $activeStudents)
                ->description("{$todayTransactions} transaksi hari ini")
                ->descriptionIcon(Lucide::GraduationCap)
                ->color('primary'),

            Stat::make('Pemasukan Hari Ini', Formatters::rupiah($todayIncome))
                ->description('Periode terpilih: '.Formatters::rupiah($periodIncome))
                ->descriptionIcon(Lucide::TrendingUp)
                ->color('success'),

            Stat::make('Pengeluaran Periode', Formatters::rupiah($periodExpense))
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
