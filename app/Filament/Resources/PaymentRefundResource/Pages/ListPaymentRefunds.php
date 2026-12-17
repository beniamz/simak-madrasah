<?php

namespace App\Filament\Resources\PaymentRefundResource\Pages;

use App\Filament\Resources\PaymentRefundResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentRefunds extends ListRecords
{
    protected static string $resource = PaymentRefundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Pengembalian Dana'),
        ];
    }
}
