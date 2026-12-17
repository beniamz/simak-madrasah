<?php

namespace App\Observers;

use App\Models\Student;
use App\Services\AuditLogService;

class StudentObserver
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function created(Student $student): void
    {
        $this->auditLogService->log(
            action: 'student_created',
            description: "Menambahkan data siswa: {$student->full_name} (NIS: {$student->nis})",
            auditable: $student,
            newValues: $student->only(['nis', 'nisn', 'full_name', 'gender', 'status']),
        );
    }

    public function updated(Student $student): void
    {
        $changes = collect($student->getChanges())->except(['updated_at'])->toArray();
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $student->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'student_updated',
            description: "Memperbarui data siswa: {$student->full_name} (NIS: {$student->nis})",
            auditable: $student,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }

    public function deleted(Student $student): void
    {
        $this->auditLogService->log(
            action: 'student_deleted',
            description: "Menghapus/mengarsipkan siswa: {$student->full_name} (NIS: {$student->nis})",
            auditable: $student,
            oldValues: $student->only(['nis', 'full_name', 'status']),
        );
    }
}
