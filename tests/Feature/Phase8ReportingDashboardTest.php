<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CashService;
use App\Services\ExpenseService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Services\ReportService;
use App\Services\StudentPlacementService;
use Database\Seeders\FinanceDefaultSeeder;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8ReportingDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $kepala;

    private User $petugas;

    private User $guardian;

    private AcademicYear $year;

    private SchoolClass $class7A;

    private SchoolClass $class7B;

    private PaymentType $sppType;

    private PaymentType $bukuType;

    private PaymentMethod $cashMethod;

    private CashAccount $cashAccount;

    private ExpenseCategory $expenseCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            PaymentDefaultSeeder::class,
            FinanceDefaultSeeder::class,
        ]);

        $this->bendahara = User::factory()->create(['is_active' => true]);
        $this->bendahara->assignRole(UserRole::Bendahara->value);

        $this->kepala = User::factory()->create(['is_active' => true]);
        $this->kepala->assignRole(UserRole::KepalaMadrasah->value);

        $this->petugas = User::factory()->create(['is_active' => true]);
        $this->petugas->assignRole(UserRole::PetugasPembayaran->value);

        $this->guardian = User::factory()->create(['is_active' => true]);
        $this->guardian->assignRole(UserRole::OrangTua->value);

        $this->year = AcademicYear::factory()->create(['name' => '2026/2027', 'is_active' => true]);
        $this->class7A = SchoolClass::factory()->create(['name' => '7A', 'level' => 7]);
        $this->class7B = SchoolClass::factory()->create(['name' => '7B', 'level' => 7]);
        $this->sppType = PaymentType::query()->where('code', 'SPP')->firstOrFail();
        $this->bukuType = PaymentType::query()->where('code', 'BUKU')->firstOrFail();
        $this->cashMethod = PaymentMethod::query()->where('code', 'cash')->firstOrFail();
        $this->cashAccount = CashAccount::query()->where('code', 'KAS-TUNAI')->firstOrFail();
        $this->expenseCategory = ExpenseCategory::query()->firstOrFail();
    }

    public function test_reports_reconcile_accurately_with_transactions_expenses_refunds_and_cash_balance(): void
    {
        $studentA = $this->createStudentInClass('NIS-R8-01', 'Santri Satu', $this->class7A);
        $studentB = $this->createStudentInClass('NIS-R8-02', 'Santri Dua', $this->class7B);

        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);
        $refundService = app(RefundService::class);
        $cashService = app(CashService::class);
        $expenseService = app(ExpenseService::class);
        $reportService = app(ReportService::class);

        // Invoice 1: SPP 500rb (lunas penuh)
        $inv1 = $invoiceService->createManualInvoice(
            student: $studentA,
            academicYear: $this->year,
            title: 'SPP Desember 2026',
            issueDate: now(),
            dueDate: now()->addDays(5),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 500000]],
            actor: $this->bendahara,
        );

        // Invoice 2: Buku 400rb (dibayar sebagian 250rb, lalu di-refund 50rb -> dibayar efektif 200rb, sisa 200rb)
        $inv2 = $invoiceService->createManualInvoice(
            student: $studentB,
            academicYear: $this->year,
            title: 'Uang Buku 2026',
            issueDate: now(),
            dueDate: now()->subDays(3), // overdue
            itemsData: [['payment_type_id' => $this->bukuType->id, 'original_amount' => 400000]],
            actor: $this->bendahara,
        );

        $pay1 = $paymentService->processPayment(
            student: $studentA,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $inv1->id, 'amount' => 500000]],
            options: ['payment_date' => now()],
            actor: $this->bendahara,
        );

        $pay2 = $paymentService->processPayment(
            student: $studentB,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $inv2->id, 'amount' => 250000]],
            options: ['payment_date' => now()],
            actor: $this->bendahara,
        );

        // Void payment yang tidak sah tidak boleh masuk total transaksi & kas
        $payVoid = $paymentService->processPayment(
            student: $studentB,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $inv2->id, 'amount' => 50000]],
            options: ['payment_date' => now()],
            actor: $this->bendahara,
        );
        $paymentService->voidPayment($payVoid, 'Salah input uji', $this->bendahara);

        // Refund 50rb pada pay2
        $refundService->processRefund(
            payment: $pay2->fresh(),
            cashAccount: $this->cashAccount,
            amount: 50000,
            reason: 'Kelebihan bayar uji',
            refundDate: now(),
            actor: $this->bendahara,
        );

        // Pemasukan non-siswa 300rb
        $cashService->recordOtherIncome(
            account: $this->cashAccount,
            amount: 300000,
            description: 'Donasi Komite',
            transactionDate: now(),
            actor: $this->bendahara,
        );

        // Pengeluaran posted 150rb (+ pengeluaran void 100rb)
        $expenseService->createExpense(
            category: $this->expenseCategory,
            cashAccount: $this->cashAccount,
            amount: 150000,
            description: 'Pembelian ATK',
            recipient: 'Toko Alat Tulis',
            expenseDate: now(),
            actor: $this->bendahara,
        );
        $voidExp = $expenseService->createExpense(
            category: $this->expenseCategory,
            cashAccount: $this->cashAccount,
            amount: 100000,
            description: 'ATK Salah Input',
            recipient: 'Toko Alat Tulis',
            expenseDate: now(),
            actor: $this->bendahara,
        );
        $expenseService->voidExpense($voidExp, 'Salah catat', $this->bendahara);

        $dateFilters = [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ];

        // 1. Laporan Transaksi: 500rb + 250rb = 750rb gross, 50rb refund, 700rb net
        $trxReport = $reportService->getTransactionReport($dateFilters);
        $this->assertSame('750000.00', $trxReport['totals']['gross_amount']);
        $this->assertSame('50000.00', $trxReport['totals']['refund_amount']);
        $this->assertSame('700000.00', $trxReport['totals']['net_amount']);

        // 2. Laporan Pembayaran Siswa: 1 lunas, 1 belum lunas
        $studentPaid = $reportService->getStudentPaymentReport(['academic_year_id' => $this->year->id, 'settlement_status' => 'paid']);
        $this->assertCount(1, $studentPaid['rows']);
        $this->assertSame('Santri Satu', $studentPaid['rows'][0]['full_name']);

        $studentUnpaid = $reportService->getStudentPaymentReport(['academic_year_id' => $this->year->id, 'settlement_status' => 'unpaid']);
        $this->assertCount(1, $studentUnpaid['rows']);
        $this->assertSame('200000.00', $studentUnpaid['rows'][0]['total_remaining']);

        // 3. Rekap per Kelas
        $classReport = $reportService->getClassPaymentReport(['academic_year_id' => $this->year->id]);
        $this->assertSame('900000.00', $classReport['totals']['total_billed']);
        $this->assertSame('700000.00', $classReport['totals']['total_paid']);
        $this->assertSame('200000.00', $classReport['totals']['total_remaining']);

        // 4. Rekap per Jenis Pembayaran
        $typeReport = $reportService->getPaymentTypeReport(['academic_year_id' => $this->year->id]);
        $this->assertSame('900000.00', $typeReport['totals']['net_total']);
        $this->assertSame('700000.00', $typeReport['totals']['paid_total']);
        $this->assertSame('200000.00', $typeReport['totals']['remaining_total']);

        // 5. Rekap Tunggakan
        $arrearsReport = $reportService->getArrearsReport(['academic_year_id' => $this->year->id]);
        $this->assertCount(1, $arrearsReport['rows']);
        $this->assertSame('200000.00', $arrearsReport['totals']['remaining_amount']);

        // 6. Laporan Pemasukan & Pengeluaran
        $incomeReport = $reportService->getIncomeReport($dateFilters);
        $this->assertSame('1100000.00', $incomeReport['totals']['amount']); // 500 + 250 + 50 (pre-void) + 300 donasi

        $expenseReport = $reportService->getExpenseReport($dateFilters);
        $this->assertCount(1, $expenseReport['rows']);
        $this->assertSame('150000.00', $expenseReport['totals']['amount']);

        // 7. Rekonsiliasi Arus Kas === CashService::getTotalCashBalance()
        // Net kas = 500rb + 250rb - 50rb (refund) + 300rb (donasi) - 150rb (ATK) = 850rb
        $cashFlowReport = $reportService->getCashFlowReport($dateFilters);
        $this->assertSame('850000.00', $cashFlowReport['totals']['closing_balance']);
        $this->assertSame($cashService->getTotalCashBalance(), $cashFlowReport['totals']['closing_balance']);

        // 8. Laporan Tahunan
        $annualReport = $reportService->getAnnualReport(['year' => now()->year]);
        $this->assertCount(12, $annualReport['rows']);
        // Pembayaran siswa gross (500 + 250 + 50) + donasi (300) - reversal/refund (50 void + 50 refund) - 150 expense = 850rb
        $this->assertSame('850000.00', $annualReport['totals']['surplus']);

        // 9. Dashboard chart series match actual values
        $monthlySeries = $reportService->getMonthlyIncomeExpenseSeries((int) now()->year);
        $this->assertCount(12, $monthlySeries['labels']);
        $this->assertSame(150000.0, $monthlySeries['expense'][now()->month - 1]);

        $arrearsSeries = $reportService->getArrearsByClassSeries($this->year->id);
        $this->assertSame(['7B'], $arrearsSeries['labels']);
        $this->assertSame([200000.0], $arrearsSeries['totals']);
    }

    public function test_admin_can_access_all_report_pages_exports_and_dashboard_with_role_guards(): void
    {
        $student = $this->createStudentInClass('NIS-R8-AUTH', 'Siswa Uji Laporan', $this->class7A);
        app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $this->year,
            title: 'SPP Desember',
            issueDate: now(),
            dueDate: now()->addDays(7),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 300000]],
            actor: $this->bendahara,
        );

        // Dashboard renders cleanly for Bendahara & Kepala Madrasah
        $this->actingAs($this->bendahara)->get('/admin')->assertOk();
        $this->actingAs($this->kepala)->get('/admin')->assertOk();

        $allTypes = [
            'transactions',
            'student-payments',
            'class-payments',
            'payment-types',
            'arrears',
            'income',
            'expenses',
            'cash-flow',
            'annual',
        ];

        // Kepala Madrasah can print, download PDF, and download Excel for all 9 reports
        foreach ($allTypes as $type) {
            $this->actingAs($this->kepala)->get(route('admin.reports.print', ['type' => $type]))->assertOk();

            $pdf = $this->actingAs($this->kepala)->get(route('admin.reports.pdf', ['type' => $type]));
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

            $excel = $this->actingAs($this->kepala)->get(route('admin.reports.excel', ['type' => $type]));
            $excel->assertOk();
        }

        // Petugas Pembayaran allowed only on payment/transaction/arrears reports, blocked on keuangan reports
        $this->actingAs($this->petugas)->get(route('admin.reports.print', ['type' => 'transactions']))->assertOk();
        $this->actingAs($this->petugas)->get(route('admin.reports.print', ['type' => 'expenses']))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('admin.reports.pdf', ['type' => 'cash-flow']))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('admin.reports.excel', ['type' => 'annual']))->assertForbidden();

        // Guardian blocked from all admin report exports
        $this->actingAs($this->guardian)->get(route('admin.reports.print', ['type' => 'transactions']))->assertForbidden();
    }

    private function createStudentInClass(string $nis, string $name, SchoolClass $class): Student
    {
        $student = Student::factory()->create([
            'nis' => $nis,
            'full_name' => $name,
        ]);

        app(StudentPlacementService::class)->enroll(
            student: $student,
            academicYear: $this->year,
            schoolClass: $class,
        );

        return $student;
    }
}
