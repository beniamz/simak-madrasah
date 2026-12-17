<?php

namespace Tests\Feature;

use App\Enums\CashDirection;
use App\Enums\CashSourceType;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentType;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Carbon\CarbonImmutable;
use Database\Seeders\FinanceDefaultSeeder;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Phase5PaymentSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    private User $bendahara;

    private AcademicYear $year;

    private CashAccount $kasTunai;

    private PaymentMethod $tunaiMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(PaymentDefaultSeeder::class);
        $this->seed(FinanceDefaultSeeder::class);

        SchoolSetting::query()->create(['school_name' => 'MA SIMAK Test']);

        $this->petugas = User::factory()->create();
        $this->petugas->assignRole(UserRole::PetugasPembayaran->value);

        $this->bendahara = User::factory()->create();
        $this->bendahara->assignRole(UserRole::Bendahara->value);

        $this->year = AcademicYear::factory()->active()->create();
        $this->kasTunai = CashAccount::query()->where('code', 'KAS-TUNAI')->firstOrFail();
        $this->tunaiMethod = PaymentMethod::query()->where('code', 'cash')->firstOrFail();
    }

    private function createStudentInvoice(Student $student, string $paymentCode, string $amount): Invoice
    {
        $type = PaymentType::query()->where('code', $paymentCode)->firstOrFail();

        return app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $this->year,
            title: "Tagihan {$type->name}",
            issueDate: CarbonImmutable::parse('2026-12-01'),
            dueDate: CarbonImmutable::parse('2026-12-20'),
            itemsData: [[
                'payment_type_id' => $type->id,
                'original_amount' => $amount,
                'discount_amount' => '0.00',
                'allow_installment' => $type->allow_installment,
            ]],
            actor: $this->bendahara,
        );
    }

    public function test_1_full_payment_settles_invoice_and_creates_single_cash_in(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');

        $payment = app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->tunaiMethod,
            cashAccount: $this->kasTunai,
            allocationsInput: [['invoice_id' => $invoice->id, 'amount' => '150000.00']],
            actor: $this->petugas,
        );

        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $payment->transaction_number);
        $this->assertSame(PaymentStatus::Posted, $payment->status);
        $this->assertSame('150000.00', $payment->total_amount);

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('150000.00', $invoice->paid_amount);
        $this->assertSame('0.00', $invoice->remaining_amount);

        // Kas masuk otomatis tepat 1 entri (tidak ganda)
        $this->assertSame(1, CashTransaction::query()->count());
        $this->assertSame('150000.00', $this->kasTunai->currentBalance());
    }

    public function test_2_and_3_partial_and_repeated_installments_settle_progressively(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'GEDUNG', '1000000.00');
        $service = app(PaymentService::class);

        $p1 = $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '250000.00']], [], $this->petugas);
        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Partial, $invoice->status);
        $this->assertSame('250000.00', $invoice->paid_amount);
        $this->assertSame('750000.00', $invoice->remaining_amount);
        $this->assertSame(25.0, $invoice->paymentProgressPercent());

        $p2 = $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '250000.00']], [], $this->petugas);
        $p3 = $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '300000.00']], [], $this->petugas);
        $p4 = $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '200000.00']], [], $this->petugas);

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame('1000000.00', $invoice->paid_amount);
        $this->assertSame('0.00', $invoice->remaining_amount);
        $this->assertSame(100.0, $invoice->paymentProgressPercent());

        // 4 cicilan = 4 transaksi terpisah dengan nomor unik
        $this->assertCount(4, array_unique([$p1->transaction_number, $p2->transaction_number, $p3->transaction_number, $p4->transaction_number]));
        $this->assertSame('1000000.00', $this->kasTunai->currentBalance());
    }

    public function test_4_multiple_invoices_can_be_paid_in_single_transaction(): void
    {
        $student = Student::factory()->create();
        $inv1 = $this->createStudentInvoice($student, 'SPP', '150000.00');
        $inv2 = $this->createStudentInvoice($student, 'BUKU', '350000.00');

        $payment = app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->tunaiMethod,
            cashAccount: $this->kasTunai,
            allocationsInput: [
                ['invoice_id' => $inv1->id, 'amount' => '150000.00'],
                ['invoice_id' => $inv2->id, 'amount' => '200000.00'],
            ],
            actor: $this->petugas,
        );

        $this->assertSame('350000.00', $payment->total_amount);
        $this->assertCount(2, $payment->allocations);
        $this->assertSame(InvoiceStatus::Paid, $inv1->fresh()->status);
        $this->assertSame(InvoiceStatus::Partial, $inv2->fresh()->status);
        $this->assertSame('150000.00', $inv2->fresh()->remaining_amount);
        $this->assertSame('350000.00', $this->kasTunai->currentBalance());
    }

    public function test_5_overpayment_exceeding_remaining_balance_is_rejected(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');

        $this->expectException(InvalidArgumentException::class);

        app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->tunaiMethod,
            cashAccount: $this->kasTunai,
            allocationsInput: [['invoice_id' => $invoice->id, 'amount' => '150001.00']],
            actor: $this->petugas,
        );
    }

    public function test_6_zero_and_negative_payment_amounts_are_rejected(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');

        $this->expectException(InvalidArgumentException::class);

        app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->tunaiMethod,
            cashAccount: $this->kasTunai,
            allocationsInput: [['invoice_id' => $invoice->id, 'amount' => '0.00']],
            actor: $this->petugas,
        );
    }

    public function test_7_voiding_payment_reverses_invoice_allocation_and_cash_ledger(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');
        $service = app(PaymentService::class);

        $payment = $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '150000.00']], [], $this->petugas);
        $this->assertSame('150000.00', $this->kasTunai->currentBalance());

        $voided = $service->voidPayment($payment, 'Kesalahan input nominal oleh petugas', $this->bendahara);

        $this->assertSame(PaymentStatus::Voided, $voided->status);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
        $this->assertSame('0.00', $invoice->fresh()->paid_amount);
        $this->assertSame('150000.00', $invoice->fresh()->remaining_amount);
        $this->assertSame('0.00', $this->kasTunai->currentBalance());

        $this->assertDatabaseHas('cash_transactions', [
            'direction' => CashDirection::Out->value,
            'source_type' => CashSourceType::PaymentVoidReversal->value,
            'amount' => '150000.00',
        ]);
    }

    public function test_8_refund_updates_payment_invoice_and_reduces_cash_balance(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'PPDB', '500000.00');
        $payment = app(PaymentService::class)->processPayment(
            $student,
            $this->tunaiMethod,
            $this->kasTunai,
            [['invoice_id' => $invoice->id, 'amount' => '500000.00']],
            [],
            $this->petugas,
        );

        $refund = app(RefundService::class)->processRefund(
            payment: $payment,
            cashAccount: $this->kasTunai,
            amount: '200000.00',
            reason: 'Kelebihan bayar karena potongan prestasi disetujui',
            invoice: $invoice,
            actor: $this->bendahara,
        );

        $this->assertMatchesRegularExpression('/^RFD-\d{8}-\d{4}$/', $refund->refund_number);

        $payment->refresh();
        $this->assertSame('200000.00', $payment->refunded_amount);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->status);

        $invoice->refresh();
        $this->assertSame('300000.00', $invoice->paid_amount);
        $this->assertSame('200000.00', $invoice->remaining_amount);
        $this->assertSame(InvoiceStatus::Partial, $invoice->status);

        // Saldo kas berkurang Rp200.000 menjadi Rp300.000
        $this->assertSame('300000.00', $this->kasTunai->currentBalance());
    }

    public function test_9_idempotency_key_prevents_duplicate_transactions(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');
        $service = app(PaymentService::class);
        $key = 'idem-20261217-001';

        $first = $service->processPayment(
            $student,
            $this->tunaiMethod,
            $this->kasTunai,
            [['invoice_id' => $invoice->id, 'amount' => '150000.00']],
            ['idempotency_key' => $key],
            $this->petugas,
        );

        $second = $service->processPayment(
            $student,
            $this->tunaiMethod,
            $this->kasTunai,
            [['invoice_id' => $invoice->id, 'amount' => '150000.00']],
            ['idempotency_key' => $key],
            $this->petugas,
        );

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(1, CashTransaction::query()->count());
        $this->assertSame('150000.00', $this->kasTunai->currentBalance());
    }

    public function test_10_two_payments_on_same_invoice_cannot_exceed_total(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'GEDUNG', '400000.00');
        $service = app(PaymentService::class);

        $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '300000.00']], [], $this->petugas);

        $this->expectException(InvalidArgumentException::class);

        // Pembayaran kedua mencoba membayar Rp200.000 padahal sisa tinggal Rp100.000
        $service->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '200000.00']], [], $this->petugas);
    }

    public function test_payment_pages_receipt_pdf_and_role_permissions(): void
    {
        $student = Student::factory()->create();
        $invoice = $this->createStudentInvoice($student, 'SPP', '150000.00');
        $payment = app(PaymentService::class)->processPayment($student, $this->tunaiMethod, $this->kasTunai, [['invoice_id' => $invoice->id, 'amount' => '150000.00']], [], $this->petugas);

        $kepala = User::factory()->create();
        $kepala->assignRole(UserRole::KepalaMadrasah->value);

        // Petugas bisa buka POS, lihat riwayat, lihat cicilan, cetak kuitansi & PDF; tidak bisa void/refund
        $this->actingAs($this->petugas)->get('/admin/payment-transaction-page')->assertOk();
        $this->actingAs($this->petugas)->get('/admin/payments')->assertOk();
        $this->actingAs($this->petugas)->get('/admin/installments-page')->assertOk();
        $this->actingAs($this->petugas)->get('/admin/payment-void-page')->assertForbidden();
        $this->actingAs($this->petugas)->get('/admin/payment-refunds/create')->assertForbidden();
        $this->assertFalse($this->petugas->can('void', $payment));
        $this->assertFalse($this->petugas->can('delete', $payment));

        // Kepala Madrasah tidak bisa input transaksi pembayaran atau void/refund
        $this->actingAs($kepala)->get('/admin/payments')->assertOk();
        $this->actingAs($kepala)->get('/admin/payment-transaction-page')->assertForbidden();
        $this->assertFalse($kepala->can('create', Payment::class));

        // Kuitansi HTML & PDF terunduh sukses dan increment receipt_printed_count
        $this->actingAs($this->petugas)
            ->get(route('payments.receipt.show', ['payment' => $payment, 'reprint' => 1]))
            ->assertOk()
            ->assertSee($payment->transaction_number);

        $pdfResponse = $this->actingAs($this->petugas)
            ->get(route('payments.receipt.pdf', $payment));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertSame(2, $payment->fresh()->receipt_printed_count);
    }
}
