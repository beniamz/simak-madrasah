<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'transaction_number',
    'idempotency_key',
    'student_id',
    'academic_year_id',
    'payment_method_id',
    'cash_account_id',
    'payment_date',
    'paid_at',
    'total_amount',
    'refunded_amount',
    'reference_number',
    'payer_name',
    'notes',
    'status',
    'received_by',
    'voided_at',
    'voided_by',
    'void_reason',
    'receipt_printed_count',
])]
class Payment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'paid_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'voided_at' => 'datetime',
            'receipt_printed_count' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    public function refundableRemainingAmount(): string
    {
        if ($this->status === PaymentStatus::Voided) {
            return '0.00';
        }

        $diff = bcsub(
            number_format((float) $this->total_amount, 2, '.', ''),
            number_format((float) $this->refunded_amount, 2, '.', ''),
            2,
        );

        return bccomp($diff, '0.00', 2) > 0 ? $diff : '0.00';
    }
}
