<?php

namespace App\Policies;

class PaymentSchedulePolicy extends BaseFinancialConfigPolicy
{
    protected function subject(): string
    {
        return 'PaymentSchedule';
    }
}
