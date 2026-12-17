<?php

namespace Tests\Feature;

use App\Enums\GuardianRelationship;
use App\Enums\UserRole;
use App\Exports\StudentsTemplateExport;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RevisionGuardianImportAndGuidesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_students_template_and_import_automatically_create_and_link_guardians_and_portal_users(): void
    {
        $template = new StudentsTemplateExport;
        $headings = $template->headings();

        $this->assertContains('nama_orang_tua', $headings);
        $this->assertContains('hubungan_wali', $headings);
        $this->assertContains('no_hp_wali', $headings);
        $this->assertContains('email_wali', $headings);
        $this->assertContains('akses_portal_wali', $headings);
        $this->assertContains('password_portal', $headings);

        $year = AcademicYear::factory()->active()->create(['name' => '2026/2027']);
        SchoolClass::factory()->create(['code' => 'VII-A', 'name' => 'Kelas VII-A', 'level' => 7]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            $headings,
            [
                '20261001', '0091000001', 'Hasan Basri', 'L', 'Bekasi', '10-05-2013',
                'Jl. Anggrek No. 1', '081211111111', '15-07-2026', 'VII-A',
                'Bapak Yusuf', 'ayah', '081399998888', 'yusuf.wali@example.id',
                'Jl. Anggrek No. 1', 'Pedagang', 'ya', 'Rahasia123',
            ],
            [
                '20261002', '0091000002', 'Aisyah Putri', 'P', 'Bekasi', '20-08-2014',
                'Jl. Anggrek No. 1', '081222222222', '15-07-2026', 'VII-A',
                'Bapak Yusuf', 'ayah', '081399998888', 'yusuf.wali@example.id',
                'Jl. Anggrek No. 1', 'Pedagang', 'ya', '',
            ],
        ]);

        $importPath = storage_path('framework/testing/students-guardian-import-test.xlsx');
        @mkdir(dirname($importPath), 0777, true);
        (new Xlsx($spreadsheet))->save($importPath);

        $import = new StudentsImport($year);
        Excel::import($import, $importPath);

        @unlink($importPath);

        $this->assertSame([], $import->errors);
        $this->assertSame(2, $import->importedCount);
        $this->assertSame(1, $import->parentsCreatedCount);
        $this->assertSame(2, $import->parentsLinkedCount);
        $this->assertSame(1, $import->portalAccountsCreatedCount);

        $parent = ParentProfile::query()->where('email', 'yusuf.wali@example.id')->firstOrFail();
        $this->assertSame('Bapak Yusuf', $parent->name);
        $this->assertCount(2, $parent->accessibleStudents);

        $child1 = Student::query()->where('nis', '20261001')->firstOrFail();
        $linkedPivot = $parent->students()->where('students.id', $child1->id)->firstOrFail()->pivot;
        $this->assertSame(GuardianRelationship::Father->value, $linkedPivot->relationship);
        $this->assertTrue((bool) $linkedPivot->can_access_portal);

        $portalUser = User::query()->where('email', 'yusuf.wali@example.id')->firstOrFail();
        $this->assertTrue($portalUser->hasRole(UserRole::OrangTua->value));
        $this->assertSame('yusuf.wali', $portalUser->username);
        $this->assertTrue(Hash::check('Rahasia123', $portalUser->password));
        $this->assertSame($portalUser->id, $parent->user_id);
    }

    public function test_multi_student_import_uses_default_password_without_resetting_changed_password_on_later_siblings(): void
    {
        $headings = (new StudentsTemplateExport)->headings();
        $year = AcademicYear::factory()->active()->create(['name' => '2026/2027']);
        SchoolClass::factory()->create(['code' => 'VII-A', 'name' => 'Kelas VII-A', 'level' => 7]);

        // Batch 1: Import Anak ke-1 hanya mengisi email_wali (akses_portal_wali & password_portal kosong -> default WaliSimak#2026)
        $spreadsheet1 = new Spreadsheet;
        $spreadsheet1->getActiveSheet()->fromArray([
            $headings,
            [
                '20262001', '0092000001', 'Zaid Pertama', 'L', 'Bogor', '01-01-2013',
                'Jl. Raya 1', '08120000001', '15-07-2026', 'VII-A',
                'Ibu Aminah', 'ibu', '081377770001', 'aminah@keluarga.id',
                '', 'Guru', '', '',
            ],
        ]);
        $path1 = storage_path('framework/testing/multi-child-1.xlsx');
        @mkdir(dirname($path1), 0777, true);
        (new Xlsx($spreadsheet1))->save($path1);

        $import1 = new StudentsImport($year);
        Excel::import($import1, $path1);
        @unlink($path1);

        $user = User::query()->where('email', 'aminah@keluarga.id')->firstOrFail();
        $this->assertTrue($user->hasRole(UserRole::OrangTua->value));
        $this->assertSame('aminah', $user->username);
        $this->assertTrue(Hash::check(StudentsImport::DEFAULT_PORTAL_PASSWORD, $user->password));

        // Portal Dashboard mengingatkan agar mengganti kata sandi bawaan
        $this->actingAs($user)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Anda Masih Menggunakan Kata Sandi Bawaan')
            ->assertSee('Zaid Pertama');

        // Orang tua mengganti kata sandi sendiri di portal
        $this->actingAs($user)
            ->put(route('portal.profile.password'), [
                'current_password' => StudentsImport::DEFAULT_PORTAL_PASSWORD,
                'password' => 'SandiBaruAminah2026',
                'password_confirmation' => 'SandiBaruAminah2026',
            ])
            ->assertRedirect(route('portal.profile.edit'));

        // Banner pengingat hilang setelah kata sandi diperbarui
        $this->actingAs($user->fresh())
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertDontSee('Anda Masih Menggunakan Kata Sandi Bawaan');

        // Batch 2: Import Anak ke-2 dengan email_wali yang sama
        $spreadsheet2 = new Spreadsheet;
        $spreadsheet2->getActiveSheet()->fromArray([
            $headings,
            [
                '20262002', '0092000002', 'Hafshah Kedua', 'P', 'Bogor', '02-02-2015',
                'Jl. Raya 1', '08120000002', '15-07-2026', 'VII-A',
                'Ibu Aminah', 'ibu', '081377770001', 'aminah@keluarga.id',
                '', 'Guru', '', '',
            ],
        ]);
        $path2 = storage_path('framework/testing/multi-child-2.xlsx');
        (new Xlsx($spreadsheet2))->save($path2);

        $import2 = new StudentsImport($year);
        Excel::import($import2, $path2);
        @unlink($path2);

        // Tidak membuat user/wali duplikat dan tidak menimpa kata sandi yang sudah diganti wali
        $this->assertSame(0, $import2->parentsCreatedCount);
        $this->assertSame(0, $import2->portalAccountsCreatedCount);
        $this->assertSame(1, ParentProfile::query()->where('email', 'aminah@keluarga.id')->count());
        $this->assertSame(1, User::query()->where('email', 'aminah@keluarga.id')->count());
        $this->assertTrue(Hash::check('SandiBaruAminah2026', $user->fresh()->password));

        // Kedua anak otomatis muncul di Portal Orang Tua
        $this->actingAs($user->fresh())
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Zaid Pertama')
            ->assertSee('Hafshah Kedua');
    }

    public function test_billing_create_and_generate_pages_display_workflow_guide_cards(): void
    {
        $bendahara = User::factory()->create(['is_active' => true]);
        $bendahara->assignRole(UserRole::Bendahara->value);

        $pages = [
            '/admin/payment-rules/create' => 'Panduan &amp; Tujuan Menu: Pengaturan Tarif',
            '/admin/payment-schedules/create' => 'Panduan &amp; Tujuan Menu: Jadwal Pembayaran',
            '/admin/generate-billing-page' => 'Panduan &amp; Tujuan Menu: Generate Tagihan',
            '/admin/invoices/create' => 'Panduan &amp; Tujuan Menu: Daftar Tagihan',
        ];

        foreach ($pages as $url => $expectedHeading) {
            $this->actingAs($bendahara)
                ->get($url)
                ->assertOk()
                ->assertSee($expectedHeading, false)
                ->assertSee('Pengaturan Tarif')
                ->assertSee('Jadwal Pembayaran')
                ->assertSee('Generate Tagihan')
                ->assertSee('Daftar Tagihan');
        }

        $this->actingAs($bendahara)
            ->get('/admin/cash-reconciliation-page')
            ->assertOk()
            ->assertSee('Panduan &amp; Fungsi Menu: Rekonsiliasi Kas', false)
            ->assertSee('Deteksi Selisih')
            ->assertSee('Saldo Fisik Uang Tunai');
    }
}
