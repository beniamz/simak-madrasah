<?php

namespace App\Policies;

class DiscountPolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'Discount';
    }
}
