<?php

namespace App\Http\Controllers;

use App\Models\BackupHistory;
use App\Services\AuditLogService;
use App\Services\BackupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function download(BackupHistory $backup): BinaryFileResponse
    {
        Gate::authorize('download', $backup);

        $verified = $this->backupService->verifyBackup($backup, Auth::user());
        if ($verified->status !== 'verified') {
            abort(422, $verified->error_message ?: 'File backup gagal diverifikasi.');
        }

        $fullPath = Storage::disk($verified->disk)->path($verified->path);
        if (! is_file($fullPath)) {
            abort(404, 'Arsip backup tidak ditemukan.');
        }

        $this->auditLogService->log(
            action: 'backup_downloaded',
            description: "Mengunduh arsip backup {$verified->filename}",
            auditable: $verified,
            actor: Auth::user(),
        );

        return response()->download($fullPath, $verified->filename);
    }
}
