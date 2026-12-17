<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StudentPlacementService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    /**
     * Menempatkan siswa ke kelas pada tahun ajaran tertentu tanpa mengubah histori tahun lain.
     */
    public function enroll(
        Student $student,
        AcademicYear $academicYear,
        SchoolClass $schoolClass,
        ?string $rollNumber = null,
        ?CarbonInterface $enrolledAt = null,
        ?string $notes = null,
    ): StudentEnrollment {
        return DB::transaction(function () use ($student, $academicYear, $schoolClass, $rollNumber, $enrolledAt, $notes): StudentEnrollment {
            $enrollment = StudentEnrollment::query()->updateOrCreate(
                [
                    'student_id' => $student->getKey(),
                    'academic_year_id' => $academicYear->getKey(),
                ],
                [
                    'class_id' => $schoolClass->getKey(),
                    'roll_number' => $rollNumber,
                    'status' => EnrollmentStatus::Active->value,
                    'enrolled_at' => ($enrolledAt ?? now())->toDateString(),
                    'notes' => $notes,
                ],
            );

            $this->auditLogService->log(
                action: 'student_enrolled',
                description: "Penempatan kelas {$student->full_name} ({$student->nis}) ke {$schoolClass->name} Tahun Ajaran {$academicYear->name}",
                auditable: $enrollment,
                newValues: [
                    'student_id' => $student->getKey(),
                    'academic_year_id' => $academicYear->getKey(),
                    'class_id' => $schoolClass->getKey(),
                ],
            );

            return $enrollment;
        });
    }

    /**
     * Memproses kenaikan kelas siswa ke tahun ajaran dan kelas tujuan.
     * Riwayat kelas sebelumnya tetap tersimpan dengan status 'promoted'.
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, StudentEnrollment>
     */
    public function promoteStudents(
        Collection $students,
        AcademicYear $fromAcademicYear,
        AcademicYear $toAcademicYear,
        SchoolClass $targetClass,
        ?CarbonInterface $enrolledAt = null,
        ?string $notes = null,
    ): Collection {
        if ($fromAcademicYear->is($toAcademicYear)) {
            throw new InvalidArgumentException('Tahun ajaran tujuan harus berbeda dari tahun ajaran asal.');
        }

        return DB::transaction(function () use ($students, $fromAcademicYear, $toAcademicYear, $targetClass, $enrolledAt, $notes): Collection {
            $created = collect();
            $date = ($enrolledAt ?? now())->toDateString();

            foreach ($students as $student) {
                if ($student->status !== StudentStatus::Active) {
                    continue;
                }

                StudentEnrollment::query()
                    ->where('student_id', $student->getKey())
                    ->where('academic_year_id', $fromAcademicYear->getKey())
                    ->where('status', EnrollmentStatus::Active->value)
                    ->update(['status' => EnrollmentStatus::Promoted->value]);

                $newEnrollment = StudentEnrollment::query()->updateOrCreate(
                    [
                        'student_id' => $student->getKey(),
                        'academic_year_id' => $toAcademicYear->getKey(),
                    ],
                    [
                        'class_id' => $targetClass->getKey(),
                        'status' => EnrollmentStatus::Active->value,
                        'enrolled_at' => $date,
                        'notes' => $notes ?? "Naik kelas dari {$fromAcademicYear->name}",
                    ],
                );

                $created->push($newEnrollment);
            }

            $this->auditLogService->log(
                action: 'students_promoted',
                description: "Kenaikan kelas {$created->count()} siswa dari {$fromAcademicYear->name} ke {$toAcademicYear->name} ({$targetClass->name})",
                newValues: [
                    'from_academic_year_id' => $fromAcademicYear->getKey(),
                    'to_academic_year_id' => $toAcademicYear->getKey(),
                    'target_class_id' => $targetClass->getKey(),
                    'promoted_count' => $created->count(),
                ],
            );

            return $created;
        });
    }
}
