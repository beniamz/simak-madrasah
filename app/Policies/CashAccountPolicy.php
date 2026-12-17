<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CashAccount;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashAccountPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:CashAccount')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function view(User $authUser, CashAccount $cashAccount): bool
    {
        return $authUser->can('View:CashAccount')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:CashAccount')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function update(User $authUser, CashAccount $cashAccount): bool
    {
        return $authUser->can('Update:CashAccount')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function delete(User $authUser, CashAccount $cashAccount): bool
    {
        if ($cashAccount->cashTransactions()->exists() || $cashAccount->payments()->exists()) {
            return false;
        }

        return $authUser->can('Delete:CashAccount')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }
}
