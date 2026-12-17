<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:Role') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function view(User $authUser, Role $role): bool
    {
        return $authUser->can('View:Role') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:Role') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, Role $role): bool
    {
        return $authUser->can('Update:Role') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, Role $role): bool
    {
        if (in_array($role->name, array_column(UserRole::cases(), 'value'), true)) {
            return false;
        }

        return $authUser->can('Delete:Role') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }
}
