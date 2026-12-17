<?php

namespace App\Policies;

class PaymentTypePolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'PaymentType';
    }
}
