<?php

namespace App\Filament\Resources;

use App\Enums\ExpenseStatus;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Data Pengeluaran';

    protected static ?string $modelLabel = 'Pengeluaran';

    protected static ?string $pluralModelLabel = 'Data Pengeluaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ReceiptText;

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
            Section::make('Input Pengeluaran Madrasah')
                ->description('Pengeluaran yang dicatat langsung mengurangi saldo akun kas yang dipilih dan tersimpan permanen dalam buku kas.')
                ->columns(2)
                ->schema([
                    Select::make('expense_category_id')
                        ->label('Kategori Pengeluaran')
                        ->options(fn (): array => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray())
                        ->searchable()
                        ->required(),
                    Select::make('cash_account_id')
                        ->label('Akun Kas Pembayar')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray())
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->nullable(),
                    DatePicker::make('expense_date')
                        ->label('Tanggal Pengeluaran')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    TextInput::make('recipient')
                        ->label('Penerima Dana')
                        ->required()
                        ->maxLength(150),
                    TextInput::make('amount')
                        ->label('Nominal Pengeluaran (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->required(),
                    Textarea::make('description')
                        ->label('Uraian Keperluan Pengeluaran')
                        ->required()
                        ->rows(3)
                        ->columnSpanFull(),
                    FileUpload::make('attachment_path')
                        ->label('Bukti Nota / Kwitansi (Privat)')
                        ->disk('local')
                        ->directory('attachments/expenses')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                        ->maxSize(5120)
                        ->helperText('Disimpan secara privat dan hanya dapat dibuka oleh petugas berwenang.')
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Pengeluaran')
                ->columns(3)
                ->schema([
                    TextEntry::make('expense_number')->label('Nomor Pengeluaran')->badge()->color('primary'),
                    TextEntry::make('expense_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (?ExpenseStatus $state): string => $state?->label() ?? '-')
                        ->color(fn (?ExpenseStatus $state): string => $state?->color() ?? 'gray'),
                    TextEntry::make('category.name')->label('Kategori'),
                    TextEntry::make('cashAccount.name')->label('Akun Kas'),
                    TextEntry::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                    TextEntry::make('recipient')->label('Penerima'),
                    TextEntry::make('creator.name')->label('Petugas Pencatat'),
                    TextEntry::make('academicYear.name')->label('Tahun Ajaran')->default('-'),
                    TextEntry::make('description')->label('Uraian')->columnSpanFull(),
                    TextEntry::make('void_reason')
                        ->label('Alasan Pembatalan')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Voided)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),

            Section::make('Lampiran Bukti Nota (Terproteksi)')
                ->visible(fn (Expense $record): bool => $record->attachments()->exists())
                ->schema([
                    RepeatableEntry::make('attachments')
                        ->label('')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('original_name')->label('Nama Berkas'),
                            TextEntry::make('mime_type')->label('Tipe'),
                            TextEntry::make('id')
                                ->label('Aksi')
                                ->formatStateUsing(fn (): string => 'Unduh / Buka Bukti Nota')
                                ->url(fn ($record): string => route('attachments.show', $record), shouldOpenInNewTab: true)
                                ->color('info'),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['category', 'cashAccount', 'creator']))
            ->emptyStateHeading('Belum ada data pengeluaran')
            ->columns([
                TextColumn::make('expense_number')->label('No. Pengeluaran')->searchable()->sortable(),
                TextColumn::make('expense_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state))->sortable(),
                TextColumn::make('category.name')->label('Kategori')->badge()->color('gray'),
                TextColumn::make('description')->label('Uraian')->searchable()->wrap(),
                TextColumn::make('recipient')->label('Penerima')->searchable(),
                TextColumn::make('cashAccount.name')->label('Akun Kas'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state))->color('danger'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?ExpenseStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?ExpenseStatus $state): string => $state?->color() ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('expense_category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('cash_account_id')->label('Akun Kas')->relationship('cashAccount', 'name'),
                SelectFilter::make('status')->label('Status')->options(ExpenseStatus::options()),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
            ])
            ->defaultSort('expense_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'view' => Pages\ViewExpense::route('/{record}'),
        ];
    }
}
