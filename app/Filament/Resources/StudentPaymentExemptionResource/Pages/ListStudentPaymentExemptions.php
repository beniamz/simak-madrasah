<?php

namespace App\Filament\Resources\StudentPaymentExemptionResource\Pages;

use App\Filament\Resources\StudentPaymentExemptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudentPaymentExemptions extends ListRecords
{
    protected static string $resource = StudentPaymentExemptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Pembebasan'),
        ];
    }
}
