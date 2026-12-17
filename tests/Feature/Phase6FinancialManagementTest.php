<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\PaymentType;
use App\Models\Student;
use App\Models\User;
use App\Services\CashService;
use App\Services\ExpenseService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Carbon\CarbonImmutable;
use Database\Seeders\FinanceDefaultSeeder;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class Phase6FinancialManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $petugas;

    private User $kepala;

    private AcademicYear $year;

    private CashAccount $kasTunai;

    private CashAccount $bankBsi;

    private PaymentMethod $tunaiMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(PaymentDefaultSeeder::class);
        $this->seed(FinanceDefaultSeeder::class);

        $this->bendahara = User::factory()->create();
        $this->bendahara->assignRole(UserRole::Bendahara->value);

        $this->petugas = User::factory()->create();
        $this->petugas->assignRole(UserRole::PetugasPembayaran->value);

        $this->kepala = User::factory()->create();
        $this->kepala->assignRole(UserRole::KepalaMadrasah->value);

        $this->year = AcademicYear::factory()->active()->create();
        $this->kasTunai = CashAccount::query()->where('code', 'KAS-TUNAI')->firstOrFail();
        $this->bankBsi = CashAccount::query()->where('code', 'BANK-UTAMA')->firstOrFail();
        $this->tunaiMethod = PaymentMethod::query()->where('code', 'cash')->firstOrFail();
    }

    public function test_1_to_6_cash_balance_opening_income_expense_refund_void_and_ledger_match(): void
    {
        // 5. Saldo awal dihitung benar
        $this->kasTunai->update(['opening_balance' => '1000000.00', 'opening_balance_date' => '2026-12-01']);
        $this->bankBsi->update(['opening_balance' => '5000000.00', 'opening_balance_date' => '2026-12-01']);

        $this->assertSame('1000000.00', $this->kasTunai->currentBalance());
        $this->assertSame('6000000.00', app(CashService::class)->getTotalCashBalance());

        // 1. Pembayaran siswa menghasilkan kas masuk (+Rp400.000) -> 1.400.000
        $student = Student::factory()->create();
        $spp = PaymentType::query()->where('code', 'SPP')->firstOrFail();
        $invoice = app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $this->year,
            title: 'Tagihan SPP',
            issueDate: CarbonImmutable::parse('2026-12-05'),
            dueDate: CarbonImmutable::parse('2026-12-15'),
            itemsData: [['payment_type_id' => $spp->id, 'original_amount' => '400000.00']],
            actor: $this->bendahara,
        );

        $payment = app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->tunaiMethod,
            cashAccount: $this->kasTunai,
            allocationsInput: [['invoice_id' => $invoice->id, 'amount' => '400000.00']],
            options: ['payment_date' => CarbonImmutable::parse('2026-12-06')],
            actor: $this->petugas,
        );

        $this->assertSame('1400000.00', $this->kasTunai->currentBalance());

        // Pemasukan non-siswa (+Rp250.000) -> 1.650.000
        app(CashService::class)->recordOtherIncome(
            account: $this->kasTunai,
            amount: '250000.00',
            description: 'Donasi Komite',
            transactionDate: CarbonImmutable::parse('2026-12-07'),
            actor: $this->bendahara,
        );
        $this->assertSame('1650000.00', $this->kasTunai->currentBalance());

        // 2. Pengeluaran mengurangi saldo (-Rp300.000) -> 1.350.000
        $atk = ExpenseCategory::query()->where('code', 'ATK')->firstOrFail();
        $expense = app(ExpenseService::class)->createExpense(
            category: $atk,
            cashAccount: $this->kasTunai,
            amount: '300000.00',
            description: 'Pembelian kertas dan tinta printer',
            recipient: 'Toko Sinar ATK',
            expenseDate: CarbonImmutable::parse('2026-12-08'),
            actor: $this->bendahara,
        );

        $this->assertMatchesRegularExpression('/^EXP-\d{8}-\d{4}$/', $expense->expense_number);
        $this->assertSame(ExpenseStatus::Posted, $expense->status);
        $this->assertSame('1350000.00', $this->kasTunai->currentBalance());

        // 3. Refund mengurangi saldo (-Rp100.000) -> 1.250.000
        app(RefundService::class)->processRefund(
            payment: $payment,
            cashAccount: $this->kasTunai,
            amount: '100000.00',
            reason: 'Koreksi kelebihan pembayaran',
            invoice: $invoice,
            refundDate: CarbonImmutable::parse('2026-12-09'),
            actor: $this->bendahara,
        );
        $this->assertSame('1250000.00', $this->kasTunai->currentBalance());

        // 4. Pembatalan (void) pengeluaran mengoreksi kas (+Rp300.000) -> 1.550.000
        app(ExpenseService::class)->voidExpense($expense, 'Nota dibatalkan toko', $this->bendahara);
        $this->assertSame(ExpenseStatus::Voided, $expense->fresh()->status);
        $this->assertSame('1550000.00', $this->kasTunai->currentBalance());

        // 6. Saldo akhir sama dengan buku kas & rekonsiliasi
        $cashService = app(CashService::class);
        $ledger = $cashService->getLedgerWithRunningBalance(
            $this->kasTunai,
            CarbonImmutable::parse('2026-12-01'),
            CarbonImmutable::parse('2026-12-31'),
        );

        $this->assertSame('1000000.00', $ledger['opening_balance']);
        $this->assertSame('950000.00', $ledger['total_in']);
        $this->assertSame('400000.00', $ledger['total_out']);
        $this->assertSame('1550000.00', $ledger['closing_balance']);
        $this->assertSame($this->kasTunai->currentBalance(), $ledger['closing_balance']);

        $period = $cashService->reconcilePeriod(
            account: $this->kasTunai,
            periodStart: CarbonImmutable::parse('2026-12-01'),
            periodEnd: CarbonImmutable::parse('2026-12-31'),
            actualClosingBalance: '1550000.00',
            notes: 'Sesuai perhitungan fisik kas',
            actor: $this->bendahara,
        );

        $this->assertSame('0.00', $period->variance_amount);
    }

    public function test_expense_exceeding_account_balance_is_rejected(): void
    {
        $cashAccount = CashAccount::factory()->create(['opening_balance' => '50000.00']);
        $atk = ExpenseCategory::query()->where('code', 'ATK')->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        app(ExpenseService::class)->createExpense(
            category: $atk,
            cashAccount: $cashAccount,
            amount: '100000.00',
            description: 'Melebihi saldo kas',
            recipient: 'Vendor',
            actor: $this->bendahara,
        );
    }

    public function test_attachment_files_are_protected_from_unauthorized_users(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('attachments/expenses/nota-test.pdf', '%PDF-1.4 test');

        $this->kasTunai->update(['opening_balance' => '500000.00']);
        $atk = ExpenseCategory::query()->where('code', 'ATK')->firstOrFail();

        $expense = app(ExpenseService::class)->createExpense(
            category: $atk,
            cashAccount: $this->kasTunai,
            amount: '75000.00',
            description: 'Beli spidol',
            recipient: 'Toko ABC',
            attachmentPath: 'attachments/expenses/nota-test.pdf',
            actor: $this->bendahara,
        );

        /** @var Attachment $attachment */
        $attachment = $expense->attachments()->firstOrFail();

        // Orang tua & petugas pembayaran tidak boleh mengakses bukti pengeluaran
        $guardian = User::factory()->create();
        $guardian->assignRole(UserRole::OrangTua->value);

        $this->actingAs($guardian)->get(route('attachments.show', $attachment))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('attachments.show', $attachment))->assertForbidden();

        // Bendahara & Kepala Madrasah dapat membuka lampiran bukti
        $this->actingAs($this->bendahara)->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($this->kepala)->get(route('attachments.show', $attachment))->assertOk();
    }

    public function test_finance_pages_and_role_permissions(): void
    {
        // Bendahara dapat mengakses seluruh halaman Keuangan
        $this->actingAs($this->bendahara)->get('/admin/finance-dashboard-page')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/cash-accounts')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/cash-in-page')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/cash-out-page')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/expense-categories')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/expenses')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/expenses/create')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/cash-ledger-page')->assertOk();
        $this->actingAs($this->bendahara)->get('/admin/cash-reconciliation-page')->assertOk();

        // Kepala Madrasah hanya monitoring (dilarang buat pengeluaran atau tambah akun kas)
        $this->actingAs($this->kepala)->get('/admin/finance-dashboard-page')->assertOk();
        $this->actingAs($this->kepala)->get('/admin/cash-ledger-page')->assertOk();
        $this->actingAs($this->kepala)->get('/admin/expenses')->assertOk();
        $this->actingAs($this->kepala)->get('/admin/expenses/create')->assertForbidden();
        $this->actingAs($this->kepala)->get('/admin/cash-accounts/create')->assertForbidden();

        // Petugas Pembayaran tidak boleh mengakses modul pengeluaran & keuangan kas
        $this->actingAs($this->petugas)->get('/admin/expenses')->assertForbidden();
        $this->actingAs($this->petugas)->get('/admin/expenses/create')->assertForbidden();
        $this->actingAs($this->petugas)->get('/admin/cash-reconciliation-page')->assertForbidden();
        $this->actingAs($this->petugas)->get('/admin/cash-accounts')->assertForbidden();
    }
}
