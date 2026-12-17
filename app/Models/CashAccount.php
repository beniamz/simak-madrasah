<?php

namespace App\Models;

use App\Enums\CashAccountType;
use Database\Factories\CashAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'name',
    'account_type',
    'bank_name',
    'account_number',
    'account_holder',
    'opening_balance',
    'opening_balance_date',
    'is_active',
    'notes',
])]
class CashAccount extends Model
{
    /** @use HasFactory<CashAccountFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_type' => CashAccountType::class,
            'opening_balance' => 'decimal:2',
            'opening_balance_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function cashTransactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Menghitung saldo akhir aktual:
     * Saldo Akhir = Saldo Awal + Total Kas Masuk (posted) - Total Kas Keluar (posted).
     */
    public function currentBalance(): string
    {
        $opening = number_format((float) $this->opening_balance, 2, '.', '');

        $totalIn = number_format((float) $this->cashTransactions()
            ->where('status', 'posted')
            ->where('direction', 'in')
            ->sum('amount'), 2, '.', '');

        $totalOut = number_format((float) $this->cashTransactions()
            ->where('status', 'posted')
            ->where('direction', 'out')
            ->sum('amount'), 2, '.', '');

        return bcsub(bcadd($opening, $totalIn, 2), $totalOut, 2);
    }
}
