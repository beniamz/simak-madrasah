<?php

namespace App\Filament\Resources\StudentPaymentExemptionResource\Pages;

use App\Filament\Resources\StudentPaymentExemptionResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateStudentPaymentExemption extends CreateRecord
{
    protected static string $resource = StudentPaymentExemptionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['approved_by'] = Auth::id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
