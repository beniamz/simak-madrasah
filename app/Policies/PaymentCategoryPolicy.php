<?php

namespace App\Policies;

class PaymentCategoryPolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'PaymentCategory';
    }
}
