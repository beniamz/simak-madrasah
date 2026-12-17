<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\ArrearsByClassChart;
use App\Filament\Widgets\FoundationStatsWidget;
use App\Filament\Widgets\MonthlyIncomeExpenseChart;
use App\Filament\Widgets\PaymentsByTypeChart;
use App\Filament\Widgets\PaymentTrendChart;
use App\Filament\Widgets\RecentAuditLogsWidget;
use App\Filament\Widgets\RecentPaymentsWidget;
use App\Filament\Widgets\TopArrearsStudentsWidget;
use App\Filament\Widgets\UpcomingDueInvoicesWidget;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\SchoolSetting;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filafly\Icons\Lucide\LucideIcons;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(function (): string {
                try {
                    if (Schema::hasTable('school_settings')) {
                        return SchoolSetting::current()?->school_name ?: 'SIMAK MADRASAH';
                    }
                } catch (\Throwable) {
                    // Fallback aman saat proses migrasi awal atau CLI sebelum DB siap.
                }

                return 'SIMAK MADRASAH';
            })
            ->brandLogo(function (): ?string {
                try {
                    if (Schema::hasTable('school_settings')) {
                        return SchoolSetting::current()?->logoUrl();
                    }
                } catch (\Throwable) {
                    return null;
                }

                return null;
            })
            ->brandLogoHeight('2.25rem')
            ->colors([
                'primary' => Color::hex('#17365D'),
                'info' => Color::hex('#2563EB'),
                'success' => Color::hex('#16A34A'),
                'warning' => Color::hex('#F59E0B'),
                'danger' => Color::hex('#DC2626'),
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Data Master')
                    ->collapsed(false),
                NavigationGroup::make('Pembayaran')
                    ->collapsed(false),
                NavigationGroup::make('Keuangan')
                    ->collapsed(false),
                NavigationGroup::make('Laporan')
                    ->collapsed(true),
                NavigationGroup::make('Pengaturan')
                    ->collapsed(true),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FoundationStatsWidget::class,
                MonthlyIncomeExpenseChart::class,
                PaymentTrendChart::class,
                ArrearsByClassChart::class,
                PaymentsByTypeChart::class,
                RecentPaymentsWidget::class,
                TopArrearsStudentsWidget::class,
                UpcomingDueInvoicesWidget::class,
                RecentAuditLogsWidget::class,
            ])
            ->plugins([
                LucideIcons::make(),
                FilamentShieldPlugin::make()
                    ->navigationGroup('Data Master')
                    ->navigationLabel('Role dan Permission')
                    ->modelLabel('Role')
                    ->pluralModelLabel('Role dan Permission')
                    ->navigationIcon(Lucide::ShieldCheck)
                    ->activeNavigationIcon(Lucide::ShieldCheck)
                    ->navigationSort(7),
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureUserIsActive::class,
            ]);
    }
}
