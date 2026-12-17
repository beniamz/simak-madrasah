<?php

namespace App\Filament\Pages;

use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Services\CashService;
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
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
                    ->columns(3)
                    ->schema([
                        Select::make('cash_account_id')
                            ->label('Akun Kas / Bank')
                            ->options(fn (): array => CashAccount::query()->orderBy('name')->pluck('name', 'id')->toArray())
                            ->reactive()
                            ->required(),
                        DatePicker::make('start_date')
                            ->label('Dari Tanggal')
                            ->displayFormat('d-m-Y')
                            ->reactive()
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->displayFormat('d-m-Y')
                            ->reactive()
                            ->required(),
                    ]),
            ]);
    }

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
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form'),
        ]);
    }
}
