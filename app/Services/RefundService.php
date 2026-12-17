<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\CashAccount;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentRefund;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RefundService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly CashService $cashService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function generateRefundNumber(?CarbonInterface $refundDate = null): string
    {
        $date = $refundDate ?? now();
        $prefix = strtoupper((string) SystemSetting::getValue('transaction_format', 'rfd_prefix', 'RFD'));
        $dayPrefix = "{$prefix}-{$date->format('Ymd')}-";

        $last = PaymentRefund::query()
            ->where('refund_number', 'like', $dayPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('refund_number')
            ->value('refund_number');

        $seq = 1;
        if ($last) {
            $suffix = substr($last, strlen($dayPrefix));
            if (is_numeric($suffix)) {
                $seq = ((int) $suffix) + 1;
            }
        }

        return $dayPrefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Memproses pengembalian dana (refund) atas transaksi pembayaran yang sah.
     */
    public function processRefund(
        Payment $payment,
        CashAccount $cashAccount,
        float|int|string $amount,
        string $reason,
        ?Invoice $invoice = null,
        ?CarbonInterface $refundDate = null,
        ?User $actor = null,
    ): PaymentRefund {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan pengembalian dana wajib diisi.');
        }

        $formattedAmount = $this->formatDecimal($amount);
        if (bccomp($formattedAmount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Nominal pengembalian dana harus lebih besar dari nol.');
        }

        return DB::transaction(function () use (
            $payment,
            $cashAccount,
            $formattedAmount,
            $reason,
            $invoice,
            $refundDate,
            $actor,
        ): PaymentRefund {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Voided) {
                throw new InvalidArgumentException('Transaksi yang sudah dibatalkan (void) tidak dapat di-refund.');
            }

            $refundable = $lockedPayment->refundableRemainingAmount();
            if (bccomp($formattedAmount, $refundable, 2) > 0) {
                throw new InvalidArgumentException('Nominal pengembalian melebihi sisa dana transaksi yang dapat dikembalikan.');
            }

            $resolvedActor = $actor ?? Auth::user();
            $date = $refundDate ?? now();

            $targetInvoiceId = $invoice?->getKey();
            if ($targetInvoiceId === null && $lockedPayment->allocations()->count() === 1) {
                $targetInvoiceId = $lockedPayment->allocations()->value('invoice_id');
            }

            $refund = PaymentRefund::query()->create([
                'refund_number' => $this->generateRefundNumber($date),
                'payment_id' => $lockedPayment->getKey(),
                'invoice_id' => $targetInvoiceId,
                'cash_account_id' => $cashAccount->getKey(),
                'refund_date' => $date->toDateString(),
                'amount' => $formattedAmount,
                'reason' => $reason,
                'status' => RefundStatus::Completed->value,
                'requested_by' => $resolvedActor?->getKey(),
                'approved_by' => $resolvedActor?->getKey(),
                'approved_at' => now(),
            ]);

            // Koreksi alokasi pada tagihan terkait bila ada
            $remainingToReverse = $formattedAmount;
            $allocations = PaymentAllocation::query()
                ->where('payment_id', $lockedPayment->getKey())
                ->when($targetInvoiceId !== null, fn ($q) => $q->where('invoice_id', $targetInvoiceId))
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $invoiceReverseMap = [];
            foreach ($allocations as $allocation) {
                if (bccomp($remainingToReverse, '0.00', 2) <= 0) {
                    break;
                }

                $netAlloc = $allocation->netAllocatedAmount();
                if (bccomp($netAlloc, '0.00', 2) <= 0) {
                    continue;
                }

                $reverse = bccomp($remainingToReverse, $netAlloc, 2) >= 0 ? $netAlloc : $remainingToReverse;
                $allocation->forceFill([
                    'reversed_amount' => bcadd($this->formatDecimal($allocation->reversed_amount), $reverse, 2),
                ])->save();

                if ($allocation->invoice_item_id) {
                    $item = InvoiceItem::query()->whereKey($allocation->invoice_item_id)->lockForUpdate()->first();
                    if ($item) {
                        $newPaid = bcsub($this->formatDecimal($item->paid_amount), $reverse, 2);
                        if (bccomp($newPaid, '0.00', 2) < 0) {
                            $newPaid = '0.00';
                        }
                        $item->forceFill([
                            'paid_amount' => $newPaid,
                            'remaining_amount' => bcsub($this->formatDecimal($item->net_amount), $newPaid, 2),
                        ])->save();
                    }
                }

                $invoiceReverseMap[$allocation->invoice_id] = bcadd(
                    $invoiceReverseMap[$allocation->invoice_id] ?? '0.00',
                    $reverse,
                    2,
                );
                $remainingToReverse = bcsub($remainingToReverse, $reverse, 2);
            }

            foreach ($invoiceReverseMap as $invId => $revAmount) {
                /** @var Invoice $lockedInvoice */
                $lockedInvoice = Invoice::query()->whereKey($invId)->lockForUpdate()->firstOrFail();
                $newPaid = bcsub($this->formatDecimal($lockedInvoice->paid_amount), $revAmount, 2);
                if (bccomp($newPaid, '0.00', 2) < 0) {
                    $newPaid = '0.00';
                }
                $lockedInvoice->forceFill(['paid_amount' => $newPaid])->save();
                $this->invoiceService->recalculateTotals($lockedInvoice);
            }

            $newRefundedTotal = bcadd($this->formatDecimal($lockedPayment->refunded_amount), $formattedAmount, 2);
            $newStatus = bccomp($newRefundedTotal, $this->formatDecimal($lockedPayment->total_amount), 2) >= 0
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded;

            $lockedPayment->forceFill([
                'refunded_amount' => $newRefundedTotal,
                'status' => $newStatus->value,
            ])->save();

            // Kurangi saldo kas melalui buku kas
            $this->cashService->recordEntry(
                account: $cashAccount,
                direction: CashDirection::Out,
                sourceType: CashSourceType::Refund,
                amount: $formattedAmount,
                description: "Pengembalian dana {$refund->refund_number} untuk transaksi {$lockedPayment->transaction_number}",
                sourceModel: $refund,
                transactionDate: $date,
                actor: $resolvedActor,
            );

            $this->auditLogService->log(
                action: 'payment_refunded',
                description: "Memproses pengembalian dana {$refund->refund_number} untuk {$lockedPayment->transaction_number} sebesar Rp".number_format((float) $formattedAmount, 0, ',', '.'),
                auditable: $refund,
                newValues: [
                    'refund_number' => $refund->refund_number,
                    'payment_id' => $lockedPayment->getKey(),
                    'amount' => $formattedAmount,
                    'payment_status' => $newStatus->value,
                ],
                reason: $reason,
                actor: $resolvedActor,
            );

            return $refund->fresh(['payment', 'invoice', 'cashAccount']);
        });
    }

    private function formatDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }
}
