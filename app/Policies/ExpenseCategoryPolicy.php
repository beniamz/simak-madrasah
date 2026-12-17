<?php

namespace App\Policies;

class ExpenseCategoryPolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'ExpenseCategory';
    }
}
