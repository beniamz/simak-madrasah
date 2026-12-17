<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ParentProfile;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ParentProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:ParentProfile')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, ParentProfile $parentProfile): bool
    {
        return $authUser->can('View:ParentProfile')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:ParentProfile') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, ParentProfile $parentProfile): bool
    {
        return $authUser->can('Update:ParentProfile') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, ParentProfile $parentProfile): bool
    {
        return $authUser->can('Delete:ParentProfile') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function restore(User $authUser, ParentProfile $parentProfile): bool
    {
        return $authUser->can('Restore:ParentProfile') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
