<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'Invoice';
    }

    public function adjust(User $authUser, Invoice $invoice): bool
    {
        return $authUser->can('Update:Invoice')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }

    public function cancel(User $authUser, Invoice $invoice): bool
    {
        return $authUser->can('Delete:Invoice')
            || $authUser->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Bendahara->value]);
    }
}
