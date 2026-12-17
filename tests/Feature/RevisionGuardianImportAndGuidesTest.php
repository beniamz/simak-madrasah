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
        $this->assertTrue(Hash::check('Rahasia123', $portalUser->password));
        $this->assertSame($portalUser->id, $parent->user_id);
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
    }
}
