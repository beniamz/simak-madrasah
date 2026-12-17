<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\CashAccount;
use App\Models\ParentProfile;
use App\Models\PaymentMethod;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\StudentPlacementService;
use Database\Seeders\FinanceDefaultSeeder;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase7ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private AcademicYear $year;

    private SchoolClass $class7A;

    private PaymentType $sppType;

    private PaymentMethod $cashMethod;

    private CashAccount $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            PaymentDefaultSeeder::class,
            FinanceDefaultSeeder::class,
        ]);

        $this->staff = User::factory()->create(['is_active' => true]);
        $this->staff->assignRole(UserRole::Bendahara->value);

        $this->year = AcademicYear::factory()->create(['name' => '2026/2027', 'is_active' => true]);
        $this->class7A = SchoolClass::factory()->create(['name' => '7A', 'level' => 7]);
        $this->sppType = PaymentType::query()->where('code', 'SPP')->firstOrFail();
        $this->cashMethod = PaymentMethod::query()->where('code', 'cash')->firstOrFail();
        $this->cashAccount = CashAccount::query()->where('code', 'KAS-TUNAI')->firstOrFail();
    }

    public function test_guardian_can_view_multi_child_dashboard_children_invoices_payments_and_receipt(): void
    {
        $child1 = $this->createEnrolledStudent('NIS-P7-001', 'Ahmad Fatih');
        $child2 = $this->createEnrolledStudent('NIS-P7-002', 'Zahra Aulia');

        $parentUser = User::factory()->create(['is_active' => true, 'name' => 'Bapak Abdullah']);
        $parentUser->assignRole(UserRole::OrangTua->value);
        $parentProfile = ParentProfile::factory()->create(['user_id' => $parentUser->id, 'name' => 'Bapak Abdullah', 'is_active' => true]);
        $parentProfile->students()->attach($child1->id, ['relationship' => 'ayah', 'is_primary' => true, 'can_access_portal' => true]);
        $parentProfile->students()->attach($child2->id, ['relationship' => 'ayah', 'is_primary' => false, 'can_access_portal' => true]);

        $invoiceService = app(InvoiceService::class);
        $paymentService = app(PaymentService::class);

        $inv1 = $invoiceService->createManualInvoice(
            student: $child1,
            academicYear: $this->year,
            title: 'SPP Desember 2026',
            issueDate: now(),
            dueDate: now()->addDays(10),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 300000]],
            actor: $this->staff,
        );

        $inv2 = $invoiceService->createManualInvoice(
            student: $child2,
            academicYear: $this->year,
            title: 'SPP Desember 2026',
            issueDate: now(),
            dueDate: now()->addDays(10),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 250000]],
            actor: $this->staff,
        );

        $payment = $paymentService->processPayment(
            student: $child1,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $inv1->id, 'amount' => 300000]],
            actor: $this->staff,
        );

        // Dashboard shows both children
        $this->actingAs($parentUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Bapak Abdullah')
            ->assertSee('Ahmad Fatih')
            ->assertSee('Zahra Aulia')
            ->assertSee('Rp550.000')
            ->assertSee('Rp300.000')
            ->assertSee('Rp250.000');

        // Dashboard filtered by single child
        $this->actingAs($parentUser)
            ->get(route('portal.dashboard', ['student_id' => $child2->id]))
            ->assertOk()
            ->assertSee('Zahra Aulia');

        // Data Anak page
        $this->actingAs($parentUser)
            ->get(route('portal.children.index', ['student_id' => $child1->id]))
            ->assertOk()
            ->assertSee('Ahmad Fatih')
            ->assertSee($payment->transaction_number);

        // Invoices index & detail
        $this->actingAs($parentUser)
            ->get(route('portal.invoices.index'))
            ->assertOk()
            ->assertSee($inv1->invoice_number)
            ->assertSee($inv2->invoice_number);

        $this->actingAs($parentUser)
            ->get(route('portal.invoices.show', $inv1))
            ->assertOk()
            ->assertSee($inv1->invoice_number)
            ->assertSee($payment->transaction_number);

        // Payments index & detail & receipt & PDF without modifying payment row
        $this->actingAs($parentUser)
            ->get(route('portal.payments.index'))
            ->assertOk()
            ->assertSee($payment->transaction_number);

        $this->actingAs($parentUser)
            ->get(route('portal.payments.show', $payment))
            ->assertOk()
            ->assertSee($payment->transaction_number);

        $this->actingAs($parentUser)
            ->get(route('portal.payments.receipt', $payment))
            ->assertOk()
            ->assertSee('KUITANSI PEMBAYARAN')
            ->assertSee($payment->transaction_number);

        $pdfResponse = $this->actingAs($parentUser)
            ->get(route('portal.payments.receipt.pdf', $payment));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertSame(0, $payment->fresh()->receipt_printed_count);
    }

    public function test_multiple_guardians_can_access_same_student_when_permitted(): void
    {
        $student = $this->createEnrolledStudent('NIS-P7-MULTI', 'Raisa Rahma');

        $fatherUser = User::factory()->create(['is_active' => true]);
        $fatherUser->assignRole(UserRole::OrangTua->value);
        $father = ParentProfile::factory()->create(['user_id' => $fatherUser->id, 'is_active' => true]);
        $father->students()->attach($student->id, ['relationship' => 'ayah', 'is_primary' => true, 'can_access_portal' => true]);

        $motherUser = User::factory()->create(['is_active' => true]);
        $motherUser->assignRole(UserRole::OrangTua->value);
        $mother = ParentProfile::factory()->create(['user_id' => $motherUser->id, 'is_active' => true]);
        $mother->students()->attach($student->id, ['relationship' => 'ibu', 'is_primary' => false, 'can_access_portal' => true]);

        $invoice = app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $this->year,
            title: 'SPP Januari 2027',
            issueDate: now(),
            dueDate: now()->addDays(10),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 300000]],
            actor: $this->staff,
        );

        $this->actingAs($fatherUser)->get(route('portal.invoices.show', $invoice))->assertOk();
        $this->actingAs($motherUser)->get(route('portal.invoices.show', $invoice))->assertOk();
    }

    public function test_guardian_receives_database_notifications_and_can_mark_them_read(): void
    {
        $student = $this->createEnrolledStudent('NIS-P7-NOTIF', 'Fauzan Hakim');

        $guardian = User::factory()->create(['is_active' => true]);
        $guardian->assignRole(UserRole::OrangTua->value);
        $profile = ParentProfile::factory()->create(['user_id' => $guardian->id, 'is_active' => true]);
        $profile->students()->attach($student->id, ['relationship' => 'wali', 'is_primary' => true, 'can_access_portal' => true]);

        $invoice = app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $this->year,
            title: 'Uang Buku',
            issueDate: now(),
            dueDate: now()->addDays(7),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 200000]],
            actor: $this->staff,
        );

        app(PaymentService::class)->processPayment(
            student: $student,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $invoice->id, 'amount' => 200000]],
            actor: $this->staff,
        );

        $this->assertSame(2, $guardian->fresh()->unreadNotifications()->count());

        $this->actingAs($guardian)
            ->get(route('portal.notifications.index'))
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        $firstNotification = $guardian->fresh()->unreadNotifications()->firstOrFail();

        $this->actingAs($guardian)
            ->post(route('portal.notifications.read', $firstNotification->id))
            ->assertRedirect();

        $this->assertSame(1, $guardian->fresh()->unreadNotifications()->count());

        $this->actingAs($guardian)
            ->post(route('portal.notifications.read-all'))
            ->assertRedirect(route('portal.notifications.index'));

        $this->assertSame(0, $guardian->fresh()->unreadNotifications()->count());
    }

    public function test_guardian_can_update_own_profile_and_password(): void
    {
        $guardian = User::factory()->create([
            'is_active' => true,
            'name' => 'Wali Awal',
            'password' => Hash::make('PasswordLama123'),
        ]);
        $guardian->assignRole(UserRole::OrangTua->value);
        $profile = ParentProfile::factory()->create([
            'user_id' => $guardian->id,
            'name' => 'Wali Awal',
            'is_active' => true,
        ]);

        $this->actingAs($guardian)
            ->put(route('portal.profile.update'), [
                'name' => 'Wali Diperbarui',
                'phone' => '081234567890',
                'occupation' => 'Wiraswasta',
                'address' => 'Jl. Madrasah No. 10',
            ])
            ->assertRedirect(route('portal.profile.edit'));

        $this->assertSame('Wali Diperbarui', $guardian->fresh()->name);
        $this->assertSame('Wiraswasta', $profile->fresh()->occupation);

        // Wrong current password rejected
        $this->actingAs($guardian)
            ->put(route('portal.profile.password'), [
                'current_password' => 'SalahBanget',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasErrors('current_password');

        // Valid current password updates hash
        $this->actingAs($guardian)
            ->put(route('portal.profile.password'), [
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect(route('portal.profile.edit'));

        $this->assertTrue(Hash::check('PasswordBaru123', $guardian->fresh()->password));
    }

    public function test_idor_and_authorization_prevent_accessing_other_students_or_admin_panel(): void
    {
        $studentA = $this->createEnrolledStudent('NIS-P7-A', 'Siswa Keluarga A');
        $studentB = $this->createEnrolledStudent('NIS-P7-B', 'Siswa Keluarga B');
        $studentRevoked = $this->createEnrolledStudent('NIS-P7-REV', 'Siswa Dicabut Aksesnya');

        $parentAUser = User::factory()->create(['is_active' => true]);
        $parentAUser->assignRole(UserRole::OrangTua->value);
        $parentA = ParentProfile::factory()->create(['user_id' => $parentAUser->id, 'is_active' => true]);
        $parentA->students()->attach($studentA->id, ['relationship' => 'ayah', 'is_primary' => true, 'can_access_portal' => true]);
        $parentA->students()->attach($studentRevoked->id, ['relationship' => 'wali', 'is_primary' => false, 'can_access_portal' => false]);

        $parentBUser = User::factory()->create(['is_active' => true]);
        $parentBUser->assignRole(UserRole::OrangTua->value);
        $parentB = ParentProfile::factory()->create(['user_id' => $parentBUser->id, 'is_active' => true]);
        $parentB->students()->attach($studentB->id, ['relationship' => 'ibu', 'is_primary' => true, 'can_access_portal' => true]);

        $invoiceB = app(InvoiceService::class)->createManualInvoice(
            student: $studentB,
            academicYear: $this->year,
            title: 'SPP Keluarga B',
            issueDate: now(),
            dueDate: now()->addDays(10),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 300000]],
            actor: $this->staff,
        );

        $paymentB = app(PaymentService::class)->processPayment(
            student: $studentB,
            method: $this->cashMethod,
            cashAccount: $this->cashAccount,
            allocationsInput: [['invoice_id' => $invoiceB->id, 'amount' => 300000]],
            actor: $this->staff,
        );

        $invoiceRevoked = app(InvoiceService::class)->createManualInvoice(
            student: $studentRevoked,
            academicYear: $this->year,
            title: 'SPP Dicabut',
            issueDate: now(),
            dueDate: now()->addDays(10),
            itemsData: [['payment_type_id' => $this->sppType->id, 'original_amount' => 300000]],
            actor: $this->staff,
        );

        // Parent A cannot forge student_id query params for Student B or revoked student
        $this->actingAs($parentAUser)->get(route('portal.dashboard', ['student_id' => $studentB->id]))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.children.index', ['student_id' => $studentB->id]))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.invoices.index', ['student_id' => $studentB->id]))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.payments.index', ['student_id' => $studentB->id]))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.children.index', ['student_id' => $studentRevoked->id]))->assertForbidden();

        // Parent A cannot access Student B or revoked invoices, payments, receipts, or PDFs
        $this->actingAs($parentAUser)->get(route('portal.invoices.show', $invoiceB))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.invoices.show', $invoiceRevoked))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.payments.show', $paymentB))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.payments.receipt', $paymentB))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('portal.payments.receipt.pdf', $paymentB))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('payments.receipt.show', $paymentB))->assertForbidden();
        $this->actingAs($parentAUser)->get(route('payments.receipt.pdf', $paymentB))->assertForbidden();

        // Parent A cannot mark Parent B's notification as read
        $notifB = $parentBUser->fresh()->unreadNotifications()->firstOrFail();
        $this->actingAs($parentAUser)->post(route('portal.notifications.read', $notifB->id))->assertNotFound();

        // Guardian cannot access /admin panel
        $this->actingAs($parentAUser)->get('/admin')->assertForbidden();
    }

    private function createEnrolledStudent(string $nis, string $name): Student
    {
        $student = Student::factory()->create([
            'nis' => $nis,
            'full_name' => $name,
        ]);

        app(StudentPlacementService::class)->enroll(
            student: $student,
            academicYear: $this->year,
            schoolClass: $this->class7A,
        );

        return $student;
    }
}
