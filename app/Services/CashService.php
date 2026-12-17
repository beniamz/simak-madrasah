<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\FinancialPeriodStatus;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\FinancialPeriod;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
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

    /**
     * Mencatat kas masuk non-siswa (donasi, sumbangan, pendapatan lain).
     */
    public function recordOtherIncome(
        CashAccount $account,
        float|int|string $amount,
        string $description,
        ?CarbonInterface $transactionDate = null,
        ?User $actor = null,
    ): CashTransaction {
        if (trim($description) === '') {
            throw new InvalidArgumentException('Keterangan sumber pemasukan wajib diisi.');
        }

        return $this->recordEntry(
            account: $account,
            direction: CashDirection::In,
            sourceType: CashSourceType::OtherIncome,
            amount: $amount,
            description: $description,
            transactionDate: $transactionDate,
            actor: $actor,
        );
    }

    /**
     * Memindahkan dana antar akun kas/bank secara atomik.
     *
     * @return array{out: CashTransaction, in: CashTransaction}
     */
    public function transferBetweenAccounts(
        CashAccount $fromAccount,
        CashAccount $toAccount,
        float|int|string $amount,
        string $description,
        ?CarbonInterface $transactionDate = null,
        ?User $actor = null,
    ): array {
        if ($fromAccount->is($toAccount)) {
            throw new InvalidArgumentException('Akun kas asal dan tujuan tidak boleh sama.');
        }

        return DB::transaction(function () use ($fromAccount, $toAccount, $amount, $description, $transactionDate, $actor): array {
            $out = $this->recordEntry(
                account: $fromAccount,
                direction: CashDirection::Out,
                sourceType: CashSourceType::TransferOut,
                amount: $amount,
                description: "Transfer keluar ke {$toAccount->name}: {$description}",
                transactionDate: $transactionDate,
                actor: $actor,
            );

            $in = $this->recordEntry(
                account: $toAccount,
                direction: CashDirection::In,
                sourceType: CashSourceType::TransferIn,
                amount: $amount,
                description: "Transfer masuk dari {$fromAccount->name}: {$description}",
                transactionDate: $transactionDate,
                actor: $actor,
            );

            return ['out' => $out, 'in' => $in];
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

    /**
     * Menyusun buku kas dengan saldo awal dan saldo berjalan (running balance) akurat.
     *
     * @return array{
     *     opening_balance: string,
     *     total_in: string,
     *     total_out: string,
     *     closing_balance: string,
     *     entries: Collection<int, array{transaction: CashTransaction, running_balance: string}>
     * }
     */
    public function getLedgerWithRunningBalance(
        CashAccount $account,
        ?CarbonInterface $startDate = null,
        ?CarbonInterface $endDate = null,
    ): array {
        $baseOpening = number_format((float) $account->opening_balance, 2, '.', '');

        if ($startDate !== null) {
            $priorIn = number_format((float) $account->cashTransactions()
                ->where('status', 'posted')
                ->where('direction', CashDirection::In->value)
                ->whereDate('transaction_date', '<', $startDate->toDateString())
                ->sum('amount'), 2, '.', '');

            $priorOut = number_format((float) $account->cashTransactions()
                ->where('status', 'posted')
                ->where('direction', CashDirection::Out->value)
                ->whereDate('transaction_date', '<', $startDate->toDateString())
                ->sum('amount'), 2, '.', '');

            $openingBalance = bcsub(bcadd($baseOpening, $priorIn, 2), $priorOut, 2);
        } else {
            $openingBalance = $baseOpening;
        }

        $query = $account->cashTransactions()
            ->with('creator')
            ->where('status', 'posted')
            ->when($startDate !== null, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate->toDateString()))
            ->when($endDate !== null, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate->toDateString()))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $running = $openingBalance;
        $totalIn = '0.00';
        $totalOut = '0.00';
        $entries = collect();

        foreach ($query as $tx) {
            $amt = number_format((float) $tx->amount, 2, '.', '');
            if ($tx->direction === CashDirection::In) {
                $running = bcadd($running, $amt, 2);
                $totalIn = bcadd($totalIn, $amt, 2);
            } else {
                $running = bcsub($running, $amt, 2);
                $totalOut = bcadd($totalOut, $amt, 2);
            }

            $entries->push([
                'transaction' => $tx,
                'running_balance' => $running,
            ]);
        }

        return [
            'opening_balance' => $openingBalance,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing_balance' => $running,
            'entries' => $entries,
        ];
    }

    /**
     * Melakukan rekonsiliasi saldo sistem vs saldo aktual (fisik/rekening koran) pada periode tertentu.
     */
    public function reconcilePeriod(
        CashAccount $account,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        float|int|string $actualClosingBalance,
        ?string $notes = null,
        ?int $academicYearId = null,
        ?User $actor = null,
    ): FinancialPeriod {
        if ($periodEnd->lt($periodStart)) {
            throw new InvalidArgumentException('Tanggal akhir periode tidak boleh lebih awal dari tanggal mulai.');
        }

        $ledger = $this->getLedgerWithRunningBalance($account, $periodStart, $periodEnd);
        $actual = number_format((float) $actualClosingBalance, 2, '.', '');
        $variance = bcsub($actual, $ledger['closing_balance'], 2);
        $resolvedActor = $actor ?? Auth::user();

        $period = FinancialPeriod::query()->create([
            'academic_year_id' => $academicYearId,
            'cash_account_id' => $account->getKey(),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'system_opening_balance' => $ledger['opening_balance'],
            'system_closing_balance' => $ledger['closing_balance'],
            'actual_closing_balance' => $actual,
            'variance_amount' => $variance,
            'status' => FinancialPeriodStatus::Reconciled->value,
            'reconciled_by' => $resolvedActor?->getKey(),
            'reconciled_at' => now(),
            'notes' => $notes,
        ]);

        $this->auditLogService->log(
            action: 'cash_reconciled',
            description: "Rekonsiliasi kas {$account->name} periode {$periodStart->format('d-m-Y')} s.d. {$periodEnd->format('d-m-Y')} (selisih: Rp".number_format((float) $variance, 0, ',', '.').')',
            auditable: $period,
            newValues: [
                'system_closing_balance' => $ledger['closing_balance'],
                'actual_closing_balance' => $actual,
                'variance_amount' => $variance,
            ],
            actor: $resolvedActor,
        );

        return $period;
    }
}
