<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use App\Services\ParentPortalService;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:Student')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, Student $student): bool
    {
        if ($authUser->can('View:Student') || $authUser->hasAnyRole(UserRole::adminRoleNames())) {
            return true;
        }

        return app(ParentPortalService::class)->canAccessStudent($authUser, (int) $student->getKey());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:Student') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, Student $student): bool
    {
        return $authUser->can('Update:Student') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, Student $student): bool
    {
        return $authUser->can('Delete:Student') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function restore(User $authUser, Student $student): bool
    {
        return $authUser->can('Restore:Student') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
