<?php

namespace App\Exports;

use App\Models\Student;
use App\Support\Formatters;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?string $status = null,
        private readonly ?int $classId = null,
        private readonly ?int $academicYearId = null,
    ) {}

    public function query(): Builder
    {
        return Student::query()
            ->with(['activeEnrollment.schoolClass', 'activeEnrollment.academicYear'])
            ->when($this->status, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($this->classId || $this->academicYearId, function (Builder $query): void {
                $query->whereHas('enrollments', function (Builder $q): void {
                    $q->when($this->classId, fn (Builder $sub) => $sub->where('class_id', $this->classId))
                        ->when($this->academicYearId, fn (Builder $sub) => $sub->where('academic_year_id', $this->academicYearId));
                });
            })
            ->orderBy('full_name');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'NIS',
            'NISN',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Kelas Aktif',
            'Tahun Ajaran',
            'Alamat',
            'No. Telepon',
            'Tanggal Masuk',
            'Status',
        ];
    }

    /**
     * @param  Student  $row
     * @return array<int, string>
     */
    public function map($row): array
    {
        return [
            $row->nis,
            $row->nisn ?? '-',
            $row->full_name,
            $row->gender?->label() ?? '-',
            $row->birth_place ?? '-',
            Formatters::date($row->birth_date),
            $row->activeEnrollment?->schoolClass?->name ?? '-',
            $row->activeEnrollment?->academicYear?->name ?? '-',
            $row->address ?? '-',
            $row->phone ?? '-',
            Formatters::date($row->enrollment_date),
            $row->status?->label() ?? '-',
        ];
    }
}
