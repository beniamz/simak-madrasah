<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\StudentPlacementService;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    private ?int $initialAcademicYearId = null;

    private ?int $initialClassId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->initialAcademicYearId = filled($data['initial_academic_year_id'] ?? null)
            ? (int) $data['initial_academic_year_id']
            : null;
        $this->initialClassId = filled($data['initial_class_id'] ?? null)
            ? (int) $data['initial_class_id']
            : null;

        unset($data['initial_academic_year_id'], $data['initial_class_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->initialAcademicYearId || ! $this->initialClassId) {
            return;
        }

        $year = AcademicYear::query()->find($this->initialAcademicYearId);
        $class = SchoolClass::query()->find($this->initialClassId);

        if ($year && $class) {
            app(StudentPlacementService::class)->enroll($this->getRecord(), $year, $class);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
