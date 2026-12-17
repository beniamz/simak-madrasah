<?php

namespace App\Filament\Pages;

use App\Enums\FinancialPeriodStatus;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\FinancialPeriod;
use App\Services\CashService;
use App\Support\Formatters;
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class CashReconciliationPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Rekonsiliasi Kas';

    protected static ?string $title = 'Rekonsiliasi Kas & Saldo Periode';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::Scale;

    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', FinancialPeriod::class) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reconcile')
                ->label('Proses Rekonsiliasi Kas')
                ->icon(Lucide::Scale)
                ->color('primary')
                ->visible(fn (): bool => Auth::user()?->can('create', FinancialPeriod::class) ?? false)
                ->schema([
                    Select::make('cash_account_id')
                        ->label('Akun Kas / Rekening Bank')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set): void {
                            $acc = $state ? CashAccount::query()->find($state) : null;
                            if ($acc) {
                                $set('actual_closing_balance', $acc->currentBalance());
                            }
                        })
                        ->required(),
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                        ->default(fn (): ?int => AcademicYear::active()?->getKey()),
                    DatePicker::make('period_start')
                        ->label('Mulai Periode')
                        ->displayFormat('d-m-Y')
                        ->default(now()->startOfMonth())
                        ->required(),
                    DatePicker::make('period_end')
                        ->label('Akhir Periode')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->afterOrEqual('period_start')
                        ->required(),
                    TextInput::make('actual_closing_balance')
                        ->label('Saldo Fisik / Rekening Koran Aktual (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->required(),
                    Textarea::make('notes')
                        ->label('Catatan Rekonsiliasi')
                        ->rows(2),
                ])
                ->action(function (array $data, CashService $cashService): void {
                    try {
                        $account = CashAccount::query()->findOrFail($data['cash_account_id']);
                        $period = $cashService->reconcilePeriod(
                            account: $account,
                            periodStart: Carbon::parse($data['period_start']),
                            periodEnd: Carbon::parse($data['period_end']),
                            actualClosingBalance: $data['actual_closing_balance'],
                            notes: $data['notes'] ?? null,
                            academicYearId: $data['academic_year_id'] ?? null,
                        );

                        Notification::make()
                            ->title('Rekonsiliasi kas berhasil disimpan')
                            ->body('Selisih saldo: '.Formatters::rupiah($period->variance_amount))
                            ->success()
                            ->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Rekonsiliasi gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(FinancialPeriod::query()->with(['cashAccount', 'reconciler']))
            ->emptyStateHeading('Belum ada riwayat rekonsiliasi kas')
            ->columns([
                TextColumn::make('cashAccount.name')->label('Akun Kas')->searchable(),
                TextColumn::make('period_start')->label('Mulai')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('period_end')->label('Akhir')->formatStateUsing(fn ($state): string => Formatters::date($state)),
                TextColumn::make('system_opening_balance')->label('Saldo Awal Sistem')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('system_closing_balance')->label('Saldo Akhir Sistem')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('actual_closing_balance')->label('Saldo Aktual')->formatStateUsing(fn ($state): string => Formatters::rupiah($state)),
                TextColumn::make('variance_amount')
                    ->label('Selisih')
                    ->formatStateUsing(fn ($state): string => Formatters::rupiah($state))
                    ->color(fn ($state): string => bccomp((string) $state, '0.00', 2) === 0 ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?FinancialPeriodStatus $state): string => $state?->label() ?? '-')
                    ->color(fn (?FinancialPeriodStatus $state): string => $state?->color() ?? 'gray'),
                TextColumn::make('reconciler.name')->label('Oleh')->default('-'),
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
