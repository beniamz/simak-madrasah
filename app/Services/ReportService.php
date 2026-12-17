<?php

namespace App\Services;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\ExpenseStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\Formatters;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function __construct(private readonly CashService $cashService) {}

    /**
     * 1. Laporan Transaksi Pembayaran (harian/mingguan/bulanan/tahunan/petugas/metode).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getTransactionReport(array $filters): array
    {
        [$start, $end] = $this->resolveDateRange($filters);

        $query = Payment::query()
            ->with(['student.activeEnrollment.schoolClass', 'paymentMethod', 'cashAccount', 'receiver', 'allocations.invoice'])
            ->whereDate('payment_date', '>=', $start->toDateString())
            ->whereDate('payment_date', '<=', $end->toDateString())
            ->when(! ($filters['include_void'] ?? false), fn (Builder $q) => $q->where('status', '!=', PaymentStatus::Voided->value))
            ->when(filled($filters['payment_method_id'] ?? null), fn (Builder $q) => $q->where('payment_method_id', (int) $filters['payment_method_id']))
            ->when(filled($filters['received_by'] ?? null), fn (Builder $q) => $q->where('received_by', (int) $filters['received_by']))
            ->when(filled($filters['academic_year_id'] ?? null), fn (Builder $q) => $q->where('academic_year_id', (int) $filters['academic_year_id']))
            ->orderBy('payment_date')
            ->orderBy('id');

        $payments = $query->get();

        $totalGross = '0.00';
        $totalRefunded = '0.00';
        $totalNet = '0.00';
        $postedCount = 0;

        $rows = $payments->map(function (Payment $payment) use (&$totalGross, &$totalRefunded, &$totalNet, &$postedCount): array {
            $gross = $this->dec($payment->total_amount);
            $refund = $this->dec($payment->refunded_amount);
            $net = bcsub($gross, $refund, 2);

            if ($payment->status !== PaymentStatus::Voided) {
                $totalGross = bcadd($totalGross, $gross, 2);
                $totalRefunded = bcadd($totalRefunded, $refund, 2);
                $totalNet = bcadd($totalNet, $net, 2);
                $postedCount++;
            }

            $invoicesLabel = $payment->allocations->map(fn ($a) => $a->invoice?->title)->filter()->unique()->implode(', ');

            return [
                'date' => Formatters::date($payment->payment_date),
                'transaction_number' => $payment->transaction_number,
                'student_name' => ($payment->student?->full_name ?? '-').' ('.($payment->student?->nis ?? '-').')',
                'class_name' => $payment->student?->activeEnrollment?->schoolClass?->name ?? '-',
                'description' => $invoicesLabel ?: '-',
                'method' => $payment->paymentMethod?->name ?? '-',
                'receiver' => $payment->receiver?->name ?? '-',
                'status' => $payment->status->label(),
                'gross_amount' => $gross,
                'refund_amount' => $refund,
                'net_amount' => $payment->status === PaymentStatus::Voided ? '0.00' : $net,
            ];
        })->all();

        return [
            'type' => 'transactions',
            'title' => 'Laporan Transaksi Pembayaran',
            'subtitle' => 'Rekap transaksi pembayaran siswa berdasarkan transaksi yang sah (posted).',
            'period_label' => Formatters::date($start).' s.d. '.Formatters::date($end),
            'columns' => [
                ['key' => 'date', 'label' => 'Tanggal', 'align' => 'left', 'format' => 'text'],
                ['key' => 'transaction_number', 'label' => 'No. Transaksi', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'student_name', 'label' => 'Siswa (NIS)', 'align' => 'left', 'format' => 'text'],
                ['key' => 'class_name', 'label' => 'Kelas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'description', 'label' => 'Rincian Tagihan', 'align' => 'left', 'format' => 'text'],
                ['key' => 'method', 'label' => 'Metode', 'align' => 'left', 'format' => 'text'],
                ['key' => 'receiver', 'label' => 'Petugas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'left', 'format' => 'text'],
                ['key' => 'gross_amount', 'label' => 'Nominal', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'refund_amount', 'label' => 'Refund', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'net_amount', 'label' => 'Bersih', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Transaksi Sah', 'value' => (string) $postedCount, 'color' => 'primary'],
                ['label' => 'Total Nominal Masuk', 'value' => Formatters::rupiah($totalGross), 'color' => 'success'],
                ['label' => 'Total Refund', 'value' => Formatters::rupiah($totalRefunded), 'color' => 'warning'],
                ['label' => 'Total Bersih', 'value' => Formatters::rupiah($totalNet), 'color' => 'info'],
            ],
            'totals' => [
                'date' => 'TOTAL TRANSAKSI SAH',
                'gross_amount' => $totalGross,
                'refund_amount' => $totalRefunded,
                'net_amount' => $totalNet,
            ],
        ];
    }

    /**
     * 2. Laporan Pembayaran per Siswa (rekap total tagihan, dibayar, sisa & status lunas/belum lunas).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getStudentPaymentReport(array $filters): array
    {
        $academicYearId = filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null;
        $classId = filled($filters['class_id'] ?? null) ? (int) $filters['class_id'] : null;
        $settlementFilter = $filters['settlement_status'] ?? null; // 'paid' | 'unpaid' | null

        $students = Student::query()
            ->with(['enrollments' => fn ($q) => $q->when($academicYearId, fn ($sub) => $sub->where('academic_year_id', $academicYearId))->with('schoolClass')])
            ->when(filled($filters['student_id'] ?? null), fn (Builder $q) => $q->whereKey((int) $filters['student_id']))
            ->when($classId, function (Builder $q) use ($classId, $academicYearId): void {
                $q->whereHas('enrollments', function (Builder $sub) use ($classId, $academicYearId): void {
                    $sub->where('class_id', $classId)
                        ->when($academicYearId, fn (Builder $yr) => $yr->where('academic_year_id', $academicYearId));
                });
            })
            ->where('status', StudentStatus::Active->value)
            ->orderBy('full_name')
            ->get();

        $invoiceTotals = Invoice::query()
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->when($classId, fn (Builder $q) => $q->where('class_id', $classId))
            ->selectRaw('student_id, COALESCE(SUM(total_amount),0) as total_billed, COALESCE(SUM(paid_amount),0) as total_paid, COALESCE(SUM(remaining_amount),0) as total_remaining, COUNT(*) as invoice_count')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $rows = [];
        $grandBilled = '0.00';
        $grandPaid = '0.00';
        $grandRemaining = '0.00';
        $paidStudents = 0;
        $unpaidStudents = 0;

        foreach ($students as $student) {
            $agg = $invoiceTotals->get($student->getKey());
            $billed = $this->dec($agg->total_billed ?? 0);
            $paid = $this->dec($agg->total_paid ?? 0);
            $remaining = $this->dec($agg->total_remaining ?? 0);
            $invCount = (int) ($agg->invoice_count ?? 0);

            $isSettled = $invCount > 0 && bccomp($remaining, '0.00', 2) <= 0;
            $hasDebt = bccomp($remaining, '0.00', 2) > 0;

            if ($settlementFilter === 'paid' && ! $isSettled) {
                continue;
            }
            if ($settlementFilter === 'unpaid' && ! $hasDebt) {
                continue;
            }

            if ($isSettled) {
                $paidStudents++;
                $statusLabel = 'Lunas';
            } elseif ($hasDebt) {
                $unpaidStudents++;
                $statusLabel = 'Belum Lunas';
            } else {
                $statusLabel = 'Belum Ada Tagihan';
            }

            $grandBilled = bcadd($grandBilled, $billed, 2);
            $grandPaid = bcadd($grandPaid, $paid, 2);
            $grandRemaining = bcadd($grandRemaining, $remaining, 2);

            $enrollment = $student->enrollments->first();

            $rows[] = [
                'nis' => $student->nis,
                'full_name' => $student->full_name,
                'class_name' => $enrollment?->schoolClass?->name ?? '-',
                'invoice_count' => (string) $invCount,
                'total_billed' => $billed,
                'total_paid' => $paid,
                'total_remaining' => $remaining,
                'status' => $statusLabel,
            ];
        }

        $yearName = $academicYearId ? (AcademicYear::query()->find($academicYearId)?->name ?? '-') : 'Semua Tahun Ajaran';

        return [
            'type' => 'student-payments',
            'title' => 'Laporan Pembayaran Siswa',
            'subtitle' => 'Rekap kewajiban tagihan, pembayaran, dan sisa tunggakan per siswa.',
            'period_label' => 'Tahun Ajaran: '.$yearName,
            'columns' => [
                ['key' => 'nis', 'label' => 'NIS', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'full_name', 'label' => 'Nama Siswa', 'align' => 'left', 'format' => 'text'],
                ['key' => 'class_name', 'label' => 'Kelas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'invoice_count', 'label' => 'Jml Tagihan', 'align' => 'right', 'format' => 'text'],
                ['key' => 'total_billed', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_paid', 'label' => 'Total Dibayar', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_remaining', 'label' => 'Sisa Tagihan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'left', 'format' => 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Siswa Ditampilkan', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Siswa Lunas', 'value' => (string) $paidStudents, 'color' => 'success'],
                ['label' => 'Siswa Belum Lunas', 'value' => (string) $unpaidStudents, 'color' => 'warning'],
                ['label' => 'Total Terbayar', 'value' => Formatters::rupiah($grandPaid), 'color' => 'info'],
            ],
            'totals' => [
                'nis' => 'TOTAL',
                'total_billed' => $grandBilled,
                'total_paid' => $grandPaid,
                'total_remaining' => $grandRemaining,
            ],
        ];
    }

    /**
     * 3. Laporan Pembayaran per Kelas.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getClassPaymentReport(array $filters): array
    {
        $academicYearId = filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null;

        $classes = SchoolClass::query()
            ->when(filled($filters['class_id'] ?? null), fn (Builder $q) => $q->whereKey((int) $filters['class_id']))
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        $aggregates = Invoice::query()
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->when(filled($filters['start_date'] ?? null), fn (Builder $q) => $q->whereDate('issue_date', '>=', (string) $filters['start_date']))
            ->when(filled($filters['end_date'] ?? null), fn (Builder $q) => $q->whereDate('issue_date', '<=', (string) $filters['end_date']))
            ->selectRaw('class_id, COUNT(DISTINCT student_id) as student_count, COUNT(*) as invoice_count, COALESCE(SUM(total_amount),0) as total_billed, COALESCE(SUM(paid_amount),0) as total_paid, COALESCE(SUM(remaining_amount),0) as total_remaining')
            ->groupBy('class_id')
            ->get()
            ->keyBy(fn ($row): string => (string) ($row->class_id ?? 'none'));

        $rows = [];
        $grandBilled = '0.00';
        $grandPaid = '0.00';
        $grandRemaining = '0.00';

        foreach ($classes as $class) {
            $agg = $aggregates->get((string) $class->getKey());
            $billed = $this->dec($agg->total_billed ?? 0);
            $paid = $this->dec($agg->total_paid ?? 0);
            $remaining = $this->dec($agg->total_remaining ?? 0);
            $ratio = bccomp($billed, '0.00', 2) > 0
                ? number_format(((float) $paid / (float) $billed) * 100, 1).'%'
                : '0.0%';

            $grandBilled = bcadd($grandBilled, $billed, 2);
            $grandPaid = bcadd($grandPaid, $paid, 2);
            $grandRemaining = bcadd($grandRemaining, $remaining, 2);

            $rows[] = [
                'class_name' => $class->name,
                'level' => 'Tingkat '.($class->level ?? '-'),
                'student_count' => (string) ($agg->student_count ?? 0),
                'invoice_count' => (string) ($agg->invoice_count ?? 0),
                'total_billed' => $billed,
                'total_paid' => $paid,
                'total_remaining' => $remaining,
                'collection_rate' => $ratio,
            ];
        }

        $overallRate = bccomp($grandBilled, '0.00', 2) > 0
            ? number_format(((float) $grandPaid / (float) $grandBilled) * 100, 1).'%'
            : '0.0%';

        return [
            'type' => 'class-payments',
            'title' => 'Laporan Pembayaran per Kelas',
            'subtitle' => 'Perbandingan total tagihan, realisasi pembayaran, dan tingkat ketertiban per kelas.',
            'period_label' => 'Tahun Ajaran: '.($academicYearId ? (AcademicYear::query()->find($academicYearId)?->name ?? '-') : 'Semua Tahun Ajaran'),
            'columns' => [
                ['key' => 'class_name', 'label' => 'Nama Kelas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'level', 'label' => 'Tingkat', 'align' => 'left', 'format' => 'text'],
                ['key' => 'student_count', 'label' => 'Siswa Tertagih', 'align' => 'right', 'format' => 'text'],
                ['key' => 'invoice_count', 'label' => 'Jml Tagihan', 'align' => 'right', 'format' => 'text'],
                ['key' => 'total_billed', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_paid', 'label' => 'Total Terbayar', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_remaining', 'label' => 'Sisa Tunggakan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'collection_rate', 'label' => '% Tertagih', 'align' => 'right', 'format' => 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Jumlah Kelas', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Total Tagihan', 'value' => Formatters::rupiah($grandBilled), 'color' => 'info'],
                ['label' => 'Total Terbayar', 'value' => Formatters::rupiah($grandPaid), 'color' => 'success'],
                ['label' => 'Rasio Tertagih', 'value' => $overallRate, 'color' => 'warning'],
            ],
            'totals' => [
                'class_name' => 'TOTAL',
                'total_billed' => $grandBilled,
                'total_paid' => $grandPaid,
                'total_remaining' => $grandRemaining,
                'collection_rate' => $overallRate,
            ],
        ];
    }

    /**
     * 4. Laporan Pembayaran per Jenis & Kategori Pembayaran.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPaymentTypeReport(array $filters): array
    {
        $academicYearId = filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null;

        $types = PaymentType::query()
            ->with('category')
            ->when(filled($filters['payment_category_id'] ?? null), fn (Builder $q) => $q->where('payment_category_id', (int) $filters['payment_category_id']))
            ->when(filled($filters['payment_type_id'] ?? null), fn (Builder $q) => $q->whereKey((int) $filters['payment_type_id']))
            ->orderBy('name')
            ->get();

        $aggregates = InvoiceItem::query()
            ->whereHas('invoice', function (Builder $q) use ($academicYearId, $filters): void {
                $q->where('status', '!=', InvoiceStatus::Cancelled->value)
                    ->when($academicYearId, fn (Builder $yr) => $yr->where('academic_year_id', $academicYearId))
                    ->when(filled($filters['start_date'] ?? null), fn (Builder $dt) => $dt->whereDate('issue_date', '>=', (string) $filters['start_date']))
                    ->when(filled($filters['end_date'] ?? null), fn (Builder $dt) => $dt->whereDate('issue_date', '<=', (string) $filters['end_date']));
            })
            ->selectRaw('payment_type_id, COUNT(*) as item_count, COALESCE(SUM(original_amount),0) as gross_total, COALESCE(SUM(discount_amount),0) as discount_total, COALESCE(SUM(net_amount),0) as net_total, COALESCE(SUM(paid_amount),0) as paid_total, COALESCE(SUM(remaining_amount),0) as remaining_total')
            ->groupBy('payment_type_id')
            ->get()
            ->keyBy('payment_type_id');

        $rows = [];
        $grandNet = '0.00';
        $grandPaid = '0.00';
        $grandRemaining = '0.00';

        foreach ($types as $type) {
            $agg = $aggregates->get($type->getKey());
            $gross = $this->dec($agg->gross_total ?? 0);
            $discount = $this->dec($agg->discount_total ?? 0);
            $net = $this->dec($agg->net_total ?? 0);
            $paid = $this->dec($agg->paid_total ?? 0);
            $remaining = $this->dec($agg->remaining_total ?? 0);

            $grandNet = bcadd($grandNet, $net, 2);
            $grandPaid = bcadd($grandPaid, $paid, 2);
            $grandRemaining = bcadd($grandRemaining, $remaining, 2);

            $rows[] = [
                'code' => $type->code,
                'name' => $type->name,
                'category_name' => $type->category?->name ?? '-',
                'item_count' => (string) ($agg->item_count ?? 0),
                'gross_total' => $gross,
                'discount_total' => $discount,
                'net_total' => $net,
                'paid_total' => $paid,
                'remaining_total' => $remaining,
            ];
        }

        return [
            'type' => 'payment-types',
            'title' => 'Laporan Pembayaran per Jenis Pembayaran',
            'subtitle' => 'Rekap tagihan, potongan, realisasi pembayaran, dan sisa piutang menurut jenis pembayaran.',
            'period_label' => 'Tahun Ajaran: '.($academicYearId ? (AcademicYear::query()->find($academicYearId)?->name ?? '-') : 'Semua Tahun Ajaran'),
            'columns' => [
                ['key' => 'code', 'label' => 'Kode', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'name', 'label' => 'Jenis Pembayaran', 'align' => 'left', 'format' => 'text'],
                ['key' => 'category_name', 'label' => 'Kategori', 'align' => 'left', 'format' => 'text'],
                ['key' => 'item_count', 'label' => 'Jml Item', 'align' => 'right', 'format' => 'text'],
                ['key' => 'gross_total', 'label' => 'Tarif Awal', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'discount_total', 'label' => 'Diskon', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'net_total', 'label' => 'Tagihan Netto', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'paid_total', 'label' => 'Terbayar', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'remaining_total', 'label' => 'Sisa', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Jenis Pembayaran', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Total Tagihan Netto', 'value' => Formatters::rupiah($grandNet), 'color' => 'info'],
                ['label' => 'Total Terbayar', 'value' => Formatters::rupiah($grandPaid), 'color' => 'success'],
                ['label' => 'Total Sisa', 'value' => Formatters::rupiah($grandRemaining), 'color' => 'danger'],
            ],
            'totals' => [
                'code' => 'TOTAL',
                'net_total' => $grandNet,
                'paid_total' => $grandPaid,
                'remaining_total' => $grandRemaining,
            ],
        ];
    }

    /**
     * 5. Laporan Tunggakan (berbasis sisa tagihan aktual).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getArrearsReport(array $filters): array
    {
        $academicYearId = filled($filters['academic_year_id'] ?? null) ? (int) $filters['academic_year_id'] : null;

        $invoices = Invoice::query()
            ->with(['student', 'schoolClass', 'academicYear', 'items.paymentType'])
            ->unsettled()
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->when(filled($filters['class_id'] ?? null), fn (Builder $q) => $q->where('class_id', (int) $filters['class_id']))
            ->when(filled($filters['payment_type_id'] ?? null), function (Builder $q) use ($filters): void {
                $q->whereHas('items', fn (Builder $sub) => $sub->where('payment_type_id', (int) $filters['payment_type_id']));
            })
            ->when(($filters['only_overdue'] ?? false), fn (Builder $q) => $q->whereDate('due_date', '<', today()))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        $totalBilled = '0.00';
        $totalPaid = '0.00';
        $totalRemaining = '0.00';
        $overdueCount = 0;

        $rows = $invoices->map(function (Invoice $inv) use (&$totalBilled, &$totalPaid, &$totalRemaining, &$overdueCount): array {
            $billed = $this->dec($inv->total_amount);
            $paid = $this->dec($inv->paid_amount);
            $rem = $this->dec($inv->remaining_amount);
            $days = $inv->daysOverdue();
            if ($days > 0) {
                $overdueCount++;
            }

            $totalBilled = bcadd($totalBilled, $billed, 2);
            $totalPaid = bcadd($totalPaid, $paid, 2);
            $totalRemaining = bcadd($totalRemaining, $rem, 2);

            $typesLabel = $inv->items->map(fn ($item) => $item->paymentType?->name ?? $item->item_name)->unique()->implode(', ');

            return [
                'invoice_number' => $inv->invoice_number,
                'nis' => $inv->student?->nis ?? '-',
                'student_name' => $inv->student?->full_name ?? '-',
                'class_name' => $inv->schoolClass?->name ?? '-',
                'types' => $typesLabel ?: $inv->title,
                'due_date' => Formatters::date($inv->due_date),
                'overdue_days' => $days > 0 ? "{$days} hari" : 'Belum Jatuh Tempo',
                'total_amount' => $billed,
                'paid_amount' => $paid,
                'remaining_amount' => $rem,
                'status' => $inv->effectiveStatus()->label(),
            ];
        })->all();

        $delinquentStudents = $invoices->pluck('student_id')->unique()->count();

        return [
            'type' => 'arrears',
            'title' => 'Laporan Tunggakan Pembayaran Siswa',
            'subtitle' => 'Daftar tagihan belum lunas berdasarkan sisa tagihan aktual.',
            'period_label' => 'Per Tanggal: '.Formatters::date(now()),
            'columns' => [
                ['key' => 'invoice_number', 'label' => 'No. Tagihan', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'nis', 'label' => 'NIS', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'student_name', 'label' => 'Nama Siswa', 'align' => 'left', 'format' => 'text'],
                ['key' => 'class_name', 'label' => 'Kelas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'types', 'label' => 'Jenis Tagihan', 'align' => 'left', 'format' => 'text'],
                ['key' => 'due_date', 'label' => 'Jatuh Tempo', 'align' => 'left', 'format' => 'text'],
                ['key' => 'overdue_days', 'label' => 'Keterlambatan', 'align' => 'left', 'format' => 'text'],
                ['key' => 'total_amount', 'label' => 'Total Tagihan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'paid_amount', 'label' => 'Dibayar', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'remaining_amount', 'label' => 'Sisa Tunggakan', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'left', 'format' => 'text'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Total Tagihan Menunggak', 'value' => (string) count($rows), 'color' => 'warning'],
                ['label' => 'Siswa Menunggak', 'value' => (string) $delinquentStudents, 'color' => 'primary'],
                ['label' => 'Sudah Jatuh Tempo', 'value' => (string) $overdueCount, 'color' => 'danger'],
                ['label' => 'Total Tunggakan', 'value' => Formatters::rupiah($totalRemaining), 'color' => 'danger'],
            ],
            'totals' => [
                'invoice_number' => 'TOTAL TUNGGAKAN',
                'total_amount' => $totalBilled,
                'paid_amount' => $totalPaid,
                'remaining_amount' => $totalRemaining,
            ],
        ];
    }

    /**
     * 6. Laporan Pemasukan Madrasah (uang riil yang diterima: pembayaran siswa + kas masuk non-siswa).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getIncomeReport(array $filters): array
    {
        [$start, $end] = $this->resolveDateRange($filters);

        $entries = CashTransaction::query()
            ->with(['cashAccount', 'creator'])
            ->where('status', 'posted')
            ->where('direction', CashDirection::In->value)
            ->whereIn('source_type', [
                CashSourceType::StudentPayment->value,
                CashSourceType::OtherIncome->value,
            ])
            ->whereDate('transaction_date', '>=', $start->toDateString())
            ->whereDate('transaction_date', '<=', $end->toDateString())
            ->when(filled($filters['cash_account_id'] ?? null), fn (Builder $q) => $q->where('cash_account_id', (int) $filters['cash_account_id']))
            ->when(filled($filters['source_type'] ?? null), fn (Builder $q) => $q->where('source_type', (string) $filters['source_type']))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $totalStudent = '0.00';
        $totalOther = '0.00';
        $totalIncome = '0.00';

        $rows = $entries->map(function (CashTransaction $tx) use (&$totalStudent, &$totalOther, &$totalIncome): array {
            $amt = $this->dec($tx->amount);
            $totalIncome = bcadd($totalIncome, $amt, 2);

            if ($tx->source_type === CashSourceType::StudentPayment) {
                $totalStudent = bcadd($totalStudent, $amt, 2);
            } else {
                $totalOther = bcadd($totalOther, $amt, 2);
            }

            return [
                'date' => Formatters::date($tx->transaction_date),
                'reference_code' => $tx->reference_code,
                'source_type' => $tx->source_type->label(),
                'cash_account' => $tx->cashAccount?->name ?? '-',
                'description' => $tx->description,
                'creator' => $tx->creator?->name ?? '-',
                'amount' => $amt,
            ];
        })->all();

        return [
            'type' => 'income',
            'title' => 'Laporan Pemasukan Madrasah',
            'subtitle' => 'Penerimaan kas aktual dari pembayaran siswa serta sumbangan/pendapatan lain (tidak mencampur tagihan belum dibayar).',
            'period_label' => Formatters::date($start).' s.d. '.Formatters::date($end),
            'columns' => [
                ['key' => 'date', 'label' => 'Tanggal', 'align' => 'left', 'format' => 'text'],
                ['key' => 'reference_code', 'label' => 'No. Referensi', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'source_type', 'label' => 'Sumber Pemasukan', 'align' => 'left', 'format' => 'text'],
                ['key' => 'cash_account', 'label' => 'Akun Kas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'description', 'label' => 'Uraian', 'align' => 'left', 'format' => 'text'],
                ['key' => 'creator', 'label' => 'Petugas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'amount', 'label' => 'Nominal Masuk', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Jumlah Penerimaan', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Pembayaran Siswa', 'value' => Formatters::rupiah($totalStudent), 'color' => 'success'],
                ['label' => 'Pendapatan Lain/Donasi', 'value' => Formatters::rupiah($totalOther), 'color' => 'info'],
                ['label' => 'Total Pemasukan', 'value' => Formatters::rupiah($totalIncome), 'color' => 'success'],
            ],
            'totals' => [
                'date' => 'TOTAL PEMASUKAN',
                'amount' => $totalIncome,
            ],
        ];
    }

    /**
     * 7. Laporan Pengeluaran Madrasah (berstatus Posted).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getExpenseReport(array $filters): array
    {
        [$start, $end] = $this->resolveDateRange($filters);

        $expenses = Expense::query()
            ->with(['category', 'cashAccount', 'creator'])
            ->where('status', ExpenseStatus::Posted->value)
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->when(filled($filters['expense_category_id'] ?? null), fn (Builder $q) => $q->where('expense_category_id', (int) $filters['expense_category_id']))
            ->when(filled($filters['cash_account_id'] ?? null), fn (Builder $q) => $q->where('cash_account_id', (int) $filters['cash_account_id']))
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $totalExpense = '0.00';

        $rows = $expenses->map(function (Expense $exp) use (&$totalExpense): array {
            $amt = $this->dec($exp->amount);
            $totalExpense = bcadd($totalExpense, $amt, 2);

            return [
                'date' => Formatters::date($exp->expense_date),
                'expense_number' => $exp->expense_number,
                'category' => $exp->category?->name ?? '-',
                'description' => $exp->description,
                'recipient' => $exp->recipient ?? '-',
                'cash_account' => $exp->cashAccount?->name ?? '-',
                'creator' => $exp->creator?->name ?? '-',
                'amount' => $amt,
            ];
        })->all();

        $topCategory = $expenses->groupBy('expense_category_id')
            ->map(fn ($group) => [
                'name' => $group->first()->category?->name ?? '-',
                'sum' => $group->sum('amount'),
            ])
            ->sortByDesc('sum')
            ->first();

        return [
            'type' => 'expenses',
            'title' => 'Laporan Pengeluaran Madrasah',
            'subtitle' => 'Rincian pengeluaran operasional dan non-operasional yang telah disahkan (posted).',
            'period_label' => Formatters::date($start).' s.d. '.Formatters::date($end),
            'columns' => [
                ['key' => 'date', 'label' => 'Tanggal', 'align' => 'left', 'format' => 'text'],
                ['key' => 'expense_number', 'label' => 'No. Pengeluaran', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'category', 'label' => 'Kategori', 'align' => 'left', 'format' => 'text'],
                ['key' => 'description', 'label' => 'Uraian', 'align' => 'left', 'format' => 'text'],
                ['key' => 'recipient', 'label' => 'Penerima', 'align' => 'left', 'format' => 'text'],
                ['key' => 'cash_account', 'label' => 'Akun Kas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'creator', 'label' => 'Petugas', 'align' => 'left', 'format' => 'text'],
                ['key' => 'amount', 'label' => 'Nominal Keluar', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Jumlah Transaksi Keluar', 'value' => (string) count($rows), 'color' => 'primary'],
                ['label' => 'Kategori Terbesar', 'value' => $topCategory ? $topCategory['name'] : '-', 'color' => 'info'],
                ['label' => 'Nominal Kategori Terbesar', 'value' => Formatters::rupiah($topCategory['sum'] ?? 0), 'color' => 'warning'],
                ['label' => 'Total Pengeluaran', 'value' => Formatters::rupiah($totalExpense), 'color' => 'danger'],
            ],
            'totals' => [
                'date' => 'TOTAL PENGELUARAN',
                'amount' => $totalExpense,
            ],
        ];
    }

    /**
     * 8. Laporan Arus Kas & Saldo per Akun Kas/Bank.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getCashFlowReport(array $filters): array
    {
        [$start, $end] = $this->resolveDateRange($filters);

        $accounts = CashAccount::query()
            ->where('is_active', true)
            ->when(filled($filters['cash_account_id'] ?? null), fn (Builder $q) => $q->whereKey((int) $filters['cash_account_id']))
            ->orderBy('name')
            ->get();

        $totalOpening = '0.00';
        $totalIn = '0.00';
        $totalOut = '0.00';
        $totalNet = '0.00';
        $totalClosing = '0.00';

        $rows = [];
        foreach ($accounts as $account) {
            $ledger = $this->cashService->getLedgerWithRunningBalance($account, $start, $end);
            $opening = $this->dec($ledger['opening_balance']);
            $in = $this->dec($ledger['total_in']);
            $out = $this->dec($ledger['total_out']);
            $net = bcsub($in, $out, 2);
            $closing = $this->dec($ledger['closing_balance']);

            $totalOpening = bcadd($totalOpening, $opening, 2);
            $totalIn = bcadd($totalIn, $in, 2);
            $totalOut = bcadd($totalOut, $out, 2);
            $totalNet = bcadd($totalNet, $net, 2);
            $totalClosing = bcadd($totalClosing, $closing, 2);

            $rows[] = [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->account_type->label(),
                'opening_balance' => $opening,
                'total_in' => $in,
                'total_out' => $out,
                'net_change' => $net,
                'closing_balance' => $closing,
            ];
        }

        return [
            'type' => 'cash-flow',
            'title' => 'Laporan Arus Kas & Saldo per Akun',
            'subtitle' => 'Posisi saldo awal, arus masuk, arus keluar, mutasi bersih, dan saldo akhir per akun kas/bank.',
            'period_label' => Formatters::date($start).' s.d. '.Formatters::date($end),
            'columns' => [
                ['key' => 'code', 'label' => 'Kode Akun', 'align' => 'left', 'format' => 'mono'],
                ['key' => 'name', 'label' => 'Akun Kas / Bank', 'align' => 'left', 'format' => 'text'],
                ['key' => 'type', 'label' => 'Jenis', 'align' => 'left', 'format' => 'text'],
                ['key' => 'opening_balance', 'label' => 'Saldo Awal', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_in', 'label' => 'Total Masuk', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'total_out', 'label' => 'Total Keluar', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'net_change', 'label' => 'Mutasi Bersih', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'closing_balance', 'label' => 'Saldo Akhir', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Saldo Awal Periode', 'value' => Formatters::rupiah($totalOpening), 'color' => 'primary'],
                ['label' => 'Total Kas Masuk', 'value' => Formatters::rupiah($totalIn), 'color' => 'success'],
                ['label' => 'Total Kas Keluar', 'value' => Formatters::rupiah($totalOut), 'color' => 'danger'],
                ['label' => 'Saldo Akhir Seluruh Kas', 'value' => Formatters::rupiah($totalClosing), 'color' => 'info'],
            ],
            'totals' => [
                'code' => 'TOTAL KESELURUHAN',
                'opening_balance' => $totalOpening,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_change' => $totalNet,
                'closing_balance' => $totalClosing,
            ],
        ];
    }

    /**
     * 9. Laporan Keuangan Tahunan (rekap 12 bulan untuk tahun kalender terpilih).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAnnualReport(array $filters): array
    {
        $year = filled($filters['year'] ?? null) ? (int) $filters['year'] : (int) now()->year;

        $incomes = CashTransaction::query()
            ->where('status', 'posted')
            ->whereYear('transaction_date', $year)
            ->whereIn('source_type', [
                CashSourceType::StudentPayment->value,
                CashSourceType::OtherIncome->value,
            ])
            ->selectRaw('MONTH(transaction_date) as month_num, source_type, COALESCE(SUM(amount),0) as total')
            ->groupByRaw('MONTH(transaction_date), source_type')
            ->get();

        $expenses = Expense::query()
            ->where('status', ExpenseStatus::Posted->value)
            ->whereYear('expense_date', $year)
            ->selectRaw('MONTH(expense_date) as month_num, COALESCE(SUM(amount),0) as total')
            ->groupByRaw('MONTH(expense_date)')
            ->get()
            ->keyBy('month_num');

        $reversals = CashTransaction::query()
            ->where('status', 'posted')
            ->whereYear('transaction_date', $year)
            ->whereIn('source_type', [
                CashSourceType::Refund->value,
                CashSourceType::PaymentVoidReversal->value,
            ])
            ->selectRaw('MONTH(transaction_date) as month_num, COALESCE(SUM(amount),0) as total')
            ->groupByRaw('MONTH(transaction_date)')
            ->get()
            ->keyBy('month_num');

        $rows = [];
        $grandStudent = '0.00';
        $grandOther = '0.00';
        $grandReversal = '0.00';
        $grandIncome = '0.00';
        $grandExpense = '0.00';
        $grandSurplus = '0.00';

        for ($month = 1; $month <= 12; $month++) {
            $studentIn = $this->dec($incomes->where('month_num', $month)->where('source_type', CashSourceType::StudentPayment)->sum('total'));
            $otherIn = $this->dec($incomes->where('month_num', $month)->where('source_type', CashSourceType::OtherIncome)->sum('total'));
            $revOut = $this->dec($reversals->get($month)->total ?? 0);
            $netIncome = bcsub(bcadd($studentIn, $otherIn, 2), $revOut, 2);
            $expenseOut = $this->dec($expenses->get($month)->total ?? 0);
            $surplus = bcsub($netIncome, $expenseOut, 2);

            $grandStudent = bcadd($grandStudent, $studentIn, 2);
            $grandOther = bcadd($grandOther, $otherIn, 2);
            $grandReversal = bcadd($grandReversal, $revOut, 2);
            $grandIncome = bcadd($grandIncome, $netIncome, 2);
            $grandExpense = bcadd($grandExpense, $expenseOut, 2);
            $grandSurplus = bcadd($grandSurplus, $surplus, 2);

            $rows[] = [
                'month' => (self::MONTH_NAMES[$month] ?? (string) $month)." {$year}",
                'student_income' => $studentIn,
                'other_income' => $otherIn,
                'reversal_refund' => $revOut,
                'net_income' => $netIncome,
                'expense' => $expenseOut,
                'surplus' => $surplus,
            ];
        }

        return [
            'type' => 'annual',
            'title' => "Laporan Keuangan Tahunan ({$year})",
            'subtitle' => 'Rekapitulasi bulanan penerimaan bersih, pengeluaran, dan surplus/defisit kas madrasah.',
            'period_label' => "Tahun Kalender {$year}",
            'columns' => [
                ['key' => 'month', 'label' => 'Bulan', 'align' => 'left', 'format' => 'text'],
                ['key' => 'student_income', 'label' => 'Pembayaran Siswa', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'other_income', 'label' => 'Pemasukan Lain', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'reversal_refund', 'label' => 'Refund / Koreksi', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'net_income', 'label' => 'Pemasukan Bersih', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'expense', 'label' => 'Pengeluaran', 'align' => 'right', 'format' => 'currency'],
                ['key' => 'surplus', 'label' => 'Surplus / Defisit', 'align' => 'right', 'format' => 'currency'],
            ],
            'rows' => $rows,
            'summary' => [
                ['label' => 'Pembayaran Siswa', 'value' => Formatters::rupiah($grandStudent), 'color' => 'primary'],
                ['label' => 'Pemasukan Bersih', 'value' => Formatters::rupiah($grandIncome), 'color' => 'success'],
                ['label' => 'Total Pengeluaran', 'value' => Formatters::rupiah($grandExpense), 'color' => 'danger'],
                ['label' => 'Surplus / Defisit Tahunan', 'value' => Formatters::rupiah($grandSurplus), 'color' => bccomp($grandSurplus, '0.00', 2) >= 0 ? 'info' : 'danger'],
            ],
            'totals' => [
                'month' => "TOTAL TAHUN {$year}",
                'student_income' => $grandStudent,
                'other_income' => $grandOther,
                'reversal_refund' => $grandReversal,
                'net_income' => $grandIncome,
                'expense' => $grandExpense,
                'surplus' => $grandSurplus,
            ],
        ];
    }

    /**
     * Data grafik pemasukan vs pengeluaran bulanan untuk Dashboard Admin.
     *
     * @return array{labels: array<int, string>, income: array<int, float>, expense: array<int, float>}
     */
    public function getMonthlyIncomeExpenseSeries(int $year): array
    {
        $incomes = CashTransaction::query()
            ->where('status', 'posted')
            ->whereYear('transaction_date', $year)
            ->whereIn('source_type', [
                CashSourceType::StudentPayment->value,
                CashSourceType::OtherIncome->value,
            ])
            ->selectRaw('MONTH(transaction_date) as month_num, COALESCE(SUM(amount),0) as total')
            ->groupByRaw('MONTH(transaction_date)')
            ->get()
            ->keyBy('month_num');

        $expenses = Expense::query()
            ->where('status', ExpenseStatus::Posted->value)
            ->whereYear('expense_date', $year)
            ->selectRaw('MONTH(expense_date) as month_num, COALESCE(SUM(amount),0) as total')
            ->groupByRaw('MONTH(expense_date)')
            ->get()
            ->keyBy('month_num');

        $labels = [];
        $incomeSeries = [];
        $expenseSeries = [];

        for ($m = 1; $m <= 12; $m++) {
            $labels[] = substr(self::MONTH_NAMES[$m], 0, 3);
            $incomeSeries[] = (float) ($incomes->get($m)->total ?? 0);
            $expenseSeries[] = (float) ($expenses->get($m)->total ?? 0);
        }

        return [
            'labels' => $labels,
            'income' => $incomeSeries,
            'expense' => $expenseSeries,
        ];
    }

    /**
     * Data grafik tren pembayaran 14 hari terakhir (atau sesuai filter tanggal).
     *
     * @return array{labels: array<int, string>, totals: array<int, float>}
     */
    public function getPaymentTrendSeries(?CarbonInterface $startDate = null, ?CarbonInterface $endDate = null, ?int $academicYearId = null): array
    {
        $end = $endDate ? Carbon::parse($endDate) : today();
        $start = $startDate ? Carbon::parse($startDate) : $end->copy()->subDays(13);

        if ($start->diffInDays($end) > 31) {
            $start = $end->copy()->subDays(30);
        }

        $grouped = Payment::query()
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->whereDate('payment_date', '>=', $start->toDateString())
            ->whereDate('payment_date', '<=', $end->toDateString())
            ->selectRaw('DATE(payment_date) as day_key, COALESCE(SUM(total_amount - refunded_amount), 0) as total')
            ->groupByRaw('DATE(payment_date)')
            ->get()
            ->keyBy('day_key');

        $labels = [];
        $totals = [];

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('d/m');
            $totals[] = (float) ($grouped->get($key)->total ?? 0);
            $cursor->addDay();
        }

        return [
            'labels' => $labels,
            'totals' => $totals,
        ];
    }

    /**
     * Data grafik tunggakan berdasarkan kelas.
     *
     * @return array{labels: array<int, string>, totals: array<int, float>}
     */
    public function getArrearsByClassSeries(?int $academicYearId = null): array
    {
        $rows = Invoice::query()
            ->unsettled()
            ->when($academicYearId, fn (Builder $q) => $q->where('academic_year_id', $academicYearId))
            ->leftJoin('classes', 'invoices.class_id', '=', 'classes.id')
            ->selectRaw("COALESCE(classes.name, 'Tanpa Kelas') as class_name, COALESCE(SUM(invoices.remaining_amount), 0) as total")
            ->groupByRaw("COALESCE(classes.name, 'Tanpa Kelas')")
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('class_name')->all(),
            'totals' => $rows->pluck('total')->map(fn ($v): float => (float) $v)->all(),
        ];
    }

    /**
     * Data grafik pembayaran berdasarkan jenis pembayaran.
     *
     * @return array{labels: array<int, string>, totals: array<int, float>}
     */
    public function getPaymentsByTypeSeries(?int $academicYearId = null, ?CarbonInterface $startDate = null, ?CarbonInterface $endDate = null): array
    {
        $rows = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('payment_types', 'invoice_items.payment_type_id', '=', 'payment_types.id')
            ->where('invoices.status', '!=', InvoiceStatus::Cancelled->value)
            ->when($academicYearId, fn (Builder $q) => $q->where('invoices.academic_year_id', $academicYearId))
            ->when($startDate, fn (Builder $q) => $q->whereDate('invoices.issue_date', '>=', $startDate->toDateString()))
            ->when($endDate, fn (Builder $q) => $q->whereDate('invoices.issue_date', '<=', $endDate->toDateString()))
            ->selectRaw('payment_types.name as type_name, COALESCE(SUM(invoice_items.paid_amount), 0) as total')
            ->groupBy('payment_types.id', 'payment_types.name')
            ->orderByDesc('total')
            ->get();

        return [
            'labels' => $rows->pluck('type_name')->all(),
            'totals' => $rows->pluck('total')->map(fn ($v): float => (float) $v)->all(),
        ];
    }

    /**
     * Resolusi laporan berdasarkan slug kunci rute.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildByType(string $type, array $filters): array
    {
        return match ($type) {
            'transactions' => $this->getTransactionReport($filters),
            'student-payments' => $this->getStudentPaymentReport($filters),
            'class-payments' => $this->getClassPaymentReport($filters),
            'payment-types' => $this->getPaymentTypeReport($filters),
            'arrears' => $this->getArrearsReport($filters),
            'income' => $this->getIncomeReport($filters),
            'expenses' => $this->getExpenseReport($filters),
            'cash-flow' => $this->getCashFlowReport($filters),
            'annual' => $this->getAnnualReport($filters),
            default => abort(404, 'Jenis laporan tidak dikenali.'),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(array $filters): array
    {
        $start = filled($filters['start_date'] ?? null)
            ? Carbon::parse((string) $filters['start_date'])
            : now()->startOfMonth();
        $end = filled($filters['end_date'] ?? null)
            ? Carbon::parse((string) $filters['end_date'])
            : now();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    private function dec(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
