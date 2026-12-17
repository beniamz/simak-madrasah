<?php

namespace Tests\Feature;

use App\Enums\ExemptionType;
use App\Enums\PaymentFrequency;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PaymentCategory;
use App\Models\PaymentRule;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPaymentExemption;
use App\Models\User;
use App\Services\StudentPlacementService;
use App\Services\TariffCalculatorService;
use Carbon\CarbonImmutable;
use Database\Seeders\PaymentDefaultSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3PaymentConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(PaymentDefaultSeeder::class);
    }

    public function test_default_categories_and_payment_types_are_seeded(): void
    {
        $this->assertDatabaseHas('payment_categories', ['code' => 'BULANAN', 'name' => 'Bulanan']);
        $this->assertDatabaseHas('payment_categories', ['code' => 'WAJIB', 'name' => 'Wajib/Rutin']);
        $this->assertDatabaseHas('payment_categories', ['code' => 'CICILAN', 'name' => 'Dapat Dicicil']);

        $this->assertDatabaseHas('payment_types', ['code' => 'SPP', 'name' => 'SPP']);
        $this->assertDatabaseHas('payment_types', ['code' => 'BUKU', 'name' => 'Uang Buku']);
        $this->assertDatabaseHas('payment_types', ['code' => 'PPDB', 'name' => 'Uang PPDB']);
        $this->assertDatabaseHas('payment_types', ['code' => 'GEDUNG', 'name' => 'Uang Gedung']);
        $this->assertSame(3, PaymentCategory::query()->count());
        $this->assertSame(4, PaymentType::query()->count());
    }

    public function test_super_admin_and_bendahara_can_manage_payment_configuration(): void
    {
        $bendahara = User::factory()->create();
        $bendahara->assignRole(UserRole::Bendahara->value);

        $this->actingAs($bendahara)->get('/admin/payment-categories')->assertOk();
        $this->actingAs($bendahara)->get('/admin/payment-types')->assertOk();
        $this->actingAs($bendahara)->get('/admin/payment-rules')->assertOk();
        $this->actingAs($bendahara)->get('/admin/payment-rules/create')->assertOk();
        $this->actingAs($bendahara)->get('/admin/payment-schedules')->assertOk();
        $this->actingAs($bendahara)->get('/admin/discounts')->assertOk();
        $this->actingAs($bendahara)->get('/admin/student-payment-exemptions')->assertOk();
    }

    public function test_petugas_pembayaran_and_kepala_madrasah_cannot_modify_tariffs(): void
    {
        $petugas = User::factory()->create();
        $petugas->assignRole(UserRole::PetugasPembayaran->value);

        $rule = PaymentRule::factory()->create();

        $this->actingAs($petugas)->get('/admin/payment-rules')->assertOk();
        $this->actingAs($petugas)->get('/admin/payment-rules/create')->assertForbidden();
        $this->actingAs($petugas)->get("/admin/payment-rules/{$rule->id}/edit")->assertForbidden();
        $this->actingAs($petugas)->get('/admin/payment-categories/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/payment-types/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/discounts/create')->assertForbidden();

        $this->assertFalse($petugas->can('create', PaymentRule::class));
        $this->assertFalse($petugas->can('update', $rule));

        $kepala = User::factory()->create();
        $kepala->assignRole(UserRole::KepalaMadrasah->value);

        $this->actingAs($kepala)->get('/admin/payment-rules')->assertOk();
        $this->actingAs($kepala)->get('/admin/payment-rules/create')->assertForbidden();
        $this->assertFalse($kepala->can('create', PaymentRule::class));
    }

    public function test_class_specific_tariff_overrides_general_tariff_and_keeps_year_history(): void
    {
        $year2025 = AcademicYear::factory()->create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $year2026 = AcademicYear::factory()->active()->create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
        $class7 = SchoolClass::factory()->create(['code' => 'VII-A', 'level' => 7]);
        $class8 = SchoolClass::factory()->create(['code' => 'VIII-A', 'level' => 8]);

        $spp = PaymentType::query()->where('code', 'SPP')->firstOrFail();

        PaymentRule::query()->create([
            'payment_type_id' => $spp->id,
            'academic_year_id' => $year2025->id,
            'class_id' => null,
            'amount' => '125000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2025-07-01',
            'is_active' => true,
        ]);

        PaymentRule::query()->create([
            'payment_type_id' => $spp->id,
            'academic_year_id' => $year2026->id,
            'class_id' => null,
            'amount' => '150000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2026-07-01',
            'is_active' => true,
        ]);

        PaymentRule::query()->create([
            'payment_type_id' => $spp->id,
            'academic_year_id' => $year2026->id,
            'class_id' => $class8->id,
            'amount' => '175000.00',
            'frequency' => PaymentFrequency::Monthly->value,
            'effective_from' => '2026-07-01',
            'is_active' => true,
        ]);

        $rule2025 = PaymentRule::resolveApplicableRule($spp->id, $year2025->id, $class7->id, CarbonImmutable::parse('2025-08-01'));
        $rule2026Class7 = PaymentRule::resolveApplicableRule($spp->id, $year2026->id, $class7->id, CarbonImmutable::parse('2026-08-01'));
        $rule2026Class8 = PaymentRule::resolveApplicableRule($spp->id, $year2026->id, $class8->id, CarbonImmutable::parse('2026-08-01'));

        $this->assertSame('125000.00', $rule2025?->amount);
        $this->assertSame('150000.00', $rule2026Class7?->amount);
        $this->assertSame('175000.00', $rule2026Class8?->amount);
    }

    public function test_tariff_calculator_applies_student_exemption_and_discounts_accurately(): void
    {
        $year = AcademicYear::factory()->active()->create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
        $class = SchoolClass::factory()->create();
        $studentA = Student::factory()->create();
        $studentB = Student::factory()->create();
        $studentC = Student::factory()->create();

        $placement = app(StudentPlacementService::class);
        $placement->enroll($studentA, $year, $class);
        $placement->enroll($studentB, $year, $class);
        $placement->enroll($studentC, $year, $class);

        $gedung = PaymentType::query()->where('code', 'GEDUNG')->firstOrFail();

        PaymentRule::query()->create([
            'payment_type_id' => $gedung->id,
            'academic_year_id' => $year->id,
            'class_id' => null,
            'amount' => '1000000.00',
            'frequency' => PaymentFrequency::OneTime->value,
            'effective_from' => '2026-07-01',
            'allow_installment' => true,
            'min_installment_amount' => '200000.00',
            'is_active' => true,
        ]);

        StudentPaymentExemption::query()->create([
            'student_id' => $studentA->id,
            'academic_year_id' => $year->id,
            'payment_type_id' => $gedung->id,
            'exemption_type' => ExemptionType::FullExempt->value,
            'value' => '0.00',
            'reason' => 'Beasiswa penuh yatim',
            'is_active' => true,
        ]);

        StudentPaymentExemption::query()->create([
            'student_id' => $studentB->id,
            'academic_year_id' => $year->id,
            'payment_type_id' => $gedung->id,
            'exemption_type' => ExemptionType::PercentageDiscount->value,
            'value' => '25.00',
            'reason' => 'Diskon anak guru 25%',
            'is_active' => true,
        ]);

        StudentPaymentExemption::query()->create([
            'student_id' => $studentC->id,
            'academic_year_id' => $year->id,
            'payment_type_id' => $gedung->id,
            'exemption_type' => ExemptionType::FixedDiscount->value,
            'value' => '1500000.00',
            'reason' => 'Keringanan khusus melebihi tarif harus terbatasi',
            'is_active' => true,
        ]);

        $calculator = app(TariffCalculatorService::class);
        $date = CarbonImmutable::parse('2026-08-01');

        $resA = $calculator->resolveForStudent($studentA, $gedung->id, $year->id, null, $date);
        $resB = $calculator->resolveForStudent($studentB, $gedung->id, $year->id, null, $date);
        $resC = $calculator->resolveForStudent($studentC, $gedung->id, $year->id, null, $date);

        $this->assertSame('1000000.00', $resA['discount_amount']);
        $this->assertSame('0.00', $resA['net_amount']);

        $this->assertSame('250000.00', $resB['discount_amount']);
        $this->assertSame('750000.00', $resB['net_amount']);

        $this->assertSame('1000000.00', $resC['discount_amount']);
        $this->assertSame('0.00', $resC['net_amount']);
    }
}
