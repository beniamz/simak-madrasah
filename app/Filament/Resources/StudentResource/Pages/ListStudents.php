<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Exports\StudentsExport;
use App\Exports\StudentsTemplateExport;
use App\Filament\Resources\StudentResource;
use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\Student;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label('Template Excel')
                ->icon(Lucide::FileSpreadsheet)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('create', Student::class) ?? false)
                ->action(fn (): BinaryFileResponse => Excel::download(new StudentsTemplateExport, 'template-import-siswa.xlsx')),

            Action::make('importExcel')
                ->label('Import Excel')
                ->icon(Lucide::Upload)
                ->color('info')
                ->modalDescription('Setiap baris siswa dengan kolom email_wali terisi otomatis membuat Data Orang Tua/Wali dan akun Data Pengguna (role: Orang Tua/Wali, sandi default: WaliSimak#2026). Untuk keluarga multi-anak dengan email_wali sama, sistem otomatis menautkan anak-anak ke 1 akun wali yang sama.')
                ->visible(fn (): bool => auth()->user()?->can('create', Student::class) ?? false)
                ->schema([
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran Penempatan (Opsional)')
                        ->options(fn (): array => AcademicYear::query()->orderByDesc('start_date')->pluck('name', 'id')->toArray())
                        ->default(fn (): ?int => AcademicYear::active()?->getKey()),
                    FileUpload::make('file')
                        ->label('Berkas Excel / CSV')
                        ->disk('local')
                        ->directory('temp/imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->maxSize(5120)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = Storage::disk('local')->path($data['file']);
                    $year = filled($data['academic_year_id'] ?? null)
                        ? AcademicYear::query()->find($data['academic_year_id'])
                        : null;

                    $import = new StudentsImport($year);
                    Excel::import($import, $path);
                    Storage::disk('local')->delete($data['file']);

                    $guardianSummary = $import->parentsLinkedCount > 0
                        ? " | Wali dibuat: {$import->parentsCreatedCount}, terhubung: {$import->parentsLinkedCount}, akun portal baru: {$import->portalAccountsCreatedCount}."
                        : '';

                    if ($import->errors !== []) {
                        Notification::make()
                            ->title("Import selesai: {$import->importedCount} siswa masuk, ".count($import->errors).' baris dilewati'.$guardianSummary)
                            ->body(implode("\n", array_slice($import->errors, 0, 5)))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title("{$import->importedCount} data siswa berhasil diimpor")
                        ->body($guardianSummary !== '' ? ltrim($guardianSummary, ' |') : null)
                        ->success()
                        ->send();
                }),

            Action::make('exportExcel')
                ->label('Export Excel')
                ->icon(Lucide::Download)
                ->color('success')
                ->action(function (): BinaryFileResponse {
                    $filters = $this->tableFilters ?? [];
                    $status = $filters['status']['value'] ?? null;
                    $classId = filled($filters['class_id']['value'] ?? null) ? (int) $filters['class_id']['value'] : null;
                    $yearId = filled($filters['academic_year_id']['value'] ?? null) ? (int) $filters['academic_year_id']['value'] : null;

                    return Excel::download(
                        new StudentsExport($status, $classId, $yearId),
                        'data-siswa-'.now()->format('d-m-Y').'.xlsx',
                    );
                }),

            CreateAction::make()->label('Tambah Siswa'),
        ];
    }
}
