<?php

namespace App\Filament\Pages\Reports;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;

class StudentPaymentReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Pembayaran Siswa';

    protected static ?string $title = 'Laporan Pembayaran per Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::UserCheck;

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return parent::canAccess()
            || (Auth::user()?->hasRole(UserRole::PetugasPembayaran->value) ?? false);
    }

    protected function reportType(): string
    {
        return 'student-payments';
    }

    protected function defaultFilters(): array
    {
        return [
            'academic_year_id' => AcademicYear::active()?->getKey(),
        ];
    }

    protected function filterComponents(): array
    {
        return [
            Select::make('academic_year_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Tahun Ajaran')
                ->live(),
            Select::make('class_id')
                ->label('Kelas')
                ->options(fn (): array => SchoolClass::query()->orderBy('level')->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Kelas')
                ->live(),
            Select::make('student_id')
                ->label('Siswa Tertentu')
                ->searchable()
                ->options(fn (): array => Student::query()->orderBy('full_name')->limit(200)->get()->mapWithKeys(fn (Student $s): array => [$s->id => "{$s->full_name} ({$s->nis})"])->toArray())
                ->placeholder('Semua Siswa Aktif')
                ->live(),
            Select::make('settlement_status')
                ->label('Status Pelunasan')
                ->options([
                    'paid' => 'Siswa Lunas',
                    'unpaid' => 'Siswa Belum Lunas',
                ])
                ->placeholder('Semua Status')
                ->live(),
        ];
    }
}
