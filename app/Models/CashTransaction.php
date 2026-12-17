<?php

namespace App\Models;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'reference_code',
    'cash_account_id',
    'transaction_date',
    'posted_at',
    'direction',
    'source_type',
    'source_model_type',
    'source_model_id',
    'amount',
    'description',
    'status',
    'created_by',
])]
class CashTransaction extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'posted_at' => 'datetime',
            'direction' => CashDirection::class,
            'source_type' => CashSourceType::class,
            'amount' => 'decimal:2',
        ];
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function sourceModel(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
