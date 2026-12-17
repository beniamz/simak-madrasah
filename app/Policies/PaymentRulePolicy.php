<?php

namespace App\Policies;

class PaymentRulePolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'PaymentRule';
    }
}
