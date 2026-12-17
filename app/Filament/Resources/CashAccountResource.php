<?php

namespace App\Filament\Resources;

use App\Enums\CashAccountType;
use App\Filament\Resources\CashAccountResource\Pages;
use App\Models\CashAccount;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CashAccountResource extends Resource
{
    protected static ?string $model = CashAccount::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Akun Kas dan Bank';

    protected static ?string $modelLabel = 'Akun Kas / Bank';

    protected static ?string $pluralModelLabel = 'Akun Kas dan Bank';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Landmark;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Akun Kas / Rekening Bank')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Akun')
                        ->placeholder('KAS-TUNAI / BANK-BSI')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('name')
                        ->label('Nama Akun')
                        ->required()
                        ->maxLength(150),
                    Select::make('account_type')
                        ->label('Jenis Akun')
                        ->options(CashAccountType::options())
                        ->default(CashAccountType::Cash->value)
                        ->reactive()
                        ->required(),
                    TextInput::make('bank_name')
                        ->label('Nama Bank')
                        ->visible(fn (callable $get): bool => $get('account_type') === CashAccountType::Bank->value)
                        ->maxLength(100),
                    TextInput::make('account_number')
                        ->label('Nomor Rekening')
                        ->visible(fn (callable $get): bool => $get('account_type') === CashAccountType::Bank->value)
                        ->maxLength(60),
                    TextInput::make('account_holder')
                        ->label('Atas Nama')
                        ->visible(fn (callable $get): bool => $get('account_type') === CashAccountType::Bank->value)
                        ->maxLength(150),
                    TextInput::make('opening_balance')
                        ->label('Saldo Awal (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->required(),
                    DatePicker::make('opening_balance_date')
                        ->label('Tanggal Saldo Awal')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Akun Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada akun kas')
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->searchable(),
                TextColumn::make('name')->label('Nama Akun')->searchable()->sortable(),
                TextColumn::make('account_type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (?CashAccountType $state): string => $state?->label() ?? '-'),
                TextColumn::make('opening_balance')
                    ->label('Saldo Awal')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('current_balance')
                    ->label('Saldo Akhir Aktual')
                    ->state(fn (CashAccount $record): string => Formatters::rupiah($record->currentBalance()))
                    ->color('success'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashAccounts::route('/'),
            'create' => Pages\CreateCashAccount::route('/create'),
            'edit' => Pages\EditCashAccount::route('/{record}/edit'),
        ];
    }
}
