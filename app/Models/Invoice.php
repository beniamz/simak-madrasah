<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'invoice_number',
    'student_id',
    'academic_year_id',
    'class_id',
    'semester_id',
    'title',
    'issue_date',
    'due_date',
    'subtotal',
    'discount_amount',
    'adjustment_amount',
    'total_amount',
    'paid_amount',
    'remaining_amount',
    'status',
    'notes',
    'cancelled_at',
    'cancelled_by',
    'cancellation_reason',
    'created_by',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'cancelled_at' => 'datetime',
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

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(InvoiceAdjustment::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeUnsettled(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->where('remaining_amount', '>', 0);
    }

    public function isOverdue(): bool
    {
        if ($this->status === InvoiceStatus::Cancelled || $this->status === InvoiceStatus::Paid) {
            return false;
        }

        return bccomp((string) $this->remaining_amount, '0.00', 2) > 0
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function effectiveStatus(): InvoiceStatus
    {
        if ($this->isOverdue()) {
            return InvoiceStatus::Overdue;
        }

        return $this->status ?? InvoiceStatus::Unpaid;
    }

    public function daysOverdue(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->due_date->diffInDays(today());
    }

    public function paymentProgressPercent(): float
    {
        $total = (float) $this->total_amount;
        if ($total <= 0) {
            return $this->status === InvoiceStatus::Paid ? 100.0 : 0.0;
        }

        return min(100.0, round(((float) $this->paid_amount / $total) * 100, 1));
    }
}
