<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AcademicYearPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:AcademicYear')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, AcademicYear $academicYear): bool
    {
        return $authUser->can('View:AcademicYear')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:AcademicYear') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, AcademicYear $academicYear): bool
    {
        return $authUser->can('Update:AcademicYear') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, AcademicYear $academicYear): bool
    {
        if ($academicYear->is_active || $academicYear->enrollments()->exists()) {
            return false;
        }

        return $authUser->can('Delete:AcademicYear') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
