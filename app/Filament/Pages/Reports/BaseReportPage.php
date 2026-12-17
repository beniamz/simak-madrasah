<?php

namespace App\Filament\Pages\Reports;

use App\Enums\UserRole;
use App\Services\ReportService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * @property-read Schema $form
 */
abstract class BaseReportPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected string $view = 'filament.pages.reports.report-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    abstract protected function reportType(): string;

    /**
     * @return array<int, mixed>
     */
    abstract protected function filterComponents(): array;

    /**
     * @return array<string, mixed>
     */
    protected function defaultFilters(): array
    {
        return [];
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->can('ViewAny:Report')
            || $user->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function mount(): void
    {
        $this->form->fill($this->defaultFilters());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Filter Laporan')
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema($this->filterComponents()),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportProperty(): array
    {
        return app(ReportService::class)->buildByType($this->reportType(), $this->cleanedFilters());
    }

    public function content(Schema $schema): Schema
    {
        $report = $this->report;
        $stats = [];

        foreach ($report['summary'] ?? [] as $item) {
            $stats[] = Stat::make((string) $item['label'], (string) $item['value'])
                ->color((string) ($item['color'] ?? 'primary'));
        }

        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
            Section::make('Ringkasan Laporan')
                ->description($report['period_label'] ?? null)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
                ->schema($stats),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printReport')
                ->label('Cetak Langsung')
                ->icon(Lucide::Printer)
                ->color('gray')
                ->url(fn (): string => route('admin.reports.print', array_merge(['type' => $this->reportType()], $this->cleanedFilters())), shouldOpenInNewTab: true),
            Action::make('downloadPdf')
                ->label('Unduh PDF')
                ->icon(Lucide::FileText)
                ->color('info')
                ->url(fn (): string => route('admin.reports.pdf', array_merge(['type' => $this->reportType()], $this->cleanedFilters())), shouldOpenInNewTab: true),
            Action::make('downloadExcel')
                ->label('Ekspor Excel')
                ->icon(Lucide::FileSpreadsheet)
                ->color('success')
                ->url(fn (): string => route('admin.reports.excel', array_merge(['type' => $this->reportType()], $this->cleanedFilters())), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function cleanedFilters(): array
    {
        return collect($this->data ?? [])
            ->filter(fn ($value): bool => $value !== null && $value !== '')
            ->all();
    }

    public function formatCell(mixed $value, string $format): string
    {
        if ($format === 'currency' && is_numeric($value)) {
            return Formatters::rupiah($value);
        }

        return (string) ($value ?? '-');
    }
}
