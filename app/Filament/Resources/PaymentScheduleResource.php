<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentScheduleResource\Pages;
use App\Filament\Support\BillingGuideCard;
use App\Models\AcademicYear;
use App\Models\PaymentRule;
use App\Models\PaymentSchedule;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentScheduleResource extends Resource
{
    protected static ?string $model = PaymentSchedule::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Jadwal Pembayaran';

    protected static ?string $modelLabel = 'Jadwal Pembayaran';

    protected static ?string $pluralModelLabel = 'Jadwal Pembayaran';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::CalendarClock;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            BillingGuideCard::make('schedules')
                ->visibleOn('create'),
            Section::make('Jadwal Penagihan & Jatuh Tempo')
                ->columns(2)
                ->schema([
                    Select::make('payment_rule_id')
                        ->label('Aturan Tarif')
                        ->options(fn (): array => PaymentRule::query()
                            ->with(['paymentType', 'academicYear', 'schoolClass'])
                            ->where('is_active', true)
                            ->get()
                            ->mapWithKeys(fn (PaymentRule $rule): array => [
                                $rule->id => sprintf(
                                    '%s (%s%s) — %s',
                                    $rule->paymentType?->name ?? '-',
                                    $rule->academicYear?->name ?? '-',
                                    $rule->schoolClass ? ' / '.$rule->schoolClass->name : '',
                                    Formatters::rupiah($rule->amount),
                                ),
                            ])
                            ->toArray())
                        ->searchable()
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->relationship('academicYear', 'name')
                        ->default(fn (): ?int => AcademicYear::active()?->getKey())
                        ->required(),
                    Select::make('semester_id')
                        ->label('Semester (Opsional)')
                        ->relationship('semester', 'name')
                        ->nullable(),
                    TextInput::make('period_label')
                        ->label('Label Periode')
                        ->placeholder('Juli 2026 / Tahun Ajaran 2026/2027')
                        ->required()
                        ->maxLength(100),
                    Select::make('period_month')
                        ->label('Bulan (Opsional)')
                        ->options([
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                        ])
                        ->nullable(),
                    TextInput::make('period_year')
                        ->label('Tahun Periode (Opsional)')
                        ->numeric()
                        ->minValue(2020)
                        ->maxValue(2100),
                    DatePicker::make('billing_date')
                        ->label('Tanggal Terbit Tagihan')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    DatePicker::make('due_date')
                        ->label('Tanggal Jatuh Tempo')
                        ->displayFormat('d-m-Y')
                        ->afterOrEqual('billing_date')
                        ->required(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['paymentRule.paymentType', 'academicYear']))
            ->emptyStateHeading('Belum ada jadwal pembayaran')
            ->columns([
                TextColumn::make('paymentRule.paymentType.name')
                    ->label('Jenis Pembayaran')
                    ->searchable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran'),
                TextColumn::make('period_label')
                    ->label('Periode')
                    ->searchable(),
                TextColumn::make('billing_date')
                    ->label('Tgl Tagih')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->formatStateUsing(fn ($state): string => Formatters::date($state))
                    ->sortable(),
                IconColumn::make('is_generated')
                    ->label('Tagihan Terbit')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->relationship('academicYear', 'name'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->defaultSort('due_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentSchedules::route('/'),
            'create' => Pages\CreatePaymentSchedule::route('/create'),
            'edit' => Pages\EditPaymentSchedule::route('/{record}/edit'),
        ];
    }
}
