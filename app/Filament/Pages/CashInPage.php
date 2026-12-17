<?php

namespace App\Filament\Pages;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class CashInPage extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Kas Masuk';

    protected static ?string $title = 'Daftar Kas Masuk';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::ArrowDownLeft;

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', CashTransaction::class) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordOtherIncome')
                ->label('Catat Pemasukan Non-Siswa')
                ->icon(Lucide::PlusCircle)
                ->color('success')
                ->visible(fn (): bool => Auth::user()?->can('create', CashTransaction::class) ?? false)
                ->schema([
                    Select::make('cash_account_id')
                        ->label('Akun Kas Penerima')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                        ->required(),
                    DatePicker::make('transaction_date')
                        ->label('Tanggal')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->required(),
                    Textarea::make('description')
                        ->label('Sumber & Uraian Pemasukan (Donasi / Sumbangan / Lainnya)')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data, CashService $cashService): void {
                    try {
                        $account = CashAccount::query()->findOrFail($data['cash_account_id']);
                        $entry = $cashService->recordOtherIncome(
                            account: $account,
                            amount: $data['amount'],
                            description: $data['description'],
                            transactionDate: Carbon::parse($data['transaction_date']),
                        );

                        Notification::make()
                            ->title("Kas masuk {$entry->reference_code} berhasil dicatat")
                            ->success()
                            ->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),

            Action::make('transfer')
                ->label('Transfer Antar Kas')
                ->icon(Lucide::ArrowLeftRight)
                ->color('info')
                ->visible(fn (): bool => Auth::user()?->can('create', CashTransaction::class) ?? false)
                ->schema([
                    Select::make('from_account_id')
                        ->label('Dari Akun Kas')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                        ->required(),
                    Select::make('to_account_id')
                        ->label('Ke Akun Kas')
                        ->options(fn (): array => CashAccount::query()->where('is_active', true)->pluck('name', 'id')->toArray())
                        ->different('from_account_id')
                        ->required(),
                    DatePicker::make('transaction_date')
                        ->label('Tanggal Mutasi')
                        ->displayFormat('d-m-Y')
                        ->default(now())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal Transfer (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->minValue(1)
                        ->required(),
                    Textarea::make('description')
                        ->label('Keterangan Mutasi')
                        ->required()
                        ->rows(2),
                ])
                ->action(function (array $data, CashService $cashService): void {
                    try {
                        $from = CashAccount::query()->findOrFail($data['from_account_id']);
                        $to = CashAccount::query()->findOrFail($data['to_account_id']);

                        $cashService->transferBetweenAccounts(
                            fromAccount: $from,
                            toAccount: $to,
                            amount: $data['amount'],
                            description: $data['description'],
                            transactionDate: Carbon::parse($data['transaction_date']),
                        );

                        Notification::make()
                            ->title('Transfer antar akun kas berhasil dicatat')
                            ->success()
                            ->send();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Transfer gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                CashTransaction::query()
                    ->where('direction', CashDirection::In->value)
                    ->where('status', 'posted')
                    ->with(['cashAccount', 'creator']),
            )
            ->emptyStateHeading('Belum ada catatan kas masuk')
            ->columns([
                TextColumn::make('transaction_date')->label('Tanggal')->formatStateUsing(fn ($state): string => Formatters::date($state))->sortable(),
                TextColumn::make('reference_code')->label('Kode Referensi')->searchable(),
                TextColumn::make('cashAccount.name')->label('Akun Kas')->badge()->color('info'),
                TextColumn::make('source_type')->label('Sumber')->formatStateUsing(fn (?CashSourceType $state): string => $state?->label() ?? '-'),
                TextColumn::make('description')->label('Keterangan')->searchable()->wrap(),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(fn ($state): string => Formatters::rupiah($state))->color('success'),
                TextColumn::make('creator.name')->label('Petugas')->default('-'),
            ])
            ->filters([
                SelectFilter::make('cash_account_id')
                    ->label('Akun Kas')
                    ->relationship('cashAccount', 'name'),
            ])
            ->defaultSort('id', 'desc');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
