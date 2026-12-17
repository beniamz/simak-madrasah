<?php

namespace App\Filament\Widgets;

use App\Models\AuditLog;
use App\Models\SchoolSetting;
use App\Models\User;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Spatie\Permission\Models\Role;

class FoundationStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Status Fondasi Sistem';
    }

    protected function getDescription(): ?string
    {
        return 'Statistik aktual dari database untuk modul yang telah aktif pada Phase 1.';
    }

    protected function getStats(): array
    {
        $activeUsers = User::query()->where('is_active', true)->count();
        $totalUsers = User::query()->count();
        $rolesCount = Role::query()->count();
        $todayAuditCount = AuditLog::query()->whereDate('created_at', today())->count();
        $schoolSetting = SchoolSetting::current();

        return [
            Stat::make('Pengguna Aktif', (string) $activeUsers)
                ->description("Dari total {$totalUsers} akun terdaftar")
                ->descriptionIcon(Lucide::Users)
                ->color('success'),

            Stat::make('Role & Otorisasi', (string) $rolesCount)
                ->description('Role aktif berbasis Spatie Permission')
                ->descriptionIcon(Lucide::ShieldCheck)
                ->color('info'),

            Stat::make('Aktivitas Audit Hari Ini', (string) $todayAuditCount)
                ->description('Tercatat otomatis di audit_logs')
                ->descriptionIcon(Lucide::Activity)
                ->color('primary'),

            Stat::make('Identitas Madrasah', $schoolSetting?->school_name ?: 'Belum Diatur')
                ->description($schoolSetting?->nsm ? "NSM: {$schoolSetting->nsm}" : 'Lengkapi profil madrasah di Pengaturan')
                ->descriptionIcon(Lucide::School)
                ->color($schoolSetting ? 'success' : 'warning'),
        ];
    }
}
