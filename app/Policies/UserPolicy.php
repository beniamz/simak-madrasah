<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function view(User $authUser, User $model): bool
    {
        return $authUser->can('View:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function update(User $authUser, User $model): bool
    {
        return $authUser->can('Update:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function delete(User $authUser, User $model): bool
    {
        if ($authUser->is($model)) {
            return false;
        }

        return $authUser->can('Delete:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function restore(User $authUser, User $model): bool
    {
        return $authUser->can('Restore:User') || $authUser->hasRole(UserRole::SuperAdmin->value);
    }

    public function forceDelete(User $authUser, User $model): bool
    {
        return false;
    }
}
