<?php

namespace App\Filament\Pages;

use App\Enums\StudentStatus;
use App\Filament\Resources\PaymentResource;
use App\Models\CashAccount;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Services\PaymentService;
use App\Support\Formatters;
use Carbon\Carbon;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * @property-read Schema $form
 */
class PaymentTransactionPage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Pembayaran';

    protected static ?string $navigationLabel = 'Transaksi Pembayaran';

    protected static ?string $title = 'Transaksi Pembayaran Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::CreditCard;

    protected static ?int $navigationSort = 7;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->can('create', Payment::class) ?? false;
    }

    public function mount(): void
    {
        $defaultMethod = PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->first();

        $this->form->fill([
            'idempotency_key' => (string) Str::uuid(),
            'payment_date' => now()->toDateString(),
            'payment_method_id' => $defaultMethod?->getKey(),
            'cash_account_id' => $defaultMethod?->default_cash_account_id
                ?? CashAccount::query()->where('is_active', true)->value('id'),
            'allocations' => [],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Hidden::make('idempotency_key'),

                Section::make('1. Pencarian & Profil Siswa')
                    ->columns(2)
                    ->schema([
                        Select::make('student_id')
                            ->label('Cari Siswa (NIS atau Nama)')
                            ->options(fn (): array => Student::query()
                                ->where('status', StudentStatus::Active->value)
                                ->orderBy('full_name')
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->nis} — {$s->full_name}"])
                                ->toArray())
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                if (! $state) {
                                    $set('allocations', []);

                                    return;
                                }

                                $invoices = Invoice::query()
                                    ->unsettled()
                                    ->where('student_id', $state)
                                    ->orderBy('due_date')
                                    ->get();

                                $set('allocations', $invoices->map(fn (Invoice $inv): array => [
                                    'invoice_id' => $inv->getKey(),
                                    'remaining_snapshot' => $inv->remaining_amount,
                                    'amount' => $inv->remaining_amount,
                                ])->toArray());
                            })
                            ->required()
                            ->columnSpanFull(),

                        Placeholder::make('student_summary')
                            ->label('Ringkasan Siswa')
                            ->content(function (callable $get): HtmlString {
                                $studentId = $get('student_id');
                                if (! $studentId) {
                                    return new HtmlString('<span class="text-slate-500">Pilih siswa untuk menampilkan profil dan daftar tagihan aktif.</span>');
                                }

                                $student = Student::query()->with('activeEnrollment.schoolClass')->find($studentId);
                                if (! $student) {
                                    return new HtmlString('-');
                                }

                                $unsettledTotal = Invoice::query()->unsettled()->where('student_id', $student->id)->sum('remaining_amount');
                                $className = e($student->activeEnrollment?->schoolClass?->name ?? 'Belum Ditempatkan');
                                $nis = e($student->nis);
                                $name = e($student->full_name);
                                $totalFormatted = e(Formatters::rupiah($unsettledTotal));

                                return new HtmlString(
                                    "<div class='rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm'>"
                                    ."<div><strong>{$name}</strong> (NIS: {$nis}) &bull; Kelas: <strong>{$className}</strong></div>"
                                    ."<div class='mt-1 text-red-600 font-semibold'>Total Sisa Tagihan Aktif: {$totalFormatted}</div>"
                                    .'</div>',
                                );
                            })
                            ->columnSpanFull(),
                    ]),

                Section::make('2. Pilih Tagihan & Nominal Pembayaran (Lunas atau Cicilan)')
                    ->schema([
                        Repeater::make('allocations')
                            ->label('Daftar Tagihan yang Dibayar')
                            ->minItems(1)
                            ->columns(3)
                            ->schema([
                                Select::make('invoice_id')
                                    ->label('Tagihan')
                                    ->options(function (callable $get): array {
                                        $studentId = $get('../../student_id');
                                        if (! $studentId) {
                                            return [];
                                        }

                                        return Invoice::query()
                                            ->unsettled()
                                            ->where('student_id', $studentId)
                                            ->orderBy('due_date')
                                            ->get()
                                            ->mapWithKeys(fn (Invoice $inv): array => [
                                                $inv->id => "{$inv->invoice_number} — {$inv->title} (Sisa: ".Formatters::rupiah($inv->remaining_amount).')',
                                            ])
                                            ->toArray();
                                    })
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        $inv = $state ? Invoice::query()->find($state) : null;
                                        $set('remaining_snapshot', $inv?->remaining_amount ?? '0.00');
                                        $set('amount', $inv?->remaining_amount ?? '0.00');
                                    })
                                    ->required(),

                                TextInput::make('remaining_snapshot')
                                    ->label('Sisa Tagihan')
                                    ->prefix('Rp')
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('amount')
                                    ->label('Nominal Dibayar (Rp)')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(1)
                                    ->required(),
                            ])
                            ->addActionLabel('Tambah Tagihan'),

                        Placeholder::make('payment_total_preview')
                            ->label('Total Pembayaran Transaksi Ini')
                            ->content(function (callable $get): HtmlString {
                                $rows = $get('allocations') ?? [];
                                $total = 0.0;
                                foreach ($rows as $row) {
                                    $total += (float) ($row['amount'] ?? 0);
                                }

                                return new HtmlString('<span class="text-lg font-bold text-[#17365D]">'.e(Formatters::rupiah($total)).'</span>');
                            }),
                    ]),

                Section::make('3. Metode Pembayaran & Akun Kas Penerima')
                    ->columns(2)
                    ->schema([
                        Select::make('payment_method_id')
                            ->label('Metode Pembayaran')
                            ->options(fn (): array => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->toArray())
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $method = $state ? PaymentMethod::query()->find($state) : null;
                                if ($method?->default_cash_account_id) {
                                    $set('cash_account_id', $method->default_cash_account_id);
                                }
                            })
                            ->required(),

                        Select::make('cash_account_id')
                            ->label('Akun Kas / Bank Penerima')
                            ->options(fn (): array => CashAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray())
                            ->required(),

                        DatePicker::make('payment_date')
                            ->label('Tanggal Transaksi')
                            ->displayFormat('d-m-Y')
                            ->required(),

                        TextInput::make('reference_number')
                            ->label('Nomor Referensi Transfer / QRIS')
                            ->maxLength(100),

                        TextInput::make('payer_name')
                            ->label('Nama Penyetor (Opsional)')
                            ->maxLength(150),

                        Textarea::make('notes')
                            ->label('Catatan Transaksi')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submitPayment')
                ->footer([
                    Actions::make([
                        Action::make('submitPayment')
                            ->label('Simpan & Terbitkan Kuitansi')
                            ->icon(Lucide::CheckCircle2)
                            ->requiresConfirmation()
                            ->modalHeading('Konfirmasi Pembayaran')
                            ->modalDescription('Pastikan nominal pembayaran, metode, dan akun kas penerima sudah sesuai.')
                            ->submit('submitPayment'),
                    ]),
                ]),
        ]);
    }

    public function submitPayment(PaymentService $paymentService): void
    {
        $state = $this->form->getState();

        try {
            $student = Student::query()->findOrFail($state['student_id']);
            $method = PaymentMethod::query()->findOrFail($state['payment_method_id']);
            $cashAccount = CashAccount::query()->findOrFail($state['cash_account_id']);

            $allocations = collect($state['allocations'] ?? [])
                ->map(fn (array $row): array => [
                    'invoice_id' => (int) $row['invoice_id'],
                    'amount' => $row['amount'],
                ])
                ->all();

            $payment = $paymentService->processPayment(
                student: $student,
                method: $method,
                cashAccount: $cashAccount,
                allocationsInput: $allocations,
                options: [
                    'idempotency_key' => $state['idempotency_key'] ?? null,
                    'payment_date' => Carbon::parse($state['payment_date']),
                    'reference_number' => $state['reference_number'] ?? null,
                    'payer_name' => $state['payer_name'] ?? null,
                    'notes' => $state['notes'] ?? null,
                ],
            );

            Notification::make()
                ->title("Pembayaran {$payment->transaction_number} berhasil disimpan")
                ->body('Total diterima: '.Formatters::rupiah($payment->total_amount))
                ->success()
                ->actions([
                    Action::make('printReceipt')
                        ->label('Cetak Kuitansi')
                        ->url(route('payments.receipt.show', $payment), shouldOpenInNewTab: true),
                    Action::make('downloadPdf')
                        ->label('Unduh PDF')
                        ->url(route('payments.receipt.pdf', $payment), shouldOpenInNewTab: true),
                ])
                ->send();

            $this->redirect(PaymentResource::getUrl('view', ['record' => $payment]));
        } catch (InvalidArgumentException $e) {
            Notification::make()
                ->title('Transaksi ditolak')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
