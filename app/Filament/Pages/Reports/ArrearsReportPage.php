<?php

namespace App\Filament\Pages\Reports;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Auth;

class ArrearsReportPage extends BaseReportPage
{
    protected static ?string $navigationLabel = 'Laporan Tunggakan';

    protected static ?string $title = 'Laporan Tunggakan Siswa';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::AlertTriangle;

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return parent::canAccess()
            || (Auth::user()?->hasRole(UserRole::PetugasPembayaran->value) ?? false);
    }

    protected function reportType(): string
    {
        return 'arrears';
    }

    protected function defaultFilters(): array
    {
        return [
            'academic_year_id' => AcademicYear::active()?->getKey(),
            'only_overdue' => false,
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
            Select::make('payment_type_id')
                ->label('Jenis Pembayaran')
                ->options(fn (): array => PaymentType::query()->orderBy('name')->pluck('name', 'id')->toArray())
                ->placeholder('Semua Jenis')
                ->live(),
            Toggle::make('only_overdue')
                ->label('Hanya yang Sudah Jatuh Tempo')
                ->live(),
        ];
    }
}
