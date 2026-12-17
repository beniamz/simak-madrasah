<?php

namespace App\Observers;

use App\Models\ParentProfile;
use App\Services\AuditLogService;

class ParentProfileObserver
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function created(ParentProfile $parent): void
    {
        $this->auditLogService->log(
            action: 'parent_created',
            description: "Menambahkan data orang tua/wali: {$parent->name}",
            auditable: $parent,
            newValues: $parent->only(['name', 'phone', 'email', 'user_id', 'is_active']),
        );
    }

    public function updated(ParentProfile $parent): void
    {
        $changes = collect($parent->getChanges())->except(['updated_at'])->toArray();
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $parent->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'parent_updated',
            description: "Memperbarui data orang tua/wali: {$parent->name}",
            auditable: $parent,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }

    public function deleted(ParentProfile $parent): void
    {
        $this->auditLogService->log(
            action: 'parent_deleted',
            description: "Menghapus/mengarsipkan orang tua/wali: {$parent->name}",
            auditable: $parent,
            oldValues: $parent->only(['name', 'phone', 'email']),
        );
    }
}
