<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;
use App\Services\ParentPortalService;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->can('ViewAny:Payment')
            || $authUser->hasAnyRole(UserRole::adminRoleNames());
    }

    public function view(User $authUser, Payment $payment): bool
    {
        if ($authUser->can('View:Payment') || $authUser->hasAnyRole(UserRole::adminRoleNames())) {
            return true;
        }

        return app(ParentPortalService::class)->canAccessStudent($authUser, (int) $payment->student_id);
    }

    public function create(User $authUser): bool
    {
        return $authUser->can('Create:Payment')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
                UserRole::PetugasPembayaran->value,
            ]);
    }

    public function update(User $authUser, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $authUser, Payment $payment): bool
    {
        return false;
    }

    public function void(User $authUser, Payment $payment): bool
    {
        return $authUser->can('Void:Payment')
            || $authUser->hasAnyRole([
                UserRole::SuperAdmin->value,
                UserRole::Bendahara->value,
            ]);
    }
}
