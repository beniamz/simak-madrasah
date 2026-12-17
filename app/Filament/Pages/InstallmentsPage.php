<?php

namespace App\Filament\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\InvoiceResource;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class InstallmentsPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Cicilan Siswa';

    protected static ?string $title = 'Monitoring Cicilan Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Layers;

    protected static ?int $navigationSort = 9;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', Payment::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Invoice::query()
                    ->where('status', '!=', InvoiceStatus::Cancelled->value)
                    ->where(function (Builder $query): void {
                        $query->where('status', InvoiceStatus::Partial->value)
                            ->orWhereHas('items', fn (Builder $q) => $q->where('allow_installment', true));
                    })
                    ->with(['student', 'schoolClass', 'academicYear', 'allocations.payment']),
            )
            ->emptyStateHeading('Belum ada tagihan cicilan')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Tagihan')
                    ->searchable(),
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
                TextColumn::make('title')
                    ->label('Kewajiban')
                    ->wrap(),
                TextColumn::make('total_amount')
                    ->label('Total Tagihan')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('paid_amount')
                    ->label('Total Dibayar')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->color('success'),
                TextColumn::make('remaining_amount')
                    ->label('Sisa Cicilan')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->color('warning'),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (Invoice $record): string => $record->paymentProgressPercent().'%')
                    ->badge()
                    ->color(fn (Invoice $record): string => $record->paymentProgressPercent() >= 100 ? 'success' : 'info'),
                TextColumn::make('installment_count')
                    ->label('Jumlah Cicilan')
                    ->state(fn (Invoice $record): string => $record->allocations->where('reversed_amount', 0)->count().'x transaksi'),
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
            ])
            ->recordActions([
                Action::make('viewInvoice')
                    ->label('Detail Tagihan')
                    ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
