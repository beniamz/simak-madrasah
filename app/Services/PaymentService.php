<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\CashAccount;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\PaymentRecordedNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly CashService $cashService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Menghasilkan nomor transaksi unik TRX-YYYYMMDD-XXXX secara aman terhadap konkurensi.
     */
    public function generateTransactionNumber(?CarbonInterface $paymentDate = null): string
    {
        $date = $paymentDate ?? now();
        $prefix = strtoupper((string) SystemSetting::getValue('transaction_format', 'trx_prefix', 'TRX'));
        $dayPrefix = "{$prefix}-{$date->format('Ymd')}-";

        $lastNumber = Payment::query()
            ->where('transaction_number', 'like', $dayPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('transaction_number')
            ->value('transaction_number');

        $sequence = 1;
        if ($lastNumber) {
            $suffix = substr($lastNumber, strlen($dayPrefix));
            if (is_numeric($suffix)) {
                $sequence = ((int) $suffix) + 1;
            }
        }

        return $dayPrefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Memproses transaksi pembayaran siswa (lunas, sebagian/cicilan, maupun multi-tagihan)
     * secara atomik dengan penguncian baris dan idempotensi.
     *
     * @param  array<int, array{invoice_id: int, amount: float|int|string}>  $allocationsInput
     * @param  array{
     *     idempotency_key?: ?string,
     *     payment_date?: ?CarbonInterface,
     *     reference_number?: ?string,
     *     payer_name?: ?string,
     *     notes?: ?string,
     *     academic_year_id?: ?int
     * }  $options
     */
    public function processPayment(
        Student $student,
        PaymentMethod $method,
        CashAccount $cashAccount,
        array $allocationsInput,
        array $options = [],
        ?User $actor = null,
    ): Payment {
        if ($allocationsInput === []) {
            throw new InvalidArgumentException('Pilih minimal satu tagihan yang akan dibayar.');
        }

        $normalizedAllocations = collect($allocationsInput)
            ->map(fn (array $row): array => [
                'invoice_id' => (int) $row['invoice_id'],
                'amount' => $this->formatDecimal($row['amount'] ?? 0),
            ])
            ->sortBy('invoice_id')
            ->values();

        foreach ($normalizedAllocations as $row) {
            if (bccomp($row['amount'], '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Nominal pembayaran harus lebih besar dari nol.');
            }
        }

        if ($normalizedAllocations->pluck('invoice_id')->duplicates()->isNotEmpty()) {
            throw new InvalidArgumentException('Tagihan tidak boleh dipilih dua kali dalam satu transaksi.');
        }

        return DB::transaction(function () use (
            $student,
            $method,
            $cashAccount,
            $normalizedAllocations,
            $options,
            $actor,
        ): Payment {
            $idempotencyKey = filled($options['idempotency_key'] ?? null)
                ? trim((string) $options['idempotency_key'])
                : null;

            if ($idempotencyKey !== null) {
                $existing = Payment::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return $existing->load(['student', 'paymentMethod', 'cashAccount', 'allocations.invoice', 'receiver']);
                }
            }

            if (! $method->is_active) {
                throw new InvalidArgumentException("Metode pembayaran {$method->name} sedang nonaktif.");
            }

            if ($method->requires_reference && blank($options['reference_number'] ?? null)) {
                throw new InvalidArgumentException("Metode {$method->name} memerlukan nomor referensi transaksi.");
            }

            $paymentDate = $options['payment_date'] ?? now();
            $resolvedActor = $actor ?? Auth::user();
            if (! $resolvedActor) {
                throw new InvalidArgumentException('Petugas penerima transaksi wajib teridentifikasi.');
            }

            $lockedInvoices = [];
            $totalAmount = '0.00';

            foreach ($normalizedAllocations as $row) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()
                    ->whereKey($row['invoice_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $invoice->student_id !== (int) $student->getKey()) {
                    throw new InvalidArgumentException("Tagihan {$invoice->invoice_number} bukan milik siswa {$student->full_name}.");
                }

                if ($invoice->status === InvoiceStatus::Cancelled) {
                    throw new InvalidArgumentException("Tagihan {$invoice->invoice_number} sudah dibatalkan.");
                }

                $remaining = $this->formatDecimal($invoice->remaining_amount);
                if (bccomp($remaining, '0.00', 2) <= 0) {
                    throw new InvalidArgumentException("Tagihan {$invoice->invoice_number} sudah lunas.");
                }

                if (bccomp($row['amount'], $remaining, 2) > 0) {
                    throw new InvalidArgumentException("Nominal pembayaran melebihi sisa tagihan {$invoice->invoice_number}.");
                }

                // Validasi minimal nominal cicilan jika ditentukan oleh aturan item & pembayaran sebagian
                if (bccomp($row['amount'], $remaining, 2) < 0) {
                    $minInstallment = $invoice->items()
                        ->where('remaining_amount', '>', 0)
                        ->whereNotNull('min_installment_amount')
                        ->max('min_installment_amount');

                    if ($minInstallment !== null && bccomp($remaining, $this->formatDecimal($minInstallment), 2) > 0) {
                        if (bccomp($row['amount'], $this->formatDecimal($minInstallment), 2) < 0) {
                            throw new InvalidArgumentException(
                                "Minimal cicilan untuk {$invoice->invoice_number} adalah Rp".number_format((float) $minInstallment, 0, ',', '.').'.',
                            );
                        }
                    }
                }

                $lockedInvoices[$invoice->getKey()] = $invoice;
                $totalAmount = bcadd($totalAmount, $row['amount'], 2);
            }

            $academicYearId = $options['academic_year_id']
                ?? reset($lockedInvoices)->academic_year_id;

            $payment = Payment::query()->create([
                'transaction_number' => $this->generateTransactionNumber($paymentDate),
                'idempotency_key' => $idempotencyKey,
                'student_id' => $student->getKey(),
                'academic_year_id' => $academicYearId,
                'payment_method_id' => $method->getKey(),
                'cash_account_id' => $cashAccount->getKey(),
                'payment_date' => $paymentDate->toDateString(),
                'paid_at' => now(),
                'total_amount' => $totalAmount,
                'refunded_amount' => '0.00',
                'reference_number' => $options['reference_number'] ?? null,
                'payer_name' => $options['payer_name'] ?? null,
                'notes' => $options['notes'] ?? null,
                'status' => PaymentStatus::Posted->value,
                'received_by' => $resolvedActor->getKey(),
                'receipt_printed_count' => 0,
            ]);

            foreach ($normalizedAllocations as $row) {
                $invoice = $lockedInvoices[$row['invoice_id']];
                $allocRemaining = $row['amount'];

                // Distribusikan alokasi ke item-item invoice yang belum lunas
                $items = InvoiceItem::query()
                    ->where('invoice_id', $invoice->getKey())
                    ->where('remaining_amount', '>', 0)
                    ->lockForUpdate()
                    ->orderBy('id')
                    ->get();

                if ($items->isEmpty()) {
                    PaymentAllocation::query()->create([
                        'payment_id' => $payment->getKey(),
                        'invoice_id' => $invoice->getKey(),
                        'invoice_item_id' => null,
                        'allocated_amount' => $row['amount'],
                        'reversed_amount' => '0.00',
                    ]);
                } else {
                    foreach ($items as $item) {
                        if (bccomp($allocRemaining, '0.00', 2) <= 0) {
                            break;
                        }

                        $itemRem = $this->formatDecimal($item->remaining_amount);
                        $take = bccomp($allocRemaining, $itemRem, 2) >= 0 ? $itemRem : $allocRemaining;

                        $item->forceFill([
                            'paid_amount' => bcadd($this->formatDecimal($item->paid_amount), $take, 2),
                            'remaining_amount' => bcsub($itemRem, $take, 2),
                        ])->save();

                        PaymentAllocation::query()->create([
                            'payment_id' => $payment->getKey(),
                            'invoice_id' => $invoice->getKey(),
                            'invoice_item_id' => $item->getKey(),
                            'allocated_amount' => $take,
                            'reversed_amount' => '0.00',
                        ]);

                        $allocRemaining = bcsub($allocRemaining, $take, 2);
                    }
                }

                $invoice->forceFill([
                    'paid_amount' => bcadd($this->formatDecimal($invoice->paid_amount), $row['amount'], 2),
                ])->save();

                $this->invoiceService->recalculateTotals($invoice);
            }

            // Pencatatan kas masuk otomatis (tanpa pencatatan ganda)
            $this->cashService->recordEntry(
                account: $cashAccount,
                direction: CashDirection::In,
                sourceType: CashSourceType::StudentPayment,
                amount: $totalAmount,
                description: "Penerimaan pembayaran {$payment->transaction_number} a.n. {$student->full_name} ({$student->nis})",
                sourceModel: $payment,
                transactionDate: $paymentDate,
                actor: $resolvedActor,
            );

            $this->auditLogService->log(
                action: 'payment_created',
                description: "Mencatat transaksi pembayaran {$payment->transaction_number} dari {$student->full_name} sebesar Rp".number_format((float) $totalAmount, 0, ',', '.'),
                auditable: $payment,
                newValues: [
                    'transaction_number' => $payment->transaction_number,
                    'student_id' => $student->getKey(),
                    'total_amount' => $totalAmount,
                    'payment_method_id' => $method->getKey(),
                    'cash_account_id' => $cashAccount->getKey(),
                ],
                actor: $resolvedActor,
            );

            $freshPayment = $payment->fresh(['student', 'paymentMethod', 'cashAccount', 'allocations.invoice', 'receiver']);

            if ((bool) SystemSetting::getValue('notification', 'notify_parent_on_payment', true)) {
                $guardians = app(ParentPortalService::class)->getNotifiableGuardianUsers($student);
                if ($guardians->isNotEmpty()) {
                    Notification::send($guardians, new PaymentRecordedNotification($freshPayment));
                }
            }

            return $freshPayment;
        });
    }

    /**
     * Membatalkan (void) transaksi pembayaran yang sah dengan alasan wajib,
     * membalik alokasi tagihan dan mencatat koreksi keluar pada buku kas.
     */
    public function voidPayment(Payment $payment, string $reason, ?User $actor = null): Payment
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan pembatalan transaksi wajib diisi.');
        }

        return DB::transaction(function () use ($payment, $reason, $actor): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Voided) {
                throw new InvalidArgumentException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            if (bccomp($this->formatDecimal($lockedPayment->refunded_amount), '0.00', 2) > 0) {
                throw new InvalidArgumentException('Transaksi yang sudah memiliki pengembalian dana (refund) tidak dapat di-void.');
            }

            $resolvedActor = $actor ?? Auth::user();
            $allocations = PaymentAllocation::query()
                ->where('payment_id', $lockedPayment->getKey())
                ->lockForUpdate()
                ->get();

            $invoiceTotalsToReverse = [];

            foreach ($allocations as $allocation) {
                $netAlloc = $allocation->netAllocatedAmount();
                if (bccomp($netAlloc, '0.00', 2) <= 0) {
                    continue;
                }

                $allocation->forceFill([
                    'reversed_amount' => bcadd($this->formatDecimal($allocation->reversed_amount), $netAlloc, 2),
                ])->save();

                if ($allocation->invoice_item_id) {
                    $item = InvoiceItem::query()->whereKey($allocation->invoice_item_id)->lockForUpdate()->first();
                    if ($item) {
                        $newPaid = bcsub($this->formatDecimal($item->paid_amount), $netAlloc, 2);
                        if (bccomp($newPaid, '0.00', 2) < 0) {
                            $newPaid = '0.00';
                        }
                        $item->forceFill([
                            'paid_amount' => $newPaid,
                            'remaining_amount' => bcsub($this->formatDecimal($item->net_amount), $newPaid, 2),
                        ])->save();
                    }
                }

                $invoiceId = $allocation->invoice_id;
                $invoiceTotalsToReverse[$invoiceId] = bcadd(
                    $invoiceTotalsToReverse[$invoiceId] ?? '0.00',
                    $netAlloc,
                    2,
                );
            }

            foreach ($invoiceTotalsToReverse as $invoiceId => $reverseAmount) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()->whereKey($invoiceId)->lockForUpdate()->firstOrFail();
                $newPaid = bcsub($this->formatDecimal($invoice->paid_amount), $reverseAmount, 2);
                if (bccomp($newPaid, '0.00', 2) < 0) {
                    $newPaid = '0.00';
                }

                $invoice->forceFill(['paid_amount' => $newPaid])->save();
                $this->invoiceService->recalculateTotals($invoice);
            }

            $oldStatus = $lockedPayment->status?->value;
            $lockedPayment->forceFill([
                'status' => PaymentStatus::Voided->value,
                'voided_at' => now(),
                'voided_by' => $resolvedActor?->getKey(),
                'void_reason' => $reason,
            ])->save();

            // Catat jurnal pembalik di buku kas
            $this->cashService->recordEntry(
                account: $lockedPayment->cashAccount,
                direction: CashDirection::Out,
                sourceType: CashSourceType::PaymentVoidReversal,
                amount: $lockedPayment->total_amount,
                description: "Koreksi pembatalan (void) transaksi {$lockedPayment->transaction_number}",
                sourceModel: $lockedPayment,
                transactionDate: now(),
                actor: $resolvedActor,
                allowNegativeBalance: true,
            );

            $this->auditLogService->log(
                action: 'payment_voided',
                description: "Membatalkan (void) transaksi {$lockedPayment->transaction_number}",
                auditable: $lockedPayment,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => PaymentStatus::Voided->value],
                reason: $reason,
                actor: $resolvedActor,
            );

            return $lockedPayment->fresh(['student', 'paymentMethod', 'cashAccount', 'allocations.invoice']);
        });
    }

    private function formatDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }
}
