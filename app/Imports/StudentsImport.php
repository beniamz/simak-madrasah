<?php

namespace App\Imports;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentPlacementService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    /**
     * @var array<int, string>
     */
    public array $errors = [];

    public function __construct(
        private readonly ?AcademicYear $academicYear = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $activeYear = $this->academicYear ?? AcademicYear::active();
        $placementService = app(StudentPlacementService::class);

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $data = [
                'nis' => trim((string) ($row['nis'] ?? '')),
                'nisn' => filled($row['nisn'] ?? null) ? trim((string) $row['nisn']) : null,
                'nama_lengkap' => trim((string) ($row['nama_lengkap'] ?? '')),
                'jenis_kelamin' => strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L'))),
                'tempat_lahir' => filled($row['tempat_lahir'] ?? null) ? trim((string) $row['tempat_lahir']) : null,
                'tanggal_lahir' => $this->parseDate($row['tanggal_lahir'] ?? null),
                'alamat' => filled($row['alamat'] ?? null) ? trim((string) $row['alamat']) : null,
                'telepon' => filled($row['telepon'] ?? null) ? trim((string) $row['telepon']) : null,
                'tanggal_masuk' => $this->parseDate($row['tanggal_masuk'] ?? null) ?? now()->format('Y-m-d'),
                'kode_kelas' => filled($row['kode_kelas'] ?? null) ? trim((string) $row['kode_kelas']) : null,
            ];

            if ($data['nis'] === '' && $data['nama_lengkap'] === '') {
                continue;
            }

            $validator = Validator::make($data, [
                'nis' => ['required', 'string', 'max:30', 'unique:students,nis'],
                'nisn' => ['nullable', 'string', 'max:30', 'unique:students,nisn'],
                'nama_lengkap' => ['required', 'string', 'max:255'],
                'jenis_kelamin' => ['required', 'in:L,P'],
            ], [
                'nis.required' => 'NIS wajib diisi.',
                'nis.unique' => "NIS {$data['nis']} sudah terdaftar.",
                'nisn.unique' => "NISN {$data['nisn']} sudah terdaftar.",
                'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
                'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
            ]);

            if ($validator->fails()) {
                $this->errors[] = "Baris {$rowNumber}: ".implode(', ', $validator->errors()->all());

                continue;
            }

            DB::transaction(function () use ($data, $activeYear, $placementService): void {
                $student = Student::query()->create([
                    'nis' => $data['nis'],
                    'nisn' => $data['nisn'],
                    'full_name' => $data['nama_lengkap'],
                    'gender' => $data['jenis_kelamin'] === 'P' ? Gender::Female->value : Gender::Male->value,
                    'birth_place' => $data['tempat_lahir'],
                    'birth_date' => $data['tanggal_lahir'],
                    'address' => $data['alamat'],
                    'phone' => $data['telepon'],
                    'enrollment_date' => $data['tanggal_masuk'],
                    'status' => StudentStatus::Active->value,
                ]);

                if ($activeYear && $data['kode_kelas']) {
                    $schoolClass = SchoolClass::query()
                        ->where('code', $data['kode_kelas'])
                        ->orWhere('name', $data['kode_kelas'])
                        ->first();

                    if ($schoolClass) {
                        $placementService->enroll($student, $activeYear, $schoolClass);
                    }
                }

                $this->importedCount++;
            });
        }
    }

    private function parseDate(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(Date::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $raw = trim((string) $value);
        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $raw)->format('Y-m-d');
            } catch (\Throwable) {
                // Coba format tanggal berikutnya.
            }
        }

        return null;
    }
}
