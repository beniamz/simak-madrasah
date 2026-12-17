<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentType;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    /**
     * @var array<int, string>
     */
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function __construct(
        private readonly TariffCalculatorService $tariffCalculator,
        private readonly InvoiceService $invoiceService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Generate tagihan otomatis (bulanan, tahunan, sekali bayar) per siswa, per kelas, atau seluruh siswa aktif.
     * Menggunakan billing_key unik untuk mencegah duplikasi apabila dijalankan lebih dari satu kali.
     *
     * @param  array{
     *     scope: 'all_active'|'by_class'|'selected_students',
     *     class_id?: ?int,
     *     student_ids?: array<int, int|string>,
     *     period_mode: 'monthly'|'yearly'|'one_time',
     *     period_month?: ?int,
     *     period_year?: ?int,
     *     period_label?: ?string,
     *     issue_date?: ?CarbonInterface,
     *     due_date?: ?CarbonInterface,
     *     semester_id?: ?int
     * }  $options
     * @return array{
     *     created_count: int,
     *     skipped_duplicate_count: int,
     *     skipped_no_rule_count: int,
     *     invoices: Collection<int, Invoice>
     * }
     */
    public function generate(
        AcademicYear $academicYear,
        PaymentType $paymentType,
        array $options,
        ?User $actor = null,
    ): array {
        $scope = $options['scope'] ?? 'all_active';
        $periodMode = $options['period_mode'] ?? 'monthly';
        $issueDate = $options['issue_date'] ?? now();
        $periodMonth = isset($options['period_month']) ? (int) $options['period_month'] : null;
        $periodYear = isset($options['period_year']) ? (int) $options['period_year'] : (int) $issueDate->year;

        if ($periodMode === 'monthly' && (! $periodMonth || $periodMonth < 1 || $periodMonth > 12)) {
            throw new InvalidArgumentException('Bulan periode wajib dipilih untuk generate tagihan bulanan.');
        }

        $periodKey = match ($periodMode) {
            'monthly' => sprintf('%04d-%02d', $periodYear, $periodMonth),
            'yearly' => 'yearly',
            default => 'one_time',
        };

        $periodLabel = filled($options['period_label'] ?? null)
            ? trim((string) $options['period_label'])
            : match ($periodMode) {
                'monthly' => (self::MONTH_NAMES[$periodMonth] ?? '')." {$periodYear}",
                'yearly' => "Tahun Ajaran {$academicYear->name}",
                default => $academicYear->name,
            };

        $students = $this->resolveTargetStudents($academicYear, $scope, $options);
        $resolvedActor = $actor ?? Auth::user();

        $createdCount = 0;
        $skippedDuplicate = 0;
        $skippedNoRule = 0;
        $invoices = collect();

        DB::transaction(function () use (
            $students,
            $academicYear,
            $paymentType,
            $periodKey,
            $periodLabel,
            $periodMonth,
            $periodYear,
            $issueDate,
            $options,
            $resolvedActor,
            &$createdCount,
            &$skippedDuplicate,
            &$skippedNoRule,
            &$invoices,
        ): void {
            foreach ($students as $student) {
                $billingKey = sprintf(
                    'student:%d|type:%d|year:%d|period:%s',
                    $student->getKey(),
                    $paymentType->getKey(),
                    $academicYear->getKey(),
                    $periodKey,
                );

                $alreadyBilled = InvoiceItem::query()
                    ->where('billing_key', $billingKey)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyBilled) {
                    $skippedDuplicate++;

                    continue;
                }

                $classId = $student->enrollments()
                    ->where('academic_year_id', $academicYear->getKey())
                    ->value('class_id');

                $resolved = $this->tariffCalculator->resolveForStudent(
                    student: $student,
                    paymentTypeId: $paymentType->getKey(),
                    academicYearId: $academicYear->getKey(),
                    classId: $classId,
                    onDate: $issueDate,
                );

                $rule = $resolved['rule'];
                if (! $rule) {
                    $skippedNoRule++;

                    continue;
                }

                $dueDate = $options['due_date']
                    ?? $rule->default_due_date
                    ?? ($rule->default_due_day
                        ? $issueDate->copy()->day(min(28, max(1, (int) $rule->default_due_day)))
                        : $issueDate->copy()->addDays(10));

                $invoice = $this->invoiceService->createManualInvoice(
                    student: $student,
                    academicYear: $academicYear,
                    title: "{$paymentType->name} — {$periodLabel}",
                    issueDate: $issueDate,
                    dueDate: $dueDate,
                    itemsData: [[
                        'payment_type_id' => $paymentType->getKey(),
                        'payment_rule_id' => $rule->getKey(),
                        'billing_key' => $billingKey,
                        'item_name' => $paymentType->name,
                        'period_label' => $periodLabel,
                        'period_month' => $periodMonth,
                        'period_year' => $periodYear,
                        'original_amount' => $resolved['original_amount'],
                        'discount_amount' => $resolved['discount_amount'],
                        'allow_installment' => $rule->allow_installment,
                        'min_installment_amount' => $rule->min_installment_amount,
                    ]],
                    classId: $classId,
                    semesterId: $options['semester_id'] ?? null,
                    actor: $resolvedActor,
                );

                $invoices->push($invoice);
                $createdCount++;
            }

            $this->auditLogService->log(
                action: 'billing_generated',
                description: "Generate tagihan {$paymentType->name} ({$periodLabel}): {$createdCount} dibuat, {$skippedDuplicate} duplikat dilewati, {$skippedNoRule} tanpa tarif",
                newValues: [
                    'academic_year_id' => $academicYear->getKey(),
                    'payment_type_id' => $paymentType->getKey(),
                    'period_label' => $periodLabel,
                    'created_count' => $createdCount,
                    'skipped_duplicate_count' => $skippedDuplicate,
                    'skipped_no_rule_count' => $skippedNoRule,
                ],
                actor: $resolvedActor,
            );
        });

        return [
            'created_count' => $createdCount,
            'skipped_duplicate_count' => $skippedDuplicate,
            'skipped_no_rule_count' => $skippedNoRule,
            'invoices' => $invoices,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return Collection<int, Student>
     */
    private function resolveTargetStudents(AcademicYear $academicYear, string $scope, array $options): Collection
    {
        return Student::query()
            ->where('status', StudentStatus::Active->value)
            ->when($scope === 'by_class', function (Builder $query) use ($academicYear, $options): void {
                $classId = (int) ($options['class_id'] ?? 0);
                if ($classId <= 0) {
                    throw new InvalidArgumentException('Kelas wajib dipilih untuk generate tagihan per kelas.');
                }

                $query->whereHas('enrollments', function (Builder $q) use ($academicYear, $classId): void {
                    $q->where('academic_year_id', $academicYear->getKey())
                        ->where('class_id', $classId);
                });
            })
            ->when($scope === 'selected_students', function (Builder $query) use ($options): void {
                $ids = array_filter(array_map('intval', $options['student_ids'] ?? []));
                if ($ids === []) {
                    throw new InvalidArgumentException('Pilih minimal satu siswa untuk generate tagihan.');
                }

                $query->whereIn('id', $ids);
            })
            ->orderBy('full_name')
            ->get();
    }
}
