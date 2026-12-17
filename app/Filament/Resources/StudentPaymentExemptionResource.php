<?php

namespace App\Filament\Resources;

use App\Enums\DiscountType;
use App\Enums\ExemptionType;
use App\Filament\Resources\StudentPaymentExemptionResource\Pages;
use App\Models\AcademicYear;
use App\Models\Discount;
use App\Models\Student;
use App\Models\StudentPaymentExemption;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentPaymentExemptionResource extends Resource
{
    protected static ?string $model = StudentPaymentExemption::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Pembebasan & Beasiswa Siswa';

    protected static ?string $modelLabel = 'Pembebasan Pembayaran';

    protected static ?string $pluralModelLabel = 'Pembebasan & Beasiswa Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::BadgePercent;

    protected static ?int $navigationSort = 14;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Penetapan Keringanan / Pembebasan Siswa')
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label('Siswa')
                        ->options(fn (): array => Student::query()
                            ->orderBy('full_name')
                            ->get()
                            ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->nis} — {$s->full_name}"])
                            ->toArray())
                        ->searchable()
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->relationship('academicYear', 'name')
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->required(),
                    Select::make('payment_type_id')
                        ->label('Jenis Pembayaran (Kosongkan = Semua Jenis)')
                        ->relationship('paymentType', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('discount_id')
                        ->label('Referensi Program Diskon (Opsional)')
                        ->relationship('discount', 'name')
                        ->searchable()
                        ->preload()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            if (! $state) {
                                return;
                            }
                            $discount = Discount::query()->find($state);
                            if ($discount) {
                                $set('exemption_type', $discount->discount_type === DiscountType::Fixed
                                    ? ExemptionType::FixedDiscount->value
                                    : ExemptionType::PercentageDiscount->value);
                                $set('value', $discount->value);
                            }
                        })
                        ->nullable(),
                    Select::make('exemption_type')
                        ->label('Bentuk Keringanan')
                        ->options(ExemptionType::options())
                        ->default(ExemptionType::PercentageDiscount->value)
                        ->reactive()
                        ->required(),
                    TextInput::make('value')
                        ->label(fn (callable $get): string => $get('exemption_type') === ExemptionType::FixedDiscount->value ? 'Nominal Potongan (Rp)' : 'Nilai Potongan (%)')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->disabled(fn (callable $get): bool => $get('exemption_type') === ExemptionType::FullExempt->value)
                        ->dehydrated(),
                    DatePicker::make('valid_from')
                        ->label('Berlaku Mulai (Opsional)')
                        ->displayFormat('d-m-Y'),
                    DatePicker::make('valid_until')
                        ->label('Berlaku Sampai (Opsional)')
                        ->displayFormat('d-m-Y'),
                    Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('reason')
                        ->label('Alasan / Dasar Keputusan')
                        ->required()
                        ->rows(2)
                        ->columnSpanFull(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['student', 'academicYear', 'paymentType']))
            ->emptyStateHeading('Belum ada data pembebasan siswa')
            ->columns([
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('student.full_name')
                    ->label('Nama Siswa')
                    ->searchable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran'),
                TextColumn::make('paymentType.name')
                    ->label('Jenis Pembayaran')
                    ->default('Semua Jenis')
                    ->badge()
                    ->color('info'),
                TextColumn::make('exemption_type')
                    ->label('Bentuk')
                    ->formatStateUsing(fn (?ExemptionType $state): string => $state?->label() ?? '-'),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state, StudentPaymentExemption $record): string => match ($record->exemption_type) {
                        ExemptionType::FullExempt => '100%',
                        ExemptionType::FixedDiscount => Formatters::rupiah($state),
                        ExemptionType::PercentageDiscount => rtrim(rtrim(number_format((float) $state, 2, ',', '.'), '0'), ',').'%',
                        default => '-',
                    }),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudentPaymentExemptions::route('/'),
            'create' => Pages\CreateStudentPaymentExemption::route('/create'),
            'edit' => Pages\EditStudentPaymentExemption::route('/{record}/edit'),
        ];
    }
}
