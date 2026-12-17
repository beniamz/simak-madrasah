<?php

namespace App\Filament\Pages;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Services\CashService;
use App\Support\Formatters;
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * @property-read Schema $form
 */
class CashLedgerPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Buku Kas';

    protected static ?string $title = 'Buku Kas & Mutasi Saldo Berjalan';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::BookOpen;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.cash-ledger-page';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->can('viewAny', CashTransaction::class) ?? false;
    }

    public function mount(): void
    {
        $firstAccount = CashAccount::query()->where('is_active', true)->orderBy('name')->first();

        $this->form->fill([
            'cash_account_id' => $firstAccount?->getKey(),
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Filter Buku Kas')
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('cash_account_id')
                            ->label('Akun Kas / Bank')
                            ->options(fn (): array => CashAccount::query()->orderBy('name')->pluck('name', 'id')->toArray())
                            ->live()
                            ->required(),
                        DatePicker::make('start_date')
                            ->label('Dari Tanggal')
                            ->displayFormat('d-m-Y')
                            ->live()
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->displayFormat('d-m-Y')
                            ->live()
                            ->required(),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed> | null
     */
    public function getLedgerProperty(): ?array
    {
        $accountId = $this->data['cash_account_id'] ?? null;
        if (! $accountId) {
            return null;
        }

        $account = CashAccount::query()->find($accountId);
        if (! $account) {
            return null;
        }

        $start = filled($this->data['start_date'] ?? null) ? Carbon::parse($this->data['start_date']) : null;
        $end = filled($this->data['end_date'] ?? null) ? Carbon::parse($this->data['end_date']) : null;

        return [
            'account' => $account,
            ...app(CashService::class)->getLedgerWithRunningBalance($account, $start, $end),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $ledger = $this->ledger;

        $statsSection = Section::make('Ringkasan Saldo Periode')
            ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
            ->schema([
                Stat::make('Saldo Awal Periode', Formatters::rupiah($ledger['opening_balance'] ?? 0))
                    ->description($ledger ? $ledger['account']->name : 'Pilih akun kas')
                    ->descriptionIcon(Lucide::Wallet)
                    ->color('primary'),
                Stat::make('Total Kas Masuk', Formatters::rupiah($ledger['total_in'] ?? 0))
                    ->description('Total penerimaan pada periode')
                    ->descriptionIcon(Lucide::ArrowDownLeft)
                    ->color('success'),
                Stat::make('Total Kas Keluar', Formatters::rupiah($ledger['total_out'] ?? 0))
                    ->description('Total pengeluaran & koreksi')
                    ->descriptionIcon(Lucide::ArrowUpRight)
                    ->color('danger'),
                Stat::make('Saldo Akhir Buku Kas', Formatters::rupiah($ledger['closing_balance'] ?? 0))
                    ->description('Saldo berjalan akhir periode')
                    ->descriptionIcon(Lucide::Scale)
                    ->color('info'),
            ]);

        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
            $statsSection,
        ]);
    }
}
