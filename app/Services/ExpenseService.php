<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\ExpenseStatus;
use App\Models\Attachment;
use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class ExpenseService
{
    public function __construct(
        private readonly CashService $cashService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function generateExpenseNumber(?CarbonInterface $expenseDate = null): string
    {
        $date = $expenseDate ?? now();
        $prefix = strtoupper((string) SystemSetting::getValue('transaction_format', 'exp_prefix', 'EXP'));
        $dayPrefix = "{$prefix}-{$date->format('Ymd')}-";

        $last = Expense::query()
            ->where('expense_number', 'like', $dayPrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('expense_number')
            ->value('expense_number');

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
     * Mencatat pengeluaran madrasah dan mengurangi saldo akun kas secara atomik.
     */
    public function createExpense(
        ExpenseCategory $category,
        CashAccount $cashAccount,
        float|int|string $amount,
        string $description,
        string $recipient,
        ?CarbonInterface $expenseDate = null,
        ?int $academicYearId = null,
        ?string $attachmentPath = null,
        ?User $actor = null,
    ): Expense {
        $formattedAmount = number_format((float) $amount, 2, '.', '');
        if (bccomp($formattedAmount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Nominal pengeluaran harus lebih besar dari nol.');
        }

        return DB::transaction(function () use (
            $category,
            $cashAccount,
            $formattedAmount,
            $description,
            $recipient,
            $expenseDate,
            $academicYearId,
            $attachmentPath,
            $actor,
        ): Expense {
            $date = $expenseDate ?? now();
            $resolvedActor = $actor ?? Auth::user();
            if (! $resolvedActor) {
                throw new InvalidArgumentException('Petugas pencatat pengeluaran wajib teridentifikasi.');
            }

            $expense = Expense::query()->create([
                'expense_number' => $this->generateExpenseNumber($date),
                'expense_category_id' => $category->getKey(),
                'cash_account_id' => $cashAccount->getKey(),
                'academic_year_id' => $academicYearId,
                'expense_date' => $date->toDateString(),
                'description' => $description,
                'recipient' => $recipient,
                'amount' => $formattedAmount,
                'status' => ExpenseStatus::Posted->value,
                'created_by' => $resolvedActor->getKey(),
                'approved_by' => $resolvedActor->getKey(),
            ]);

            if (filled($attachmentPath) && Storage::disk('local')->exists($attachmentPath)) {
                Attachment::query()->create([
                    'attachable_type' => Expense::class,
                    'attachable_id' => $expense->getKey(),
                    'disk' => 'local',
                    'path' => $attachmentPath,
                    'original_name' => basename($attachmentPath),
                    'mime_type' => Storage::disk('local')->mimeType($attachmentPath) ?: 'application/octet-stream',
                    'size' => Storage::disk('local')->size($attachmentPath),
                    'uploaded_by' => $resolvedActor->getKey(),
                ]);
            }

            // Kurangi saldo akun kas yang dipilih
            $this->cashService->recordEntry(
                account: $cashAccount,
                direction: CashDirection::Out,
                sourceType: CashSourceType::Expense,
                amount: $formattedAmount,
                description: "Pengeluaran {$expense->expense_number} ({$category->name}): {$description}",
                sourceModel: $expense,
                transactionDate: $date,
                actor: $resolvedActor,
            );

            $this->auditLogService->log(
                action: 'expense_created',
                description: "Mencatat pengeluaran {$expense->expense_number} ({$category->name}) sebesar Rp".number_format((float) $formattedAmount, 0, ',', '.'),
                auditable: $expense,
                newValues: [
                    'expense_number' => $expense->expense_number,
                    'cash_account_id' => $cashAccount->getKey(),
                    'amount' => $formattedAmount,
                    'recipient' => $recipient,
                ],
                actor: $resolvedActor,
            );

            return $expense->fresh(['category', 'cashAccount', 'attachments']);
        });
    }

    /**
     * Membatalkan (void) pengeluaran dengan alasan wajib dan mengembalikan saldo kas.
     */
    public function voidExpense(Expense $expense, string $reason, ?User $actor = null): Expense
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('Alasan pembatalan pengeluaran wajib diisi.');
        }

        return DB::transaction(function () use ($expense, $reason, $actor): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()->whereKey($expense->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === ExpenseStatus::Voided) {
                throw new InvalidArgumentException('Pengeluaran ini sudah dibatalkan sebelumnya.');
            }

            $resolvedActor = $actor ?? Auth::user();
            $locked->forceFill([
                'status' => ExpenseStatus::Voided->value,
                'voided_at' => now(),
                'voided_by' => $resolvedActor?->getKey(),
                'void_reason' => $reason,
            ])->save();

            $this->cashService->recordEntry(
                account: $locked->cashAccount,
                direction: CashDirection::In,
                sourceType: CashSourceType::ExpenseVoidReversal,
                amount: $locked->amount,
                description: "Koreksi pembatalan (void) pengeluaran {$locked->expense_number}",
                sourceModel: $locked,
                transactionDate: now(),
                actor: $resolvedActor,
            );

            $this->auditLogService->log(
                action: 'expense_voided',
                description: "Membatalkan pengeluaran {$locked->expense_number}",
                auditable: $locked,
                oldValues: ['status' => ExpenseStatus::Posted->value],
                newValues: ['status' => ExpenseStatus::Voided->value],
                reason: $reason,
                actor: $resolvedActor,
            );

            return $locked->fresh();
        });
    }
}
