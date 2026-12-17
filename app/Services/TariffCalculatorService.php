<?php

namespace App\Services;

use App\Models\PaymentRule;
use App\Models\Student;
use App\Models\StudentPaymentExemption;
use Carbon\CarbonInterface;

class TariffCalculatorService
{
    /**
     * Menghitung tarif efektif beserta potongan/pembebasan siswa untuk suatu jenis pembayaran.
     *
     * @return array{
     *     rule: ?PaymentRule,
     *     exemption: ?StudentPaymentExemption,
     *     original_amount: string,
     *     discount_amount: string,
     *     net_amount: string
     * }
     */
    public function resolveForStudent(
        Student $student,
        int $paymentTypeId,
        int $academicYearId,
        ?int $classId = null,
        ?CarbonInterface $onDate = null,
    ): array {
        $resolvedClassId = $classId ?? $student->enrollments()
            ->where('academic_year_id', $academicYearId)
            ->value('class_id');

        $rule = PaymentRule::resolveApplicableRule(
            paymentTypeId: $paymentTypeId,
            academicYearId: $academicYearId,
            classId: $resolvedClassId,
            onDate: $onDate,
        );

        if (! $rule) {
            return [
                'rule' => null,
                'exemption' => null,
                'original_amount' => '0.00',
                'discount_amount' => '0.00',
                'net_amount' => '0.00',
            ];
        }

        $originalAmount = number_format((float) $rule->amount, 2, '.', '');
        $exemption = StudentPaymentExemption::resolveForStudent(
            studentId: $student->getKey(),
            academicYearId: $academicYearId,
            paymentTypeId: $paymentTypeId,
            onDate: $onDate,
        );

        $discountAmount = $exemption ? $exemption->calculateDiscountAmount($originalAmount) : '0.00';
        $netAmount = bcsub($originalAmount, $discountAmount, 2);

        return [
            'rule' => $rule,
            'exemption' => $exemption,
            'original_amount' => $originalAmount,
            'discount_amount' => $discountAmount,
            'net_amount' => bccomp($netAmount, '0.00', 2) < 0 ? '0.00' : $netAmount,
        ];
    }
}
