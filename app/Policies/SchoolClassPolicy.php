<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class SchoolClassPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:SchoolClass')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, SchoolClass $schoolClass): bool
    {
        return $authUser->can('View:SchoolClass')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:SchoolClass') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, SchoolClass $schoolClass): bool
    {
        return $authUser->can('Update:SchoolClass') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, SchoolClass $schoolClass): bool
    {
        if ($schoolClass->enrollments()->exists()) {
            return false;
        }

        return $authUser->can('Delete:SchoolClass') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function restore(User $authUser, SchoolClass $schoolClass): bool
    {
        return $authUser->can('Restore:SchoolClass') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
