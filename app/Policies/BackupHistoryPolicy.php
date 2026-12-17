<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BackupHistory;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BackupHistoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function view(User $authUser, BackupHistory $backup): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function download(User $authUser, BackupHistory $backup): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, BackupHistory $backup): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
