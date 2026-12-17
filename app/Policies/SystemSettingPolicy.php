<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SystemSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:SystemSetting') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, SystemSetting $systemSetting): bool
    {
        return $authUser->can('Update:SystemSetting') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
