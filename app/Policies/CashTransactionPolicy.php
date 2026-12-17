<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CashTransaction;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashTransactionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:CashTransaction')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function view(User $authUser, CashTransaction $transaction): bool
    {
        return $authUser->can('View:CashTransaction')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:CashTransaction')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function update(User $authUser, CashTransaction $transaction): bool
    {
        return false;
    }

    public function delete(User $authUser, CashTransaction $transaction): bool
    {
        return false;
    }
}
