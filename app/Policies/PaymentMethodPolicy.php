<?php

namespace App\Policies;

class PaymentMethodPolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'PaymentMethod';
    }
}
