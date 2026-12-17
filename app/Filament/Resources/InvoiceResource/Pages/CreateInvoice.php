<?php

namespace App\Filament\Resources\InvoiceResource\Pages;

use App\Filament\Resources\InvoiceResource;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $student = Student::query()->findOrFail($data['student_id']);
        $academicYear = AcademicYear::query()->findOrFail($data['academic_year_id']);

        return app(InvoiceService::class)->createManualInvoice(
            student: $student,
            academicYear: $academicYear,
            title: $data['title'],
            issueDate: Carbon::parse($data['issue_date']),
            dueDate: Carbon::parse($data['due_date']),
            itemsData: $data['items'] ?? [],
            notes: $data['notes'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
