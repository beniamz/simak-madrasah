<?php

namespace App\Filament\Resources;

use App\Enums\PaymentFrequency;
use App\Filament\Resources\PaymentTypeResource\Pages;
use App\Models\PaymentType;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PaymentTypeResource extends Resource
{
    protected static ?string $model = PaymentType::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Jenis Pembayaran';

    protected static ?string $modelLabel = 'Jenis Pembayaran';

    protected static ?string $pluralModelLabel = 'Jenis Pembayaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Tags;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Jenis Pembayaran')
                ->columns(2)
                ->schema([
                    Select::make('payment_category_id')
                        ->label('Kategori Pembayaran')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label('Kode Pembayaran')
                        ->placeholder('SPP')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('name')
                        ->label('Nama Pembayaran')
                        ->placeholder('SPP Bulanan')
                        ->required()
                        ->maxLength(150),
                    Select::make('default_frequency')
                        ->label('Frekuensi Default')
                        ->options(PaymentFrequency::options())
                        ->default(PaymentFrequency::Monthly->value)
                        ->required(),
                    Toggle::make('allow_installment')
                        ->label('Dapat Dicicil (Default)')
                        ->inline(false),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada jenis pembayaran')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Pembayaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info'),
                TextColumn::make('default_frequency')
                    ->label('Frekuensi')
                    ->formatStateUsing(fn (?PaymentFrequency $state): string => $state?->label() ?? '-'),
                IconColumn::make('allow_installment')
                    ->label('Cicilan')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('payment_category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Status Aktif'),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ])
            ->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentTypes::route('/'),
            'create' => Pages\CreatePaymentType::route('/create'),
            'edit' => Pages\EditPaymentType::route('/{record}/edit'),
        ];
    }
}
