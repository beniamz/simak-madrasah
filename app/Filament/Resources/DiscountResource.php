<?php

namespace App\Filament\Resources;

use App\Enums\DiscountType;
use App\Filament\Resources\DiscountResource\Pages;
use App\Models\Discount;
use App\Support\Formatters;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DiscountResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Diskon & Keringanan';

    protected static ?string $modelLabel = 'Diskon';

    protected static ?string $pluralModelLabel = 'Diskon & Keringanan';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Percent;

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Master Jenis Diskon / Keringanan')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Diskon')
                        ->placeholder('YATIM-50')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(30),
                    TextInput::make('name')
                        ->label('Nama Program Diskon')
                        ->placeholder('Beasiswa Yatim / Prestasi')
                        ->required()
                        ->maxLength(150),
                    Select::make('discount_type')
                        ->label('Tipe Potongan')
                        ->options(DiscountType::options())
                        ->default(DiscountType::Percentage->value)
                        ->reactive()
                        ->required(),
                    TextInput::make('value')
                        ->label(fn (callable $get): string => $get('discount_type') === DiscountType::Fixed->value ? 'Nominal Potongan (Rp)' : 'Persentase Potongan (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(fn (callable $get): ?int => $get('discount_type') === DiscountType::Percentage->value ? 100 : null)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada master diskon')
            ->columns([
                TextColumn::make('code')->label('Kode')->badge()->searchable(),
                TextColumn::make('name')->label('Nama Program')->searchable()->sortable(),
                TextColumn::make('discount_type')
                    ->label('Tipe')
                    ->formatStateUsing(fn (?DiscountType $state): string => $state?->label() ?? '-'),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state, Discount $record): string => $record->discount_type === DiscountType::Fixed
                        ? Formatters::rupiah($state)
                        : rtrim(rtrim(number_format((float) $state, 2, ',', '.'), '0'), ',').'%'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Status Aktif'),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ]);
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
            'index' => Pages\ListDiscounts::route('/'),
            'create' => Pages\CreateDiscount::route('/create'),
            'edit' => Pages\EditDiscount::route('/{record}/edit'),
        ];
    }
}
