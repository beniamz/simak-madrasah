<?php

namespace App\Imports;

use App\Enums\Gender;
use App\Enums\GuardianRelationship;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\ParentProfile;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentPlacementService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public const DEFAULT_PORTAL_PASSWORD = 'WaliSimak#2026';

    public int $importedCount = 0;

    public int $parentsCreatedCount = 0;

    public int $parentsLinkedCount = 0;

    public int $portalAccountsCreatedCount = 0;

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
            $emailWali = filled($row['email_wali'] ?? null) ? strtolower(trim((string) $row['email_wali'])) : null;
            $portalFlag = $this->parseBooleanFlag($row['akses_portal_wali'] ?? null, true);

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
                'nama_orang_tua' => filled($row['nama_orang_tua'] ?? ($row['nama_wali'] ?? null))
                    ? trim((string) ($row['nama_orang_tua'] ?? $row['nama_wali']))
                    : null,
                'hubungan_wali' => filled($row['hubungan_wali'] ?? null) ? strtolower(trim((string) $row['hubungan_wali'])) : 'wali',
                'no_hp_wali' => filled($row['no_hp_wali'] ?? ($row['telepon_wali'] ?? null))
                    ? trim((string) ($row['no_hp_wali'] ?? $row['telepon_wali']))
                    : null,
                'email_wali' => $emailWali,
                'alamat_wali' => filled($row['alamat_wali'] ?? null) ? trim((string) $row['alamat_wali']) : null,
                'pekerjaan_wali' => filled($row['pekerjaan_wali'] ?? null) ? trim((string) $row['pekerjaan_wali']) : null,
                'akses_portal_wali' => $portalFlag,
                'password_portal' => filled($row['password_portal'] ?? null) ? trim((string) $row['password_portal']) : null,
                'create_portal_requested' => $emailWali !== null && $portalFlag,
            ];

            if ($data['nis'] === '' && $data['nama_lengkap'] === '') {
                continue;
            }

            $validator = Validator::make($data, [
                'nis' => ['required', 'string', 'max:30', 'unique:students,nis'],
                'nisn' => ['nullable', 'string', 'max:30', 'unique:students,nisn'],
                'nama_lengkap' => ['required', 'string', 'max:255'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'email_wali' => ['nullable', 'email', 'max:255'],
            ], [
                'nis.required' => 'NIS wajib diisi.',
                'nis.unique' => "NIS {$data['nis']} sudah terdaftar.",
                'nisn.unique' => "NISN {$data['nisn']} sudah terdaftar.",
                'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
                'jenis_kelamin.in' => 'Jenis kelamin harus L atau P.',
                'email_wali.email' => 'Format email wali tidak valid.',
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

                if ($data['nama_orang_tua'] || $data['email_wali']) {
                    $this->attachOrCreateGuardian($student, $data);
                }

                $this->importedCount++;
            });
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function attachOrCreateGuardian(Student $student, array $data): void
    {
        $parent = null;

        if ($data['email_wali']) {
            $parent = ParentProfile::query()
                ->where('email', $data['email_wali'])
                ->first();

            if (! $parent) {
                $parent = User::query()
                    ->where('email', $data['email_wali'])
                    ->first()?->parentProfile;
            }
        }

        if (! $parent && $data['nama_orang_tua'] && $data['no_hp_wali']) {
            $parent = ParentProfile::query()
                ->where('name', $data['nama_orang_tua'])
                ->where('phone', $data['no_hp_wali'])
                ->first();
        }

        if (! $parent) {
            $guardianName = $data['nama_orang_tua'] ?: ('Wali '.$data['nama_lengkap']);
            $parent = ParentProfile::query()->create([
                'name' => $guardianName,
                'phone' => $data['no_hp_wali'] ?: ($data['telepon'] ?: '-'),
                'email' => $data['email_wali'],
                'address' => $data['alamat_wali'] ?: $data['alamat'],
                'occupation' => $data['pekerjaan_wali'],
                'is_active' => true,
            ]);

            $this->parentsCreatedCount++;
        } elseif ($data['email_wali'] && ! $parent->email) {
            $parent->forceFill(['email' => $data['email_wali']])->save();
        }

        if ($data['create_portal_requested'] && $data['email_wali'] && $parent->user_id === null) {
            $user = User::query()->where('email', $data['email_wali'])->first();

            if (! $user) {
                $user = User::query()->create([
                    'name' => $parent->name,
                    'username' => $this->generateUniqueUsername((string) $data['email_wali']),
                    'email' => $data['email_wali'],
                    'phone' => $parent->phone !== '-' ? $parent->phone : null,
                    'password' => Hash::make($data['password_portal'] ?: self::DEFAULT_PORTAL_PASSWORD),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
                $user->assignRole(UserRole::OrangTua->value);
                $this->portalAccountsCreatedCount++;
            }

            if ($user->hasRole(UserRole::OrangTua->value) && ! $user->hasAnyRole(UserRole::adminRoleNames())) {
                $parent->forceFill(['user_id' => $user->getKey()])->save();
            }
        }

        $relationship = $this->resolveRelationship((string) $data['hubungan_wali']);
        $hasPrimaryAlready = $student->parents()->wherePivot('is_primary', true)->exists();

        $parent->students()->syncWithoutDetaching([
            $student->getKey() => [
                'relationship' => $relationship->value,
                'is_primary' => ! $hasPrimaryAlready,
                'can_access_portal' => (bool) $data['akses_portal_wali'],
            ],
        ]);

        $this->parentsLinkedCount++;
    }

    private function generateUniqueUsername(string $email): string
    {
        $localPart = Str::before($email, '@');
        $base = Str::of($localPart)
            ->lower()
            ->replaceMatches('/[^a-z0-9._]/', '_')
            ->trim('._')
            ->limit(80, '')
            ->toString();

        if ($base === '') {
            $base = 'wali';
        }

        $candidate = $base;
        $counter = 2;

        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = "{$base}_{$counter}";
            $counter++;
        }

        return $candidate;
    }

    private function resolveRelationship(string $raw): GuardianRelationship
    {
        return match ($raw) {
            'ayah', 'bapak' => GuardianRelationship::Father,
            'ibu', 'mama', 'bunda' => GuardianRelationship::Mother,
            'keluarga', 'saudara', 'paman', 'bibi', 'kakek', 'nenek' => GuardianRelationship::Relative,
            default => GuardianRelationship::Guardian,
        };
    }

    private function parseBooleanFlag(mixed $value, bool $default): bool
    {
        if (blank($value)) {
            return $default;
        }

        $normalized = strtolower(trim((string) $value));

        if (in_array($normalized, ['ya', 'yes', 'y', '1', 'true', 'aktif'], true)) {
            return true;
        }

        if (in_array($normalized, ['tidak', 'no', 'n', '0', 'false', 'nonaktif'], true)) {
            return false;
        }

        return $default;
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
