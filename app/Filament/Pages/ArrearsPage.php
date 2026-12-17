<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ArrearsPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Tunggakan Siswa';

    protected static ?string $title = 'Monitoring Tunggakan Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::AlertCircle;

    protected static ?int $navigationSort = 10;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', Invoice::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Invoice::query()
                    ->unsettled()
                    ->with(['student', 'schoolClass', 'academicYear', 'items.paymentType']),
            )
            ->emptyStateHeading('Tidak ada tunggakan aktif')
            ->emptyStateDescription('Seluruh tagihan siswa pada filter ini sudah lunas atau belum ada tagihan terbit.')
            ->columns([
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('student.full_name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('schoolClass.name')
                    ->label('Kelas')
                    ->default('-'),
                TextColumn::make('items_summary')
                    ->label('Jenis Pembayaran')
                    ->state(fn (Invoice $record): string => $record->items->pluck('item_name')->unique()->implode(', '))
                    ->wrap(),
                TextColumn::make('period_summary')
                    ->label('Periode')
                    ->state(fn (Invoice $record): string => $record->items->pluck('period_label')->filter()->unique()->implode(', ') ?: ($record->academicYear?->name ?? '-')),
                TextColumn::make('total_amount')
                    ->label('Total Tagihan')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('paid_amount')
                    ->label('Total Dibayar')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('remaining_amount')
                    ->label('Sisa Tunggakan')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->color('danger')
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                TextColumn::make('overdue_days')
                    ->label('Keterlambatan')
                    ->state(fn (Invoice $record): string => $record->isOverdue() ? $record->daysOverdue().' hari' : 'Belum Jatuh Tempo')
                    ->badge()
                    ->color(fn (Invoice $record): string => $record->isOverdue() ? 'danger' : 'gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Invoice $record): string => $record->effectiveStatus()->label())
                    ->color(fn (Invoice $record): string => $record->effectiveStatus()->color()),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray()),
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(fn (): array => SchoolClass::query()->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray()),
                SelectFilter::make('payment_type_id')
                    ->label('Jenis Pembayaran')
                    ->options(fn (): array => PaymentType::query()->orderBy('name')->pluck('name', 'id')->toArray())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas('items', fn (Builder $q) => $q->where('payment_type_id', $data['value']));
                    }),
                TernaryFilter::make('overdue_only')
                    ->label('Jatuh Tempo')
                    ->trueLabel('Sudah Melewati Jatuh Tempo')
                    ->falseLabel('Belum Jatuh Tempo')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereDate('due_date', '<', today()),
                        false: fn (Builder $query): Builder => $query->whereDate('due_date', '>=', today()),
                    ),
            ])
            ->defaultSort('due_date');
    }

    public function content(Schema $schema): Schema
    {
        $totalArrears = (float) Invoice::query()->unsettled()->sum('remaining_amount');
        $arrearsStudentCount = (int) Invoice::query()->unsettled()->distinct('student_id')->count('student_id');
        $overdueAmount = (float) Invoice::query()->unsettled()->whereDate('due_date', '<', today())->sum('remaining_amount');
        $unpaidCount = (int) Invoice::query()->unsettled()->where('status', InvoiceStatus::Unpaid->value)->count();

        return $schema->components([
            Section::make('Rekap Tunggakan Aktual Madrasah')
                ->description('Dihitung secara langsung dari sisa tagihan aktual yang belum dilunasi.')
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
                ->schema([
                    Stat::make('Total Tunggakan', Formatters::rupiah($totalArrears))
                        ->description('Akumulasi sisa tagihan aktif')
                        ->color('danger'),
                    Stat::make('Siswa Menunggak', (string) $arrearsStudentCount)
                        ->description('Jumlah siswa dengan sisa > Rp0')
                        ->color('warning'),
                    Stat::make('Sudah Jatuh Tempo', Formatters::rupiah($overdueAmount))
                        ->description('Melewati tanggal jatuh tempo')
                        ->color('danger'),
                    Stat::make('Tagihan Belum Dibayar', (string) $unpaidCount)
                        ->description('Belum ada pembayaran masuk')
                        ->color('gray'),
                ]),

            EmbeddedTable::make(),
        ]);
    }
}
