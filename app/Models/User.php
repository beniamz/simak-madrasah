<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'name',
    'username',
    'email',
    'phone',
    'password',
    'is_active',
    'avatar_path',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Hanya pengguna aktif dengan role panel admin yang diizinkan mengakses Filament.
     * Role orang_tua dan pengguna nonaktif ditolak di level server.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->hasAnyRole(UserRole::adminRoleNames());
    }

    /**
     * Hanya pengguna aktif dengan role orang_tua yang diizinkan masuk ke Portal Orang Tua.
     */
    public function canAccessPortal(): bool
    {
        return $this->is_active && $this->hasRole(UserRole::OrangTua->value);
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class, 'user_id');
    }

    public function primaryRoleLabel(): string
    {
        $roleName = $this->roles->first()?->name;
        if (! $roleName) {
            return 'Belum Diatur';
        }

        return UserRole::tryFrom($roleName)?->label() ?? $roleName;
    }
}
