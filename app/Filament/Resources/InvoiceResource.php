<?php

namespace App\Filament\Resources;

use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Filament\Resources\InvoiceResource\Pages;
use App\Filament\Support\BillingGuideCard;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\TariffCalculatorService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Daftar Tagihan';

    protected static ?string $modelLabel = 'Tagihan';

    protected static ?string $pluralModelLabel = 'Daftar Tagihan';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::FileText;

    protected static ?int $navigationSort = 6;

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            BillingGuideCard::make('invoices')
                ->visibleOn('create'),
            Section::make('Informasi Tagihan Manual')
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label('Siswa')
                        ->options(fn (): array => Student::query()
                            ->where('status', StudentStatus::Active->value)
                            ->orderBy('full_name')
                            ->get()
                            ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->nis} — {$s->full_name}"])
                            ->toArray())
                        ->searchable()
                        ->reactive()
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->reactive()
                        ->required(),
                    TextInput::make('title')
                        ->label('Judul Tagihan')
                        ->placeholder('Tagihan Uang Buku / Tagihan Khusus')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    DatePicker::make('issue_date')
                        ->label('Tanggal Tagihan')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    DatePicker::make('due_date')
                        ->label('Tanggal Jatuh Tempo')
                        ->displayFormat('d-m-Y')
                        ->default(now()->addDays(14))
                        ->afterOrEqual('issue_date')
                        ->required(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Rincian Item Kewajiban Pembayaran')
                ->schema([
                    Repeater::make('items')
                        ->label('Daftar Item')
                        ->minItems(1)
                        ->columns(3)
                        ->schema([
                            Select::make('payment_type_id')
                                ->label('Jenis Pembayaran')
                                ->options(fn (): array => PaymentType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray())
                                ->reactive()
                                ->afterStateUpdated(function ($state, callable $set, callable $get): void {
                                    $studentId = $get('../../student_id');
                                    $yearId = $get('../../academic_year_id');
                                    if (! $state || ! $studentId || ! $yearId) {
                                        return;
                                    }

                                    $student = Student::query()->find($studentId);
                                    if (! $student) {
                                        return;
                                    }

                                    $resolved = app(TariffCalculatorService::class)->resolveForStudent($student, (int) $state, (int) $yearId);
                                    $type = PaymentType::query()->find($state);
                                    $set('item_name', $type?->name ?? '');
                                    if ($resolved['rule']) {
                                        $set('payment_rule_id', $resolved['rule']->getKey());
                                        $set('original_amount', $resolved['original_amount']);
                                        $set('discount_amount', $resolved['discount_amount']);
                                        $set('allow_installment', $resolved['rule']->allow_installment);
                                        $set('min_installment_amount', $resolved['rule']->min_installment_amount);
                                    }
                                })
                                ->required(),
                            TextInput::make('item_name')
                                ->label('Nama Item')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('period_label')
                                ->label('Periode (Opsional)')
                                ->placeholder('Contoh: Semester Ganjil')
                                ->maxLength(100),
                            TextInput::make('original_amount')
                                ->label('Nominal Awal (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->minValue(0)
                                ->required(),
                            TextInput::make('discount_amount')
                                ->label('Diskon (Rp)')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0),
                            Toggle::make('allow_installment')
                                ->label('Boleh Dicicil')
                                ->inline(false),
                        ])
                        ->addActionLabel('Tambah Item Pembayaran'),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Tagihan')
                ->columns(3)
                ->schema([
                    TextEntry::make('invoice_number')->label('Nomor Tagihan')->badge()->color('primary'),
                    TextEntry::make('student.nis')->label('NIS'),
                    TextEntry::make('student.full_name')->label('Nama Siswa'),
                    TextEntry::make('schoolClass.name')->label('Kelas')->default('-'),
                    TextEntry::make('academicYear.name')->label('Tahun Ajaran'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (Invoice $record): string => $record->effectiveStatus()->label())
                        ->color(fn (Invoice $record): string => $record->effectiveStatus()->color()),
                    TextEntry::make('title')->label('Judul')->columnSpan(2),
                    TextEntry::make('issue_date')
                        ->label('Tanggal Tagihan')
                        ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('due_date')
                        ->label('Jatuh Tempo')
                        ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('subtotal')
                        ->label('Nominal Awal')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('discount_amount')
                        ->label('Diskon')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('adjustment_amount')
                        ->label('Penyesuaian')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('total_amount')
                        ->label('Total Tagihan')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('paid_amount')
                        ->label('Total Dibayar')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('remaining_amount')
                        ->label('Sisa Tagihan')
                        ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('cancellation_reason')
                        ->label('Alasan Pembatalan')
                        ->visible(fn (Invoice $record): bool => $record->status === InvoiceStatus::Cancelled)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Rincian Item Tagihan (Snapshot)')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('')
                        ->columns(5)
                        ->schema([
                            TextEntry::make('item_name')->label('Item Pembayaran'),
                            TextEntry::make('period_label')->label('Periode')->default('-'),
                            TextEntry::make('original_amount')->label('Nominal Awal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                            TextEntry::make('discount_amount')->label('Diskon')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                            TextEntry::make('net_amount')->label('Netto')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                        ]),
                ])
                ->columnSpanFull(),

            Section::make('Histori Penyesuaian Disetujui')
                ->visible(fn (Invoice $record): bool => $record->adjustments()->exists())
                ->schema([
                    RepeatableEntry::make('adjustments')
                        ->label('')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('adjustment_type')->label('Jenis')->formatStateUsing(fn ($state): string => $state?->label() ?? '-'),
                            TextEntry::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                            TextEntry::make('reason')->label('Alasan')->columnSpan(2),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['student', 'schoolClass', 'academicYear']))
            ->emptyStateHeading('Belum ada tagihan siswa')
            ->emptyStateDescription('Gunakan menu Generate Tagihan atau buat tagihan manual.')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Tagihan')
                    ->searchable()
                    ->sortable(),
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
                    ->label('Keterangan Tagihan')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('paid_amount')
                    ->label('Dibayar')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('remaining_amount')
                    ->label('Sisa')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Invoice $record): string => $record->effectiveStatus()->label())
                    ->color(fn (Invoice $record): string => $record->effectiveStatus()->color()),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name'),
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(fn (): array => SchoolClass::query()->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(InvoiceStatus::options()),
            ])
            ->recordActions([
                ViewAction::make()->label('Rincian'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
        ];
    }
}
