<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SemesterPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:Semester')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, Semester $semester): bool
    {
        return $authUser->can('View:Semester')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:Semester') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, Semester $semester): bool
    {
        return $authUser->can('Update:Semester') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, Semester $semester): bool
    {
        if ($semester->is_active) {
            return false;
        }

        return $authUser->can('Delete:Semester') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
