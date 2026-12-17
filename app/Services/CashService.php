<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CashService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function generateReferenceCode(?CarbonInterface $date = null): string
    {
        $targetDate = $date ?? now();
        $prefix = "CSH-{$targetDate->format('Ymd')}-";

        $last = CashTransaction::query()
            ->where('reference_code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('reference_code')
            ->value('reference_code');

        $seq = 1;
        if ($last) {
            $suffix = substr($last, strlen($prefix));
            if (is_numeric($suffix)) {
                $seq = ((int) $suffix) + 1;
            }
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mencatat mutasi kas masuk atau kas keluar secara atomik.
     */
    public function recordEntry(
        CashAccount $account,
        CashDirection $direction,
        CashSourceType $sourceType,
        float|int|string $amount,
        string $description,
        ?Model $sourceModel = null,
        ?CarbonInterface $transactionDate = null,
        ?User $actor = null,
        bool $allowNegativeBalance = false,
    ): CashTransaction {
        $formattedAmount = number_format((float) $amount, 2, '.', '');
        if (bccomp($formattedAmount, '0.00', 2) <= 0) {
            throw new InvalidArgumentException('Nominal mutasi kas harus lebih besar dari nol.');
        }

        return DB::transaction(function () use (
            $account,
            $direction,
            $sourceType,
            $formattedAmount,
            $description,
            $sourceModel,
            $transactionDate,
            $actor,
            $allowNegativeBalance,
        ): CashTransaction {
            /** @var CashAccount $lockedAccount */
            $lockedAccount = CashAccount::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();

            if (! $lockedAccount->is_active) {
                throw new InvalidArgumentException("Akun kas {$lockedAccount->name} sedang dinonaktifkan.");
            }

            if ($direction === CashDirection::Out && ! $allowNegativeBalance) {
                $currentBalance = $lockedAccount->currentBalance();
                if (bccomp($currentBalance, $formattedAmount, 2) < 0) {
                    throw new InvalidArgumentException("Saldo akun kas {$lockedAccount->name} tidak mencukupi.");
                }
            }

            $date = $transactionDate ?? now();
            $resolvedActor = $actor ?? Auth::user();

            $entry = CashTransaction::query()->create([
                'reference_code' => $this->generateReferenceCode($date),
                'cash_account_id' => $lockedAccount->getKey(),
                'transaction_date' => $date->toDateString(),
                'posted_at' => now(),
                'direction' => $direction->value,
                'source_type' => $sourceType->value,
                'source_model_type' => $sourceModel ? $sourceModel::class : null,
                'source_model_id' => $sourceModel?->getKey(),
                'amount' => $formattedAmount,
                'description' => $description,
                'status' => 'posted',
                'created_by' => $resolvedActor?->getKey(),
            ]);

            $this->auditLogService->log(
                action: 'cash_transaction_recorded',
                description: "{$direction->label()} {$entry->reference_code} pada {$lockedAccount->name} sebesar Rp".number_format((float) $formattedAmount, 0, ',', '.'),
                auditable: $entry,
                newValues: [
                    'cash_account_id' => $lockedAccount->getKey(),
                    'direction' => $direction->value,
                    'source_type' => $sourceType->value,
                    'amount' => $formattedAmount,
                ],
                actor: $resolvedActor,
            );

            return $entry;
        });
    }

    public function getAccountBalance(CashAccount $account): string
    {
        return $account->currentBalance();
    }

    public function getTotalCashBalance(): string
    {
        $total = '0.00';
        foreach (CashAccount::query()->where('is_active', true)->get() as $account) {
            $total = bcadd($total, $account->currentBalance(), 2);
        }

        return $total;
    }
}
