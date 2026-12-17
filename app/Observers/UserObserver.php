<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AuditLogService;

class UserObserver
{
    /**
     * Field yang diabaikan dari pencatatan perubahan rutin login.
     *
     * @var array<int, string>
     */
    private const IGNORED_DIFF_FIELDS = [
        'remember_token',
        'last_login_at',
        'updated_at',
    ];

    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function created(User $user): void
    {
        $this->auditLogService->log(
            action: 'user_created',
            description: "Menambahkan pengguna baru: {$user->name} ({$user->email})",
            auditable: $user,
            newValues: $user->only(['name', 'username', 'email', 'phone', 'is_active']),
        );
    }

    public function updated(User $user): void
    {
        $changes = collect($user->getChanges())
            ->except(self::IGNORED_DIFF_FIELDS)
            ->toArray();

        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $user->getOriginal($key);
        }

        $this->auditLogService->log(
            action: 'user_updated',
            description: "Memperbarui data pengguna: {$user->name} ({$user->email})",
            auditable: $user,
            oldValues: $oldValues,
            newValues: $changes,
        );
    }

    public function deleted(User $user): void
    {
        $this->auditLogService->log(
            action: 'user_deleted',
            description: "Menonaktifkan/menghapus pengguna: {$user->name} ({$user->email})",
            auditable: $user,
            oldValues: $user->only(['name', 'email', 'is_active']),
        );
    }

    public function restored(User $user): void
    {
        $this->auditLogService->log(
            action: 'user_restored',
            description: "Memulihkan akun pengguna: {$user->name} ({$user->email})",
            auditable: $user,
        );
    }
}
