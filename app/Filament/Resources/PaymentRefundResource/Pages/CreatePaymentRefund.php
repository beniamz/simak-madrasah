<?php

namespace App\Filament\Resources\PaymentRefundResource\Pages;

use App\Filament\Resources\PaymentRefundResource;
use App\Models\CashAccount;
use App\Models\Payment;
use App\Services\RefundService;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePaymentRefund extends CreateRecord
{
    protected static string $resource = PaymentRefundResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $payment = Payment::query()->findOrFail($data['payment_id']);
        $cashAccount = CashAccount::query()->findOrFail($data['cash_account_id']);

        return app(RefundService::class)->processRefund(
            payment: $payment,
            cashAccount: $cashAccount,
            amount: $data['amount'],
            reason: $data['reason'],
            refundDate: Carbon::parse($data['refund_date']),
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
