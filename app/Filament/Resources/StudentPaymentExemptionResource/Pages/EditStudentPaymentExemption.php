<?php

namespace App\Filament\Resources\StudentPaymentExemptionResource\Pages;

use App\Filament\Resources\StudentPaymentExemptionResource;
use Filament\Resources\Pages\EditRecord;

class EditStudentPaymentExemption extends EditRecord
{
    protected static string $resource = StudentPaymentExemptionResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
