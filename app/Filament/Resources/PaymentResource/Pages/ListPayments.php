<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Filament\Pages\PaymentTransactionPage;
use App\Filament\Resources\PaymentResource;
use App\Models\Payment;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newPayment')
                ->label('Input Transaksi Baru')
                ->icon(Lucide::CreditCard)
                ->visible(fn (): bool => Auth::user()?->can('create', Payment::class) ?? false)
                ->url(fn (): string => PaymentTransactionPage::getUrl()),
        ];
    }
}
