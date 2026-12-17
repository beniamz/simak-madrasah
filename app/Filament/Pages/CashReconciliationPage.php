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
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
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
        $infoHtml = '<div style="margin-top: 0.45rem; line-height: 1.6;">'
            .'<p style="margin: 0 0 0.6rem 0;"><strong>Pengertian:</strong> Menu <strong>Rekonsiliasi Kas</strong> digunakan untuk mencocokkan (<em>cash opname</em> / audit saldo) antara <strong>Saldo Akhir Sistem</strong> pada Buku Kas dengan <strong>Saldo Fisik Uang Tunai</strong> di brankas bendahara atau <strong>Saldo Rekening Koran Bank</strong> aktual pada akhir periode tertentu.</p>'
            .'<p style="margin: 0 0 0.35rem 0; font-weight: 600;">Fungsi &amp; Tujuan Utama:</p>'
            .'<ul style="margin: 0 0 0.6rem 0; padding-left: 1.25rem;">'
            .'<li style="margin-bottom: 0.2rem;"><strong>Deteksi Selisih (<em>Variance</em>) Dini:</strong> Menghitung otomatis <code>Selisih = Saldo Aktual &minus; Saldo Akhir Sistem</code>. Selisih bernilai <strong>Rp0</strong> ditandai hijau (seimbang), sedangkan selisih tidak nol ditandai merah agar segera ditelusuri.</li>'
            .'<li style="margin-bottom: 0.2rem;"><strong>Kontrol Akuntabilitas Kas &amp; Bank:</strong> Mendeteksi transaksi yang belum terinput, biaya administrasi/bunga bank, salah pencatatan nominal, maupun kesalahan hitung uang tunai fisik.</li>'
            .'<li style="margin-bottom: 0.2rem;"><strong>Arsip Pemeriksaan Berkala &amp; Audit:</strong> Menyimpan riwayat resmi rekonsiliasi per periode lengkap dengan saldo awal sistem, saldo akhir sistem, saldo aktual, catatan pemeriksaan, nama petugas pemeriksa, dan jejak pada <em>Audit Log</em>.</li>'
            .'</ul>'
            .'<p style="margin: 0 0 0.35rem 0; font-weight: 600;">Langkah Penggunaan:</p>'
            .'<ol style="margin: 0; padding-left: 1.25rem;">'
            .'<li style="margin-bottom: 0.15rem;">Klik tombol <strong>Proses Rekonsiliasi Kas</strong> di pojok kanan atas, lalu pilih <strong>Akun Kas / Rekening Bank</strong> serta tanggal <strong>Mulai</strong> dan <strong>Akhir Periode</strong>.</li>'
            .'<li style="margin-bottom: 0.15rem;">Hitung uang tunai fisik atau periksa saldo rekening koran bank pada tanggal akhir periode, lalu isi ke kolom <strong>Saldo Fisik / Rekening Koran Aktual</strong>.</li>'
            .'<li>Jika masih ada selisih karena transaksi yang terlewat (mis. biaya admin bank atau pemasukan lain), catat terlebih dahulu di menu <strong>Kas Masuk</strong> / <strong>Kas Keluar</strong> sebelum atau setelah pemeriksaan sebagai tindak lanjut.</li>'
            .'</ol>'
            .'</div>';

        return $schema->components([
            Callout::make('Panduan & Fungsi Menu: Rekonsiliasi Kas')
                ->info()
                ->icon(Lucide::Info)
                ->description(new HtmlString($infoHtml))
                ->columnSpanFull(),
            EmbeddedTable::make(),
        ]);
    }
}
