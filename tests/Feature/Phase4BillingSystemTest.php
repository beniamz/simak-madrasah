<?php

namespace Tests\Feature;

use App\Enums\AdjustmentType;
use App\Enums\ExemptionType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentFrequency;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentRule;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPaymentExemption;
use App\Models\User;
use App\Services\BillingService;
use App\Services\InvoiceService;
use App\Services\StudentPlacementService;
use Carbon\CarbonImmutable;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Phase4BillingSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(PaymentDefaultSeeder::class);
    }

    public function test_generate_billing_prevents_duplicates_even_when_executed_twice(): void
    {
        $year = AcademicYear::factory()->active()->create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
        $class = SchoolClass::factory()->create(['code' => 'VII-A', 'level' => 7]);

        $student1 = Student::factory()->create(['status' => StudentStatus::Active->value]);
        $student2 = Student::factory()->create(['status' => StudentStatus::Active->value]);
        $inactiveStudent = Student::factory()->create(['status' => StudentStatus::Inactive->value]);

        $placement = app(StudentPlacementService::class);
        $placement->enroll($student1, $year, $class);
        $placement->enroll($student2, $year, $class);
        $placement->enroll($inactiveStudent, $year, $class);

        $spp = PaymentType::query()->where('code', 'SPP')->firstOrFail();

        PaymentRule::query()->create([
            'payment_type_id' => $spp->id,
            'academic_year_id' => $year->id,
            'class_id' => null,
            'amount' => '150000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2026-07-01',
            'default_due_day' => 10,
            'is_active' => true,
        ]);

        $billing = app(BillingService::class);

        $firstRun = $billing->generate($year, $spp, [
            'scope' => 'all_active',
            'period_mode' => 'monthly',
            'period_month' => 12,
            'period_year' => 2026,
            'issue_date' => CarbonImmutable::parse('2026-12-01'),
            'due_date' => CarbonImmutable::parse('2026-12-10'),
        ]);

        $this->assertSame(2, $firstRun['created_count']);
        $this->assertSame(0, $firstRun['skipped_duplicate_count']);

        // Jalankan kedua kali untuk periode & jenis yang sama -> harus dilewati semua!
        $secondRun = $billing->generate($year, $spp, [
            'scope' => 'all_active',
            'period_mode' => 'monthly',
            'period_month' => 12,
            'period_year' => 2026,
            'issue_date' => CarbonImmutable::parse('2026-12-01'),
            'due_date' => CarbonImmutable::parse('2026-12-10'),
        ]);

        $this->assertSame(0, $secondRun['created_count']);
        $this->assertSame(2, $secondRun['skipped_duplicate_count']);
        $this->assertSame(2, Invoice::query()->count());
    }

    public function test_generate_billing_by_class_and_selected_students_respects_scope_and_exemptions(): void
    {
        $year = AcademicYear::factory()->active()->create(['start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
        $class7 = SchoolClass::factory()->create(['code' => 'VII-A', 'level' => 7]);
        $class8 = SchoolClass::factory()->create(['code' => 'VIII-A', 'level' => 8]);

        $s7 = Student::factory()->create(['status' => StudentStatus::Active->value]);
        $s8 = Student::factory()->create(['status' => StudentStatus::Active->value]);

        $placement = app(StudentPlacementService::class);
        $placement->enroll($s7, $year, $class7);
        $placement->enroll($s8, $year, $class8);

        $buku = PaymentType::query()->where('code', 'BUKU')->firstOrFail();

        PaymentRule::query()->create([
            'payment_type_id' => $buku->id,
            'academic_year_id' => $year->id,
            'class_id' => null,
            'amount' => '350000.00',
            'frequency' => PaymentFrequency::Yearly->value,
            'effective_from' => '2026-07-01',
            'is_active' => true,
        ]);

        StudentPaymentExemption::query()->create([
            'student_id' => $s7->id,
            'academic_year_id' => $year->id,
            'payment_type_id' => $buku->id,
            'exemption_type' => ExemptionType::FixedDiscount->value,
            'value' => '100000.00',
            'reason' => 'Keringanan Uang Buku',
            'is_active' => true,
        ]);

        $billing = app(BillingService::class);

        $classResult = $billing->generate($year, $buku, [
            'scope' => 'by_class',
            'class_id' => $class7->id,
            'period_mode' => 'yearly',
            'issue_date' => CarbonImmutable::parse('2026-08-01'),
            'due_date' => CarbonImmutable::parse('2026-08-20'),
        ]);

        $this->assertSame(1, $classResult['created_count']);
        $invoice7 = $classResult['invoices']->first();
        $this->assertSame('350000.00', $invoice7->subtotal);
        $this->assertSame('100000.00', $invoice7->discount_amount);
        $this->assertSame('250000.00', $invoice7->total_amount);
        $this->assertSame('250000.00', $invoice7->remaining_amount);

        // Generate khusus siswa s8 saja
        $selectedResult = $billing->generate($year, $buku, [
            'scope' => 'selected_students',
            'student_ids' => [$s8->id],
            'period_mode' => 'yearly',
            'issue_date' => CarbonImmutable::parse('2026-08-01'),
            'due_date' => CarbonImmutable::parse('2026-08-20'),
        ]);

        $this->assertSame(1, $selectedResult['created_count']);
        $this->assertSame('350000.00', $selectedResult['invoices']->first()->total_amount);
    }

    public function test_changing_tariff_rule_does_not_alter_existing_invoice_snapshots(): void
    {
        $year = AcademicYear::factory()->active()->create(['start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create();
        app(StudentPlacementService::class)->enroll($student, $year, $class);

        $spp = PaymentType::query()->where('code', 'SPP')->firstOrFail();
        $rule = PaymentRule::query()->create([
            'payment_type_id' => $spp->id,
            'academic_year_id' => $year->id,
            'amount' => '150000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2026-07-01',
            'is_active' => true,
        ]);

        $res = app(BillingService::class)->generate($year, $spp, [
            'scope' => 'all_active',
            'period_mode' => 'monthly',
            'period_month' => 9,
            'period_year' => 2026,
            'issue_date' => CarbonImmutable::parse('2026-09-01'),
            'due_date' => CarbonImmutable::parse('2026-09-10'),
        ]);

        $invoice = $res['invoices']->first();
        $this->assertSame('150000.00', $invoice->total_amount);

        // Ubah nominal tarif terbaru
        $rule->update(['amount' => '250000.00']);

        $invoice->refresh();
        $this->assertSame('150000.00', $invoice->total_amount);
        $this->assertSame('150000.00', $invoice->items->first()->original_amount);
    }

    public function test_invoice_adjustment_and_cancellation_rules_are_enforced(): void
    {
        $year = AcademicYear::factory()->active()->create();
        $student = Student::factory()->create();
        $gedung = PaymentType::query()->where('code', 'GEDUNG')->firstOrFail();

        $invoiceService = app(InvoiceService::class);
        $invoice = $invoiceService->createManualInvoice(
            student: $student,
            academicYear: $year,
            title: 'Uang Gedung 2026',
            issueDate: CarbonImmutable::parse('2026-12-01'),
            dueDate: CarbonImmutable::parse('2026-12-05'),
            itemsData: [[
                'payment_type_id' => $gedung->id,
                'original_amount' => '1000000.00',
                'discount_amount' => '0.00',
            ]],
        );

        // Jatuh tempo sudah lewat -> status otomatis Overdue
        $this->assertSame(InvoiceStatus::Overdue, $invoice->status);
        $this->assertGreaterThan(0, $invoice->daysOverdue());

        // Terapkan penyesuaian potongan Rp200.000
        $invoiceService->applyAdjustment(
            invoice: $invoice,
            type: AdjustmentType::Discount,
            amount: '200000.00',
            reason: 'Keringanan resmi komite madrasah',
        );

        $invoice->refresh();
        $this->assertSame('-200000.00', $invoice->adjustment_amount);
        $this->assertSame('800000.00', $invoice->total_amount);
        $this->assertSame('800000.00', $invoice->remaining_amount);

        // Batalkan tagihan yang belum dibayar dengan alasan wajib
        $cancelled = $invoiceService->cancelInvoice($invoice, 'Siswa mengundurkan diri sebelum masuk');
        $this->assertSame(InvoiceStatus::Cancelled, $cancelled->status);
        $this->assertSame('0.00', $cancelled->remaining_amount);

        // Tagihan dengan pembayaran (> 0) tidak boleh dibatalkan
        $paidInvoice = Invoice::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'total_amount' => '500000.00',
            'paid_amount' => '100000.00',
            'remaining_amount' => '400000.00',
            'status' => InvoiceStatus::Partial->value,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $invoiceService->cancelInvoice($paidInvoice, 'Coba batal');
    }

    public function test_billing_pages_and_authorization_work_correctly(): void
    {
        $bendahara = User::factory()->create();
        $bendahara->assignRole(UserRole::Bendahara->value);

        $petugas = User::factory()->create();
        $petugas->assignRole(UserRole::PetugasPembayaran->value);

        $invoice = Invoice::factory()->create();

        $this->actingAs($bendahara)->get('/admin/invoices')->assertOk();
        $this->actingAs($bendahara)->get('/admin/invoices/create')->assertOk();
        $this->actingAs($bendahara)->get("/admin/invoices/{$invoice->id}")->assertOk();
        $this->actingAs($bendahara)->get('/admin/generate-billing-page')->assertOk();
        $this->actingAs($bendahara)->get('/admin/arrears-page')->assertOk();

        // Petugas Pembayaran hanya boleh melihat daftar tagihan dan tunggakan, bukan membuat/generate/membatalkan
        $this->actingAs($petugas)->get('/admin/invoices')->assertOk();
        $this->actingAs($petugas)->get('/admin/arrears-page')->assertOk();
        $this->actingAs($petugas)->get('/admin/invoices/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/generate-billing-page')->assertForbidden();
        $this->assertFalse($petugas->can('cancel', $invoice));
    }
}
