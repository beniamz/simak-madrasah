<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SchoolSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:SchoolSetting') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function view(User $authUser, SchoolSetting $schoolSetting): bool
    {
        return $authUser->can('View:SchoolSetting') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, SchoolSetting $schoolSetting): bool
    {
        return $authUser->can('Update:SchoolSetting') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
