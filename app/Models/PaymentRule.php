<?php

namespace App\Models;

use App\Enums\PaymentFrequency;
use Carbon\CarbonInterface;
use Database\Factories\PaymentRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'payment_type_id',
    'academic_year_id',
    'class_id',
    'amount',
    'frequency',
    'effective_from',
    'effective_until',
    'default_due_day',
    'default_due_date',
    'allow_installment',
    'min_installment_amount',
    'max_installments',
    'is_active',
    'notes',
])]
class PaymentRule extends Model
{
    /** @use HasFactory<PaymentRuleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'frequency' => PaymentFrequency::class,
            'effective_from' => 'date',
            'effective_until' => 'date',
            'default_due_day' => 'integer',
            'default_due_date' => 'date',
            'allow_installment' => 'boolean',
            'min_installment_amount' => 'decimal:2',
            'max_installments' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PaymentSchedule::class);
    }

    /**
     * Mencari tarif aktif paling spesifik (prioritas target kelas spesifik lalu umum/null)
     * berdasarkan tahun ajaran dan tanggal berlaku.
     */
    public static function resolveApplicableRule(
        int $paymentTypeId,
        int $academicYearId,
        ?int $classId = null,
        ?CarbonInterface $onDate = null,
    ): ?self {
        $date = ($onDate ?? now())->toDateString();

        return static::query()
            ->where('payment_type_id', $paymentTypeId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $date);
            })
            ->where(function (Builder $query) use ($classId): void {
                $query->whereNull('class_id');
                if ($classId !== null) {
                    $query->orWhere('class_id', $classId);
                }
            })
            ->orderByRaw('CASE WHEN class_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }
}
