<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class HandleAuthEvents
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        if (! $user->is_active) {
            Auth::guard($event->guard)->logout();

            $this->auditLogService->log(
                action: 'login_blocked_inactive',
                description: "Percobaan login ditolak karena akun nonaktif: {$user->email}",
                auditable: $user,
                actor: $user,
            );

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin madrasah.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->auditLogService->log(
            action: 'login',
            description: "Login berhasil untuk {$user->name} ({$user->email})",
            auditable: $user,
            actor: $user,
        );
    }

    public function handleFailed(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? $event->credentials['username'] ?? '-');
        $user = $event->user instanceof User ? $event->user : null;

        $this->auditLogService->log(
            action: 'failed_login',
            description: "Percobaan login gagal untuk identitas: {$email}",
            auditable: $user,
            newValues: ['identity' => $email, 'guard' => $event->guard],
            actor: $user,
        );
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $this->auditLogService->log(
            action: 'logout',
            description: "Logout oleh {$user->name} ({$user->email})",
            auditable: $user,
            actor: $user,
        );
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
        ];
    }
}
