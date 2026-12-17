<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PaymentRefund;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentRefundPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:PaymentRefund')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function view(User $authUser, PaymentRefund $refund): bool
    {
        return $authUser->can('View:PaymentRefund')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::KepalaMadrasah->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:PaymentRefund')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
            ]);
    }

    public function update(User $authUser, PaymentRefund $refund): bool
    {
        return false;
    }

    public function delete(User $authUser, PaymentRefund $refund): bool
    {
        return false;
    }
}
