<?php

namespace App\Services;

use App\Models\BackupHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class BackupService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    /**
     * Membuat backup database (atau database + lampiran) terkompresi ZIP,
     * lalu memverifikasi integritas arsip dan checksum SHA-256 sebelum menandainya terverifikasi.
     */
    public function createBackup(string $backupType = 'database', ?User $actor = null): BackupHistory
    {
        if (! in_array($backupType, ['database', 'full'], true)) {
            $backupType = 'database';
        }

        $resolvedActor = $actor ?? Auth::user();
        $disk = 'local';
        $timestamp = now()->format('Ymd_His_u');
        $filename = "simak-madrasah-{$backupType}-{$timestamp}.zip";
        $relativePath = "backups/{$filename}";

        $history = BackupHistory::query()->create([
            'filename' => $filename,
            'disk' => $disk,
            'path' => $relativePath,
            'size_bytes' => 0,
            'backup_type' => $backupType,
            'status' => 'running',
            'created_by' => $resolvedActor?->getKey(),
        ]);

        try {
            Storage::disk($disk)->makeDirectory('backups');
            $zipFullPath = Storage::disk($disk)->path($relativePath);

            $sqlDump = $this->generateDatabaseSqlDump();

            $zip = new ZipArchive;
            $opened = $zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($opened !== true) {
                throw new RuntimeException("Gagal membuat arsip ZIP backup (kode: {$opened}).");
            }

            $zip->addFromString('database/database.sql', $sqlDump);

            if ($backupType === 'full') {
                $this->addDirectoryToZip($zip, storage_path('app/private/attachments'), 'files/attachments');
                $this->addDirectoryToZip($zip, storage_path('app/public'), 'files/public');
            }

            $zip->close();

            $history = $this->verifyBackup($history, $resolvedActor);

            $this->auditLogService->log(
                action: 'backup_created',
                description: "Membuat dan memverifikasi backup {$backupType}: {$filename} ({$this->formatBytes($history->size_bytes)})",
                auditable: $history,
                newValues: $history->only(['filename', 'backup_type', 'size_bytes', 'checksum_sha256', 'status']),
                actor: $resolvedActor,
            );

            return $history;
        } catch (Throwable $e) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ])->save();

            $this->auditLogService->log(
                action: 'backup_failed',
                description: "Backup {$filename} gagal: {$e->getMessage()}",
                auditable: $history,
                actor: $resolvedActor,
            );

            throw $e;
        }
    }

    /**
     * Memeriksa keberadaan file, validitas struktur ZIP, isi SQL dump, dan checksum SHA-256.
     */
    public function verifyBackup(BackupHistory $history, ?User $actor = null): BackupHistory
    {
        $disk = Storage::disk($history->disk);
        $fullPath = $disk->path($history->path);

        if (! is_file($fullPath)) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => 'File arsip backup tidak ditemukan di penyimpanan.',
            ])->save();

            return $history;
        }

        $size = (int) filesize($fullPath);
        if ($size <= 0) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => 'File arsip backup kosong (0 byte).',
            ])->save();

            return $history;
        }

        $zip = new ZipArchive;
        $check = $zip->open($fullPath, ZipArchive::CHECKCONS);
        if ($check !== true) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => "Arsip ZIP rusak atau tidak valid (kode: {$check}).",
            ])->save();

            return $history;
        }

        $hasSql = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat && str_ends_with(strtolower((string) $stat['name']), '.sql') && (int) $stat['size'] > 0) {
                $hasSql = true;
                break;
            }
        }
        $zip->close();

        if (! $hasSql) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => 'Arsip ZIP tidak berisi file SQL dump yang valid.',
            ])->save();

            return $history;
        }

        $checksum = hash_file('sha256', $fullPath) ?: null;
        if ($history->checksum_sha256 && $checksum !== $history->checksum_sha256) {
            $history->forceFill([
                'status' => 'failed',
                'error_message' => 'Checksum SHA-256 tidak cocok (indikasi file berubah atau korup).',
            ])->save();

            return $history;
        }

        $history->forceFill([
            'size_bytes' => $size,
            'checksum_sha256' => $checksum,
            'status' => 'verified',
            'verified_at' => now(),
            'error_message' => null,
        ])->save();

        return $history->fresh();
    }

    public function deleteBackup(BackupHistory $history, ?User $actor = null): void
    {
        $disk = Storage::disk($history->disk);
        if ($disk->exists($history->path)) {
            $disk->delete($history->path);
        }

        $filename = $history->filename;
        $history->delete();

        $this->auditLogService->log(
            action: 'backup_deleted',
            description: "Menghapus arsip backup {$filename}",
            actor: $actor ?? Auth::user(),
        );
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'GB') {
                return number_format($value, 2, ',', '.')." {$unit}";
            }
            $value /= 1024;
        }

        return "{$bytes} B";
    }

    /**
     * Menghasilkan SQL dump kompatibel MySQL 8 via PDO sehingga tetap portabel
     * pada lingkungan tanpa utilitas CLI mysqldump di PATH.
     */
    private function generateDatabaseSqlDump(): string
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $dbName = $connection->getDatabaseName();

        $lines = [
            '-- SIMAK MADRASAH Database Backup',
            "-- Database: `{$dbName}`",
            '-- Generated at: '.now()->format('Y-m-d H:i:s').' WIB',
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        $tables = $connection->select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        foreach ($tables as $tableRow) {
            $rowArray = (array) $tableRow;
            $tableName = (string) reset($rowArray);
            $safeTable = str_replace('`', '``', $tableName);

            $createResult = $connection->select("SHOW CREATE TABLE `{$safeTable}`");
            $createArray = (array) ($createResult[0] ?? []);
            $createSql = (string) ($createArray['Create Table'] ?? end($createArray));

            $lines[] = "-- Struktur tabel `{$safeTable}`";
            $lines[] = "DROP TABLE IF EXISTS `{$safeTable}`;";
            $lines[] = $createSql.';';
            $lines[] = '';

            $records = $connection->table($tableName)->get();
            if ($records->isNotEmpty()) {
                $lines[] = "-- Data tabel `{$safeTable}`";
                foreach ($records->chunk(100) as $chunk) {
                    $first = (array) $chunk->first();
                    $colNames = array_map(fn ($col): string => '`'.str_replace('`', '``', (string) $col).'`', array_keys($first));
                    $valueGroups = [];

                    foreach ($chunk as $record) {
                        $vals = array_map(function ($val) use ($pdo): string {
                            if ($val === null) {
                                return 'NULL';
                            }
                            if (is_bool($val)) {
                                return $val ? '1' : '0';
                            }
                            if (is_int($val) || is_float($val)) {
                                return (string) $val;
                            }

                            return $pdo->quote((string) $val);
                        }, array_values((array) $record));

                        $valueGroups[] = '('.implode(', ', $vals).')';
                    }

                    $lines[] = "INSERT INTO `{$safeTable}` (".implode(', ', $colNames).") VALUES\n".implode(",\n", $valueGroups).';';
                }
                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines);
    }

    private function addDirectoryToZip(ZipArchive $zip, string $sourceDir, string $zipPrefix): void
    {
        if (! is_dir($sourceDir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        $baseLen = strlen(rtrim($sourceDir, DIRECTORY_SEPARATOR)) + 1;
        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isDir()) {
                continue;
            }

            $fullPath = $fileInfo->getPathname();
            $relative = str_replace('\\', '/', substr($fullPath, $baseLen));
            $zip->addFile($fullPath, "{$zipPrefix}/{$relative}");
        }
    }
}
