<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\SystemSetting;
use App\Support\Formatters;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class UpcomingDueInvoicesWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;
        $reminderDays = max(1, (int) SystemSetting::getValue('notification', 'due_reminder_days', 7));

        return $table
            ->query(
                Invoice::query()
                    ->with(['student', 'schoolClass'])
                    ->unsettled()
                    ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->whereDate('due_date', '>=', today())
                    ->whereDate('due_date', '<=', today()->addDays($reminderDays))
                    ->orderBy('due_date')
                    ->limit(8),
            )
            ->heading('Tagihan Mendekati Jatuh Tempo')
            ->description("Tagihan aktif dengan jatuh tempo dalam {$reminderDays} hari ke depan.")
            ->emptyStateHeading('Tidak ada tagihan mendekati jatuh tempo')
            ->paginated(false)
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Tagihan'),
                TextColumn::make('student.full_name')
                    ->label('Siswa'),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('remaining_amount')
                    ->label('Sisa Tagihan')
                    ->alignRight()
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
            ]);
    }
}
