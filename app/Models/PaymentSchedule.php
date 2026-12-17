<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payment_rule_id',
    'academic_year_id',
    'semester_id',
    'period_label',
    'period_month',
    'period_year',
    'billing_date',
    'due_date',
    'is_generated',
    'generated_at',
])]
class PaymentSchedule extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'billing_date' => 'date',
            'due_date' => 'date',
            'is_generated' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    public function paymentRule(): BelongsTo
    {
        return $this->belongsTo(PaymentRule::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
