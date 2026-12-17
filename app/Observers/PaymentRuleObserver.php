<?php

namespace App\Observers;

use App\Models\PaymentRule;
use App\Services\AuditLogService;

class PaymentRuleObserver
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function created(PaymentRule $rule): void
    {
        $this->auditLogService->log(
            action: 'payment_rule_created',
            description: "Menetapkan tarif baru untuk jenis pembayaran ID {$rule->payment_type_id} sebesar Rp".number_format((float) $rule->amount, 0, ',', '.'),
            auditable: $rule,
            newValues: $rule->only(['payment_type_id', 'academic_year_id', 'class_id', 'amount', 'frequency', 'effective_from', 'is_active']),
        );
    }

    public function updated(PaymentRule $rule): void
    {
        $changes = collect($rule->getChanges())->except(['updated_at'])->toArray();
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $rule->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'payment_rule_updated',
            description: "Memperbarui pengaturan tarif ID {$rule->getKey()}",
            auditable: $rule,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }
}
