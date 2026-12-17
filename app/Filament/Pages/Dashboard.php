<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\ArrearsByClassChart;
use App\Filament\Widgets\FoundationStatsWidget;
use App\Filament\Widgets\MonthlyIncomeExpenseChart;
use App\Filament\Widgets\PaymentsByTypeChart;
use App\Filament\Widgets\PaymentTrendChart;
use App\Filament\Widgets\RecentAuditLogsWidget;
use App\Filament\Widgets\RecentPaymentsWidget;
use App\Filament\Widgets\TopArrearsStudentsWidget;
use App\Filament\Widgets\UpcomingDueInvoicesWidget;
use App\Models\AcademicYear;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'Dashboard Utama';

    protected static ?string $title = 'Dashboard Utama';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::LayoutDashboard;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Ringkasan sistem informasi administrasi dan keuangan madrasah.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Filter Periode & Tahun Ajaran')
                    ->columns(['default' => 1, 'md' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                            ->default(fn (): ?int => AcademicYear::active()?->getKey())
                            ->placeholder('Semua Tahun Ajaran')
                            ->live(),
                        DatePicker::make('start_date')
                            ->label('Dari Tanggal')
                            ->displayFormat('d-m-Y')
                            ->default(now()->startOfMonth()->toDateString())
                            ->live(),
                        DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->displayFormat('d-m-Y')
                            ->default(now()->toDateString())
                            ->live(),
                    ]),
            ]);
    }

    public function getWidgets(): array
    {
        return [
            FoundationStatsWidget::class,
            MonthlyIncomeExpenseChart::class,
            PaymentTrendChart::class,
            ArrearsByClassChart::class,
            PaymentsByTypeChart::class,
            RecentPaymentsWidget::class,
            TopArrearsStudentsWidget::class,
            UpcomingDueInvoicesWidget::class,
            RecentAuditLogsWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'md' => 2,
        ];
    }
}
