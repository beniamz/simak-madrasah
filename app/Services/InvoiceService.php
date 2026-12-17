<?php

namespace App\Services;

use App\Enums\AdjustmentType;
use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\InvoiceItem;
use App\Models\PaymentType;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\InvoiceIssuedNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    /**
     * Menghasilkan nomor invoice unik secara aman di dalam transaksi database.
     */
    public function generateInvoiceNumber(?CarbonInterface $issueDate = null): string
    {
        $date = $issueDate ?? now();
        $prefix = strtoupper((string) SystemSetting::getValue('transaction_format', 'inv_prefix', 'INV'));
        $periodPrefix = "{$prefix}-{$date->format('Ym')}-";

        $lastNumber = Invoice::withTrashed()
            ->where('invoice_number', 'like', $periodPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $sequence = 1;
        if ($lastNumber) {
            $suffix = substr($lastNumber, strlen($periodPrefix));
            if (is_numeric($suffix)) {
                $sequence = ((int) $suffix) + 1;
            }
        }

        return $periodPrefix.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Membuat tagihan/invoice manual dengan snapshot nominal pada invoice_items.
     *
     * @param  array<int, array{
     *     payment_type_id: int,
     *     payment_rule_id?: ?int,
     *     payment_schedule_id?: ?int,
     *     billing_key?: ?string,
     *     item_name?: ?string,
     *     period_label?: ?string,
     *     period_month?: ?int,
     *     period_year?: ?int,
     *     original_amount: float|int|string,
     *     discount_amount?: float|int|string,
     *     allow_installment?: bool,
     *     min_installment_amount?: float|int|string|null
     * }>  $itemsData
     */
    public function createManualInvoice(
        Student $student,
        AcademicYear $academicYear,
        string $title,
        CarbonInterface $issueDate,
        CarbonInterface $dueDate,
        array $itemsData,
        ?int $classId = null,
        ?int $semesterId = null,
        ?string $notes = null,
        ?User $actor = null,
    ): Invoice {
        if ($itemsData === []) {
            throw new InvalidArgumentException('Tagihan harus memiliki minimal satu rincian item pembayaran.');
        }

        return DB::transaction(function () use (
            $student,
            $academicYear,
            $title,
            $issueDate,
            $dueDate,
            $itemsData,
            $classId,
            $semesterId,
            $notes,
            $actor,
        ): Invoice {
            $resolvedActor = $actor ?? Auth::user();
            $resolvedClassId = $classId ?? $student->enrollments()
                ->where('academic_year_id', $academicYear->getKey())
                ->value('class_id');

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->generateInvoiceNumber($issueDate),
                'student_id' => $student->getKey(),
                'academic_year_id' => $academicYear->getKey(),
                'class_id' => $resolvedClassId,
                'semester_id' => $semesterId,
                'title' => $title,
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal' => '0.00',
                'discount_amount' => '0.00',
                'adjustment_amount' => '0.00',
                'total_amount' => '0.00',
                'paid_amount' => '0.00',
                'remaining_amount' => '0.00',
                'notes' => $notes,
                'status' => InvoiceStatus::Unpaid->value,
                'created_by' => $resolvedActor?->getKey(),
            ]);

            foreach ($itemsData as $itemData) {
                $paymentType = PaymentType::query()->findOrFail($itemData['payment_type_id']);
                $original = $this->formatDecimal($itemData['original_amount']);
                $discount = $this->formatDecimal($itemData['discount_amount'] ?? 0);

                if (bccomp($original, '0.00', 2) < 0 || bccomp($discount, '0.00', 2) < 0) {
                    throw new InvalidArgumentException('Nominal tagihan dan diskon tidak boleh bernilai negatif.');
                }

                if (bccomp($discount, $original, 2) > 0) {
                    $discount = $original;
                }

                $net = bcsub($original, $discount, 2);

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->getKey(),
                    'student_id' => $student->getKey(),
                    'academic_year_id' => $academicYear->getKey(),
                    'payment_type_id' => $paymentType->getKey(),
                    'payment_rule_id' => $itemData['payment_rule_id'] ?? null,
                    'payment_schedule_id' => $itemData['payment_schedule_id'] ?? null,
                    'billing_key' => $itemData['billing_key'] ?? null,
                    'item_name' => filled($itemData['item_name'] ?? null) ? $itemData['item_name'] : $paymentType->name,
                    'period_label' => $itemData['period_label'] ?? null,
                    'period_month' => $itemData['period_month'] ?? null,
                    'period_year' => $itemData['period_year'] ?? null,
                    'original_amount' => $original,
                    'discount_amount' => $discount,
                    'adjustment_amount' => '0.00',
                    'net_amount' => $net,
                    'paid_amount' => '0.00',
                    'remaining_amount' => $net,
                    'allow_installment' => (bool) ($itemData['allow_installment'] ?? $paymentType->allow_installment),
                    'min_installment_amount' => isset($itemData['min_installment_amount']) && $itemData['min_installment_amount'] !== ''
                        ? $this->formatDecimal($itemData['min_installment_amount'])
                        : null,
                ]);
            }

            $invoice = $this->recalculateTotals($invoice);

            $this->auditLogService->log(
                action: 'invoice_created',
                description: "Menerbitkan tagihan {$invoice->invoice_number} untuk {$student->full_name} ({$student->nis}) sebesar Rp".number_format((float) $invoice->total_amount, 0, ',', '.'),
                auditable: $invoice,
                newValues: $invoice->only(['invoice_number', 'student_id', 'total_amount', 'due_date', 'status']),
                actor: $resolvedActor,
            );

            if ((bool) SystemSetting::getValue('notification', 'notify_parent_on_invoice', true)) {
                $guardians = app(ParentPortalService::class)->getNotifiableGuardianUsers($student);
                if ($guardians->isNotEmpty()) {
                    Notification::send($guardians, new InvoiceIssuedNotification($invoice->loadMissing('student')));
                }
            }

            return $invoice;
        });
    }

    /**
     * Menghitung ulang total tagihan, sisa, dan status invoice berdasarkan snapshot item & penyesuaian.
     */
    public function recalculateTotals(Invoice $invoice): Invoice
    {
        $invoice->load('items', 'adjustments');

        $subtotal = '0.00';
        $discount = '0.00';
        $itemAdjustments = '0.00';

        foreach ($invoice->items as $item) {
            $subtotal = bcadd($subtotal, $this->formatDecimal($item->original_amount), 2);
            $discount = bcadd($discount, $this->formatDecimal($item->discount_amount), 2);
            $itemAdjustments = bcadd($itemAdjustments, $this->formatDecimal($item->adjustment_amount), 2);
        }

        // Penyesuaian di level invoice (tanpa invoice_item_id) ditambahkan ke adjustment_amount
        $invoiceLevelAdjustment = '0.00';
        foreach ($invoice->adjustments->whereNull('invoice_item_id') as $adj) {
            $signed = $this->signedAdjustmentAmount($adj->adjustment_type, $adj->amount);
            $invoiceLevelAdjustment = bcadd($invoiceLevelAdjustment, $signed, 2);
        }

        $totalAdjustment = bcadd($itemAdjustments, $invoiceLevelAdjustment, 2);
        $total = bcadd(bcsub($subtotal, $discount, 2), $totalAdjustment, 2);
        if (bccomp($total, '0.00', 2) < 0) {
            $total = '0.00';
        }

        $paid = $this->formatDecimal($invoice->paid_amount);
        $remaining = bcsub($total, $paid, 2);
        if (bccomp($remaining, '0.00', 2) < 0) {
            $remaining = '0.00';
        }

        if ($invoice->status === InvoiceStatus::Cancelled) {
            $status = InvoiceStatus::Cancelled;
            $remaining = '0.00';
        } elseif (bccomp($remaining, '0.00', 2) === 0) {
            $status = InvoiceStatus::Paid;
        } elseif (bccomp($paid, '0.00', 2) > 0) {
            $status = InvoiceStatus::Partial;
        } elseif ($invoice->due_date !== null && $invoice->due_date->lt(today())) {
            $status = InvoiceStatus::Overdue;
        } else {
            $status = InvoiceStatus::Unpaid;
        }

        $invoice->forceFill([
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'adjustment_amount' => $totalAdjustment,
            'total_amount' => $total,
            'remaining_amount' => $remaining,
            'status' => $status->value,
        ])->save();

        return $invoice->fresh(['items', 'adjustments', 'student', 'schoolClass', 'academicYear']);
    }

    /**
     * Menerapkan penyesuaian tagihan yang disetujui (potongan, penambahan, atau koreksi).
     */
    public function applyAdjustment(
        Invoice $invoice,
        AdjustmentType $type,
        float|int|string $amount,
        string $reason,
        ?InvoiceItem $item = null,
        ?User $actor = null,
    ): InvoiceAdjustment {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan penyesuaian tagihan wajib diisi.');
        }

        return DB::transaction(function () use ($invoice, $type, $amount, $reason, $item, $actor): InvoiceAdjustment {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === InvoiceStatus::Cancelled) {
                throw new InvalidArgumentException('Tagihan yang sudah dibatalkan tidak dapat disesuaikan.');
            }

            $formattedAmount = $this->formatDecimal($amount);
            if ($type !== AdjustmentType::Correction && bccomp($formattedAmount, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Nominal penyesuaian harus lebih besar dari nol.');
            }

            $signedDelta = $this->signedAdjustmentAmount($type, $formattedAmount);
            $projectedTotal = bcadd($this->formatDecimal($lockedInvoice->total_amount), $signedDelta, 2);

            if (bccomp($projectedTotal, $this->formatDecimal($lockedInvoice->paid_amount), 2) < 0) {
                throw new InvalidArgumentException('Penyesuaian membuat total tagihan lebih kecil dari nominal yang sudah dibayar.');
            }

            $resolvedActor = $actor ?? Auth::user();

            if ($item !== null) {
                /** @var InvoiceItem $lockedItem */
                $lockedItem = InvoiceItem::query()
                    ->where('invoice_id', $lockedInvoice->getKey())
                    ->whereKey($item->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $newAdj = bcadd($this->formatDecimal($lockedItem->adjustment_amount), $signedDelta, 2);
                $newNet = bcadd(bcsub($this->formatDecimal($lockedItem->original_amount), $this->formatDecimal($lockedItem->discount_amount), 2), $newAdj, 2);
                $newRemaining = bcsub($newNet, $this->formatDecimal($lockedItem->paid_amount), 2);

                if (bccomp($newRemaining, '0.00', 2) < 0) {
                    throw new InvalidArgumentException('Penyesuaian item melebihi sisa tagihan item tersebut.');
                }

                $lockedItem->forceFill([
                    'adjustment_amount' => $newAdj,
                    'net_amount' => $newNet,
                    'remaining_amount' => $newRemaining,
                ])->save();
            }

            $adjustment = InvoiceAdjustment::query()->create([
                'invoice_id' => $lockedInvoice->getKey(),
                'invoice_item_id' => $item?->getKey(),
                'adjustment_type' => $type->value,
                'amount' => $formattedAmount,
                'reason' => $reason,
                'approved_by' => $resolvedActor?->getKey(),
                'approved_at' => now(),
                'created_by' => $resolvedActor?->getKey(),
            ]);

            $oldTotal = $lockedInvoice->total_amount;
            $updatedInvoice = $this->recalculateTotals($lockedInvoice);

            $this->auditLogService->log(
                action: 'invoice_adjusted',
                description: "Penyesuaian tagihan {$lockedInvoice->invoice_number}: {$type->label()}",
                auditable: $lockedInvoice,
                oldValues: ['total_amount' => $oldTotal],
                newValues: ['total_amount' => $updatedInvoice->total_amount, 'adjustment_type' => $type->value, 'amount' => $formattedAmount],
                reason: $reason,
                actor: $resolvedActor,
            );

            return $adjustment;
        });
    }

    /**
     * Membatalkan tagihan yang belum memiliki pembayaran sama sekali.
     */
    public function cancelInvoice(Invoice $invoice, string $reason, ?User $actor = null): Invoice
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan pembatalan tagihan wajib diisi.');
        }

        return DB::transaction(function () use ($invoice, $reason, $actor): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === InvoiceStatus::Cancelled) {
                throw new InvalidArgumentException('Tagihan ini sudah dibatalkan sebelumnya.');
            }

            if (bccomp($this->formatDecimal($locked->paid_amount), '0.00', 2) > 0) {
                throw new InvalidArgumentException('Tagihan yang sudah memiliki pembayaran tidak dapat dibatalkan. Gunakan mekanisme koreksi/refund.');
            }

            $resolvedActor = $actor ?? Auth::user();
            $oldStatus = $locked->status?->value;

            // Lepaskan billing_key pada item tagihan yang dibatalkan agar dapat diterbitkan ulang bila diperlukan.
            $locked->items()->update([
                'billing_key' => null,
                'remaining_amount' => '0.00',
            ]);

            $locked->forceFill([
                'status' => InvoiceStatus::Cancelled->value,
                'remaining_amount' => '0.00',
                'cancelled_at' => now(),
                'cancelled_by' => $resolvedActor?->getKey(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->auditLogService->log(
                action: 'invoice_cancelled',
                description: "Membatalkan tagihan {$locked->invoice_number}",
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => InvoiceStatus::Cancelled->value],
                reason: $reason,
                actor: $resolvedActor,
            );

            return $locked->fresh();
        });
    }

    private function signedAdjustmentAmount(AdjustmentType $type, float|int|string $amount): string
    {
        $formatted = $this->formatDecimal($amount);

        return match ($type) {
            AdjustmentType::Discount => bcmul($formatted, '-1', 2),
            AdjustmentType::Addition, AdjustmentType::Correction => $formatted,
        };
    }

    private function formatDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }
}
