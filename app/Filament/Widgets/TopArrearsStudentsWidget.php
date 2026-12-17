<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Support\Formatters;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class TopArrearsStudentsWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $academicYearId = filled($this->pageFilters['academic_year_id'] ?? null)
            ? (int) $this->pageFilters['academic_year_id']
            : null;

        return $table
            ->query(
                Invoice::query()
                    ->with(['student', 'schoolClass'])
                    ->unsettled()
                    ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->orderByDesc('remaining_amount')
                    ->limit(8),
            )
            ->heading('Tagihan dengan Tunggakan Tertinggi')
            ->description('Daftar tagihan aktif dengan sisa tunggakan paling besar.')
            ->emptyStateHeading('Tidak ada tunggakan aktif')
            ->paginated(false)
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Tagihan'),
                TextColumn::make('student.full_name')
                    ->label('Siswa'),
                TextColumn::make('schoolClass.name')
                    ->label('Kelas')
                    ->default('-'),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('remaining_amount')
                    ->label('Sisa Tunggakan')
                    ->alignRight()
                    ->color('danger')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
            ]);
    }
}
