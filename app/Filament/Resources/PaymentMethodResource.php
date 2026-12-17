<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentMethodResource\Pages;
use App\Models\PaymentMethod;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Metode Pembayaran';

    protected static ?string $modelLabel = 'Metode Pembayaran';

    protected static ?string $pluralModelLabel = 'Metode Pembayaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::WalletCards;

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Metode Pembayaran')
                ->columns(2)
                ->schema([
                    TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true)->maxLength(30),
                    TextInput::make('name')->label('Nama Metode')->required()->maxLength(100),
                    Select::make('default_cash_account_id')
                        ->label('Akun Kas Default')
                        ->relationship('defaultCashAccount', 'name')
                        ->nullable(),
                    TextInput::make('sort_order')->label('Urutan')->numeric()->default(1),
                    Toggle::make('requires_reference')->label('Wajib Nomor Referensi')->inline(false),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->badge(),
                TextColumn::make('name')->label('Metode')->searchable(),
                TextColumn::make('defaultCashAccount.name')->label('Akun Kas Default')->default('-'),
                IconColumn::make('requires_reference')->label('Wajib Referensi')->boolean(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit' => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
