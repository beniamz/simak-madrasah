<?php

namespace App\Models;

use App\Enums\FinancialPeriodStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'cash_account_id',
    'period_start',
    'period_end',
    'system_opening_balance',
    'system_closing_balance',
    'actual_closing_balance',
    'variance_amount',
    'status',
    'reconciled_by',
    'reconciled_at',
    'notes',
])]
class FinancialPeriod extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'system_opening_balance' => 'decimal:2',
            'system_closing_balance' => 'decimal:2',
            'actual_closing_balance' => 'decimal:2',
            'variance_amount' => 'decimal:2',
            'status' => FinancialPeriodStatus::class,
            'reconciled_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
