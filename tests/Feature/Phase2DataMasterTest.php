<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\Gender;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Exports\StudentsExport;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\StudentPlacementService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class Phase2DataMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_access_all_data_master_pages(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(UserRole::SuperAdmin->value);

        $student = Student::factory()->create();
        $parent = ParentProfile::factory()->create();

        $this->actingAs($admin)->get('/admin/students')->assertOk();
        $this->actingAs($admin)->get('/admin/students/create')->assertOk();
        $this->actingAs($admin)->get("/admin/students/{$student->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/parent-profiles')->assertOk();
        $this->actingAs($admin)->get("/admin/parent-profiles/{$parent->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/school-classes')->assertOk();
        $this->actingAs($admin)->get('/admin/academic-years')->assertOk();
        $this->actingAs($admin)->get('/admin/semesters')->assertOk();
    }

    public function test_non_super_admin_staff_have_read_only_access_to_data_master(): void
    {
        $petugas = User::factory()->create();
        $petugas->assignRole(UserRole::PetugasPembayaran->value);

        $this->actingAs($petugas)->get('/admin/students')->assertOk();
        $this->actingAs($petugas)->get('/admin/parent-profiles')->assertOk();
        $this->actingAs($petugas)->get('/admin/school-classes')->assertOk();
        $this->actingAs($petugas)->get('/admin/academic-years')->assertOk();

        $this->actingAs($petugas)->get('/admin/students/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/school-classes/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/academic-years/create')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/parent-profiles/create')->assertForbidden();
    }

    public function test_nis_is_unique_and_student_can_be_deactivated_without_losing_data(): void
    {
        $student = Student::factory()->create([
            'nis' => '20269901',
            'status' => StudentStatus::Active->value,
        ]);

        $this->expectException(QueryException::class);
        Student::factory()->create(['nis' => '20269901']);
    }

    public function test_student_deactivation_updates_status(): void
    {
        $student = Student::factory()->create([
            'status' => StudentStatus::Active->value,
        ]);

        $student->update(['status' => StudentStatus::Inactive->value]);

        $this->assertSame(StudentStatus::Inactive, $student->fresh()->status);
    }

    public function test_activating_academic_year_deactivates_others_and_syncs_school_setting(): void
    {
        $setting = SchoolSetting::query()->create(['school_name' => 'MA Contoh']);
        $year1 = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true]);
        $year2 = AcademicYear::factory()->create(['name' => '2026/2027', 'is_active' => false]);

        $year2->activate();

        $this->assertFalse($year1->fresh()->is_active);
        $this->assertTrue($year2->fresh()->is_active);
        $this->assertSame($year2->id, $setting->fresh()->active_academic_year_id);

        $sem1 = Semester::factory()->create([
            'academic_year_id' => $year2->id,
            'name' => 'Ganjil',
            'code' => '1',
            'is_active' => true,
        ]);
        $sem2 = Semester::factory()->create([
            'academic_year_id' => $year2->id,
            'name' => 'Genap',
            'code' => '2',
            'is_active' => false,
        ]);

        $sem2->activate();

        $this->assertFalse($sem1->fresh()->is_active);
        $this->assertTrue($sem2->fresh()->is_active);
    }

    public function test_student_promotion_preserves_previous_class_history(): void
    {
        $yearOld = AcademicYear::factory()->create(['name' => '2025/2026', 'start_date' => '2025-07-01', 'end_date' => '2026-06-30']);
        $yearNew = AcademicYear::factory()->create(['name' => '2026/2027', 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]);

        $class7 = SchoolClass::factory()->create(['code' => 'VII-A', 'name' => 'Kelas VII-A', 'level' => 7]);
        $class8 = SchoolClass::factory()->create(['code' => 'VIII-A', 'name' => 'Kelas VIII-A', 'level' => 8]);

        $student = Student::factory()->create(['status' => StudentStatus::Active->value]);

        $placementService = app(StudentPlacementService::class);
        $oldEnrollment = $placementService->enroll($student, $yearOld, $class7);

        $promoted = $placementService->promoteStudents(
            collect([$student]),
            $yearOld,
            $yearNew,
            $class8,
        );

        $this->assertCount(1, $promoted);

        $oldEnrollment->refresh();
        $this->assertSame(EnrollmentStatus::Promoted, $oldEnrollment->status);
        $this->assertSame($class7->id, $oldEnrollment->class_id);

        $newEnrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $yearNew->id)
            ->firstOrFail();

        $this->assertSame(EnrollmentStatus::Active, $newEnrollment->status);
        $this->assertSame($class8->id, $newEnrollment->class_id);
        $this->assertCount(2, $student->enrollments);
    }

    public function test_many_to_many_parent_student_relationship_supports_multi_child_and_multi_guardian(): void
    {
        $father = ParentProfile::factory()->create(['name' => 'Bapak Ahmad']);
        $mother = ParentProfile::factory()->create(['name' => 'Ibu Siti']);
        $child1 = Student::factory()->create(['full_name' => 'Anak Pertama']);
        $child2 = Student::factory()->create(['full_name' => 'Anak Kedua']);

        $father->students()->attach([
            $child1->id => ['relationship' => GuardianRelationship::Father->value, 'is_primary' => true, 'can_access_portal' => true],
            $child2->id => ['relationship' => GuardianRelationship::Father->value, 'is_primary' => true, 'can_access_portal' => true],
        ]);

        $mother->students()->attach([
            $child1->id => ['relationship' => GuardianRelationship::Mother->value, 'is_primary' => false, 'can_access_portal' => true],
        ]);

        $this->assertCount(2, $father->accessibleStudents);
        $this->assertCount(2, $child1->parents);
        $this->assertCount(1, $child2->parents);
    }

    public function test_students_excel_export_and_import_work_with_duplicate_nis_protection(): void
    {
        Storage::fake('local');

        $year = AcademicYear::factory()->active()->create(['name' => '2026/2027']);
        $class = SchoolClass::factory()->create(['code' => 'VII-B', 'name' => 'Kelas VII-B', 'level' => 7]);
        Student::factory()->create([
            'nis' => '20260099',
            'full_name' => 'Siswa Existing',
            'gender' => Gender::Male->value,
        ]);

        // Uji Export Excel
        Excel::store(new StudentsExport, 'exports/siswa.xlsx', 'local');
        Storage::disk('local')->assertExists('exports/siswa.xlsx');

        // Buat berkas Excel untuk uji Import (1 baris valid + 1 baris duplikat NIS)
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nis', 'nisn', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'telepon', 'tanggal_masuk', 'kode_kelas'],
            ['20260101', '0088776655', 'Fatimah Az-Zahra', 'P', 'Bandung', '12-03-2013', 'Jl. Melati No. 5', '081298765432', '15-07-2026', 'VII-B'],
            ['20260099', '0088776699', 'Duplikat NIS', 'L', 'Jakarta', '10-01-2013', 'Jl. Mawar', '081200000000', '15-07-2026', 'VII-B'],
        ]);

        $importPath = storage_path('framework/testing/students-import-test.xlsx');
        @mkdir(dirname($importPath), 0777, true);
        (new Xlsx($spreadsheet))->save($importPath);

        $import = new StudentsImport($year);
        Excel::import($import, $importPath);

        @unlink($importPath);

        $this->assertSame(1, $import->importedCount);
        $this->assertCount(1, $import->errors);
        $this->assertStringContainsString('20260099', $import->errors[0]);

        $importedStudent = Student::query()->where('nis', '20260101')->firstOrFail();
        $this->assertSame('Fatimah Az-Zahra', $importedStudent->full_name);
        $this->assertSame(Gender::Female, $importedStudent->gender);
        $this->assertSame($class->id, $importedStudent->activeEnrollment?->class_id);
    }
}
