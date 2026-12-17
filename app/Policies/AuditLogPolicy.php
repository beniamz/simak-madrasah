<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AuditLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:AuditLog') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function view(User $authUser, AuditLog $auditLog): bool
    {
        return $authUser->can('View:AuditLog') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $authUser, AuditLog $auditLog): bool
    {
        return false;
    }
}
