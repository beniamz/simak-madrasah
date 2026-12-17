<?php

namespace App\Observers;

use App\Models\AcademicYear;
use App\Services\AuditLogService;

class AcademicYearObserver
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function created(AcademicYear $academicYear): void
    {
        $this->auditLogService->log(
            action: 'academic_year_created',
            description: "Menambahkan tahun ajaran {$academicYear->name}",
            auditable: $academicYear,
            newValues: $academicYear->only(['name', 'start_date', 'end_date', 'is_active']),
        );
    }

    public function updated(AcademicYear $academicYear): void
    {
        $changes = collect($academicYear->getChanges())->except(['updated_at'])->toArray();
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $academicYear->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'academic_year_updated',
            description: "Memperbarui tahun ajaran {$academicYear->name}",
            auditable: $academicYear,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }
}
