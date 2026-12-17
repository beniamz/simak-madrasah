<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackupCommand extends Command
{
    protected $signature = 'simak:backup {--type=database : Jenis backup (database atau full)}';

    protected $description = 'Menjalankan backup database dan lampiran SIMAK MADRASAH serta memverifikasi checksum ZIP.';

    public function handle(BackupService $backupService): int
    {
        $type = (string) $this->option('type');

        $this->info("Memulai backup SIMAK MADRASAH ({$type})...");
        $history = $backupService->createBackup($type);

        $this->info("Backup selesai & terverifikasi: {$history->filename} (".$backupService->formatBytes($history->size_bytes).')');

        return self::SUCCESS;
    }
}
