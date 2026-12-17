<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\User;
use App\Services\ParentPortalService;
use Illuminate\Database\Eloquent\Model;

class InvoicePolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'Invoice';
    }

    public function view(User $authUser, Model $record): bool
    {
        if (parent::view($authUser, $record)) {
            return true;
        }

        if ($record instanceof Invoice) {
            return app(ParentPortalService::class)->canAccessStudent($authUser, (int) $record->student_id);
        }

        return false;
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
