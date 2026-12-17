<?php

namespace App\Filament\Widgets;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FoundationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Ringkasan Utama Madrasah';
    }

    protected function getDescription(): ?string
    {
        return 'Statistik aktual langsung dari database SIMAK MADRASAH.';
    }

    protected function getStats(): array
    {
        $activeStudents = Student::query()->where('status', StudentStatus::Active->value)->count();
        $totalStudents = Student::query()->count();
        $activeClasses = SchoolClass::query()->where('is_active', true)->count();
        $parentsCount = ParentProfile::query()->where('is_active', true)->count();
        $activeYear = AcademicYear::active();
        $totalArrears = (float) Invoice::query()->unsettled()->sum('remaining_amount');
        $arrearsCount = Invoice::query()->unsettled()->count();
        $schoolSetting = SchoolSetting::current();

        return [
            Stat::make('Total Siswa Aktif', (string) $activeStudents)
                ->description("Dari {$totalStudents} siswa • {$activeClasses} kelas • {$parentsCount} wali")
                ->descriptionIcon(Lucide::GraduationCap)
                ->color('success'),

            Stat::make('Total Tunggakan Aktif', Formatters::rupiah($totalArrears))
                ->description("{$arrearsCount} tagihan belum lunas")
                ->descriptionIcon(Lucide::AlertCircle)
                ->color($totalArrears > 0 ? 'danger' : 'success'),

            Stat::make('Tahun Ajaran Aktif', $activeYear?->name ?? 'Belum Diatur')
                ->description($schoolSetting?->school_name ?: 'SIMAK MADRASAH')
                ->descriptionIcon(Lucide::CalendarRange)
                ->color($activeYear ? 'primary' : 'warning'),
        ];
    }
}
