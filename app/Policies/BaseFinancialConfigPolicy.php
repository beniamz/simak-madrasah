<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Model;

abstract class BaseFinancialConfigPolicy
{
    use HandlesAuthorization;

    abstract protected function subject(): string;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:'.$this->subject())
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, Model $record): bool
    {
        return $authUser->can('View:'.$this->subject())
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:'.$this->subject())
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function update(User $authUser, Model $record): bool
    {
        return $authUser->can('Update:'.$this->subject())
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function delete(User $authUser, Model $record): bool
    {
        return $authUser->can('Delete:'.$this->subject())
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function restore(User $authUser, Model $record): bool
    {
        return $authUser->can('Restore:'.$this->subject())
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }
}
