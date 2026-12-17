<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Daftar atribut sensitif yang tidak boleh dicatat ke audit log.
     *
     * @var array<int, string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'token',
        'api_key',
        'secret',
    ];

    /**
     * Catat aktivitas pengguna atau perubahan data penting ke tabel audit_logs.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        string $action,
        string $description,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $reason = null,
        ?User $actor = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        $sanitizedOld = $this->sanitizeValues($oldValues);
        $sanitizedNew = $this->sanitizeValues($newValues);

        return AuditLog::query()->create([
            'user_id' => $resolvedActor?->getKey(),
            'user_name' => $resolvedActor?->name,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'description' => $description,
            'old_values' => $sanitizedOld !== [] ? $sanitizedOld : null,
            'new_values' => $sanitizedNew !== [] ? $sanitizedNew : null,
            'reason' => $reason,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitizeValues(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $clean[$key] = '[DIRAHASIAKAN]';

                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitizeValues($value) : $value;
        }

        return $clean;
    }
}
