<?php

namespace App\Observers;

use App\Models\SchoolSetting;
use App\Services\AuditLogService;

class SchoolSettingObserver
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function updated(SchoolSetting $setting): void
    {
        $changes = collect($setting->getChanges())->except(['updated_at'])->toArray();
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $setting->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'school_setting_updated',
            description: "Memperbarui identitas madrasah ({$setting->school_name})",
            auditable: $setting,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }
}
