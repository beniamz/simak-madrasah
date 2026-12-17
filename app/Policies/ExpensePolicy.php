<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExpensePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:Expense')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function view(User $authUser, Expense $expense): bool
    {
        return $authUser->can('View:Expense')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:Expense')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function update(User $authUser, Expense $expense): bool
    {
        return false;
    }

    public function delete(User $authUser, Expense $expense): bool
    {
        return false;
    }

    public function void(User $authUser, Expense $expense): bool
    {
        return $authUser->can('Void:Expense')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }
}
