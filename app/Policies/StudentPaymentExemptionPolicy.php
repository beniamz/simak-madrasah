<?php

namespace App\Policies;

class StudentPaymentExemptionPolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'StudentPaymentExemption';
    }
}
