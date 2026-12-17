<?php

namespace App\Filament\Resources;

use App\Enums\PaymentFrequency;
use App\Filament\Resources\PaymentRuleResource\Pages;
use App\Filament\Support\BillingGuideCard;
use App\Models\AcademicYear;
use App\Models\PaymentRule;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PaymentRuleResource extends Resource
{
    protected static ?string $model = PaymentRule::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Pengaturan Tarif';

    protected static ?string $modelLabel = 'Pengaturan Tarif';

    protected static ?string $pluralModelLabel = 'Pengaturan Tarif';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::SlidersHorizontal;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            BillingGuideCard::make('rules')
                ->visibleOn('create'),
            Section::make('Aturan & Nominal Tarif')
                ->description('Perubahan tarif tidak akan mengubah tagihan historis yang sudah diterbitkan.')
                ->columns(2)
                ->schema([
                    Select::make('payment_type_id')
                        ->label('Jenis Pembayaran')
                        ->relationship('paymentType', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->relationship('academicYear', 'name')
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('class_id')
                        ->label('Target Kelas (Kosongkan untuk Semua Kelas)')
                        ->relationship('schoolClass', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TextInput::make('amount')
                        ->label('Nominal Tarif (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0)
                        ->required(),
                    Select::make('frequency')
                        ->label('Frekuensi Pembayaran')
                        ->options(PaymentFrequency::options())
                        ->default(PaymentFrequency::Monthly->value)
                        ->required(),
                    DatePicker::make('effective_from')
                        ->label('Berlaku Mulai')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    DatePicker::make('effective_until')
                        ->label('Berlaku Sampai (Opsional)')
                        ->displayFormat('d-m-Y')
                        ->after('effective_from'),
                    TextInput::make('default_due_day')
                        ->label('Tanggal Jatuh Tempo Bulanan (1–28)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(28),
                    DatePicker::make('default_due_date')
                        ->label('Jatuh Tempo Tetap (Untuk Sekali/Tahunan)')
                        ->displayFormat('d-m-Y'),
                    Toggle::make('is_active')
                        ->label('Tarif Aktif')
                        ->default(true)
                        ->inline(false),
                ])
                ->columnSpanFull(),

            Section::make('Ketentuan Cicilan')
                ->columns(3)
                ->schema([
                    Toggle::make('allow_installment')
                        ->label('Izinkan Cicilan')
                        ->reactive()
                        ->inline(false),
                    TextInput::make('min_installment_amount')
                        ->label('Minimal Nominal Cicilan (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(0)
                        ->visible(fn (callable $get): bool => (bool) $get('allow_installment')),
                    TextInput::make('max_installments')
                        ->label('Maksimal Kali Cicilan')
                        ->numeric()
                        ->minValue(2)
                        ->maxValue(36)
                        ->visible(fn (callable $get): bool => (bool) $get('allow_installment')),
                    Textarea::make('notes')
                        ->label('Catatan Tarif')
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['paymentType.category', 'academicYear', 'schoolClass']))
            ->emptyStateHeading('Belum ada pengaturan tarif')
            ->columns([
                TextColumn::make('paymentType.name')
                    ->label('Jenis Pembayaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('paymentType.category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('schoolClass.name')
                    ->label('Target Kelas')
                    ->default('Semua Kelas')
                    ->badge()
                    ->color('info'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->sortable(),
                TextColumn::make('frequency')
                    ->label('Frekuensi')
                    ->formatStateUsing(fn (?PaymentFrequency $state): string => $state?->label() ?? '-'),
                TextColumn::make('effective_from')
                    ->label('Berlaku')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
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
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name'),
                SelectFilter::make('payment_type_id')
                    ->label('Jenis Pembayaran')
                    ->relationship('paymentType', 'name'),
                TernaryFilter::make('is_active')->label('Status Aktif'),
                TrashedFilter::make()->label('Arsip Terhapus'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ])
            ->defaultSort('effective_from', 'desc');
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
            'index' => Pages\ListPaymentRules::route('/'),
            'create' => Pages\CreatePaymentRule::route('/create'),
            'edit' => Pages\EditPaymentRule::route('/{record}/edit'),
        ];
    }
}
