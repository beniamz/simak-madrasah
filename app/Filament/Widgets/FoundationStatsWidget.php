<?php

namespace App\Filament\Widgets;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FoundationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Ringkasan Data Master & Sistem';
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
        $activeUsers = User::query()->where('is_active', true)->count();
        $todayAuditCount = AuditLog::query()->whereDate('created_at', today())->count();
        $schoolSetting = SchoolSetting::current();

        return [
            Stat::make('Total Siswa Aktif', (string) $activeStudents)
                ->description("Dari {$totalStudents} total data siswa")
                ->descriptionIcon(Lucide::GraduationCap)
                ->color('success'),

            Stat::make('Kelas & Wali Aktif', "{$activeClasses} Kelas")
                ->description("{$parentsCount} data orang tua/wali aktif")
                ->descriptionIcon(Lucide::Users)
                ->color('info'),

            Stat::make('Tahun Ajaran Aktif', $activeYear?->name ?? 'Belum Diatur')
                ->description($schoolSetting?->school_name ?: 'SIMAK MADRASAH')
                ->descriptionIcon(Lucide::CalendarRange)
                ->color($activeYear ? 'primary' : 'warning'),

            Stat::make('Pengguna & Audit Hari Ini', "{$activeUsers} Akun")
                ->description("{$todayAuditCount} aktivitas tercatat hari ini")
                ->descriptionIcon(Lucide::Activity)
                ->color('gray'),
        ];
    }
}
