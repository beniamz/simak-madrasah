<?php

namespace App\Models;

use App\Enums\ExemptionType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'academic_year_id',
    'payment_type_id',
    'discount_id',
    'exemption_type',
    'value',
    'valid_from',
    'valid_until',
    'reason',
    'approved_by',
    'is_active',
])]
class StudentPaymentExemption extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exemption_type' => ExemptionType::class,
            'value' => 'decimal:2',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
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

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function resolveForStudent(
        int $studentId,
        int $academicYearId,
        int $paymentTypeId,
        ?CarbonInterface $onDate = null,
    ): ?self {
        $date = ($onDate ?? now())->toDateString();

        return static::query()
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($paymentTypeId): void {
                $query->whereNull('payment_type_id')
                    ->orWhere('payment_type_id', $paymentTypeId);
            })
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('valid_from')
                    ->orWhereDate('valid_from', '<=', $date);
            })
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $date);
            })
            ->orderByRaw('CASE WHEN payment_type_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Menghitung nominal potongan dengan presisi dua desimal tanpa melebihi nominal dasar.
     */
    public function calculateDiscountAmount(string|float|int $baseAmount): string
    {
        $base = number_format((float) $baseAmount, 2, '.', '');
        if (bccomp($base, '0.00', 2) <= 0) {
            return '0.00';
        }

        $rawDiscount = match ($this->exemption_type) {
            ExemptionType::FullExempt => $base,
            ExemptionType::FixedDiscount => number_format((float) $this->value, 2, '.', ''),
            ExemptionType::PercentageDiscount => bcmul($base, bcdiv((string) $this->value, '100', 6), 2),
        };

        if (bccomp($rawDiscount, '0.00', 2) < 0) {
            return '0.00';
        }

        return bccomp($rawDiscount, $base, 2) > 0 ? $base : $rawDiscount;
    }
}
