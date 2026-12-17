<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\BackupHistory;
use App\Services\BackupService;
use App\Support\Formatters;
use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class BackupDatabasePage extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Backup Database';

    protected static ?string $title = 'Backup & Pemulihan Database';

    protected static string|\BackedEnum|null $navigationIcon = Lucide::DatabaseBackup;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.backup-database-page';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole(UserRole::SuperAdmin->value) ?? false;
    }

    /**
     * @return Collection<int, BackupHistory>
     */
    public function getBackupsProperty(): Collection
    {
        return BackupHistory::query()
            ->with('creator')
            ->latest('id')
            ->limit(30)
            ->get();
    }

    public function content(Schema $schema): Schema
    {
        $totalVerified = BackupHistory::query()->where('status', 'verified')->count();
        $latest = BackupHistory::query()->where('status', 'verified')->latest('id')->first();
        $failedCount = BackupHistory::query()->where('status', 'failed')->count();

        return $schema->components([
            Section::make('Status Kesehatan Backup')
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
                ->schema([
                    Stat::make('Backup Terverifikasi', (string) $totalVerified)
                        ->description('Arsip lolos cek ZIP & SHA-256')
                        ->color('success'),
                    Stat::make('Backup Terakhir', $latest ? Formatters::dateTime($latest->created_at) : 'Belum ada')
                        ->description($latest ? $latest->filename : 'Segera buat backup awal')
                        ->color('primary'),
                    Stat::make('Ukuran Terakhir', $latest ? app(BackupService::class)->formatBytes($latest->size_bytes) : '0 B')
                        ->description('Tersimpan di disk privat (local)')
                        ->color('info'),
                    Stat::make('Backup Gagal', (string) $failedCount)
                        ->description('Jadwal otomatis: 02:00 WIB harian')
                        ->color($failedCount > 0 ? 'danger' : 'gray'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backupDatabase')
                ->label('Backup Database Sekarang')
                ->icon(Lucide::Database)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Buat Backup Database Sekarang?')
                ->modalDescription('Sistem akan membuat dump seluruh tabel MySQL ke arsip ZIP terenkripsi checksum SHA-256 dan memverifikasinya.')
                ->action(function (): void {
                    $history = app(BackupService::class)->createBackup('database', Auth::user());

                    Notification::make()
                        ->title('Backup Database Terverifikasi')
                        ->body("Arsip {$history->filename} (".app(BackupService::class)->formatBytes($history->size_bytes).') berhasil dibuat dan diverifikasi.')
                        ->success()
                        ->send();
                }),
            Action::make('backupFull')
                ->label('Backup Database + Lampiran')
                ->icon(Lucide::HardDriveDownload)
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Buat Backup Lengkap (Database & Lampiran)?')
                ->modalDescription('Mencakup SQL dump serta seluruh bukti nota dan logo madrasah.')
                ->action(function (): void {
                    $history = app(BackupService::class)->createBackup('full', Auth::user());

                    Notification::make()
                        ->title('Backup Lengkap Terverifikasi')
                        ->body("Arsip {$history->filename} (".app(BackupService::class)->formatBytes($history->size_bytes).') berhasil dibuat.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function verifyEntry(int $backupId): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $backup = BackupHistory::query()->findOrFail($backupId);
        $checked = app(BackupService::class)->verifyBackup($backup, Auth::user());

        if ($checked->status === 'verified') {
            Notification::make()
                ->title('Integritas Backup Valid')
                ->body("Checksum SHA-256 dan arsip ZIP {$checked->filename} valid.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Verifikasi Backup Gagal')
                ->body($checked->error_message ?? 'Arsip tidak valid.')
                ->danger()
                ->send();
        }
    }

    public function deleteEntry(int $backupId): void
    {
        if (! self::canAccess()) {
            abort(403);
        }

        $backup = BackupHistory::query()->findOrFail($backupId);
        app(BackupService::class)->deleteBackup($backup, Auth::user());

        Notification::make()
            ->title('Backup Dihapus')
            ->success()
            ->send();
    }
}
