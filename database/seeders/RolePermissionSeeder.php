<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Phase 1 — Pengguna, Role, Pengaturan, Audit Log
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User', 'Restore:User',
            'ViewAny:Role', 'View:Role', 'Create:Role', 'Update:Role', 'Delete:Role',
            'ViewAny:AuditLog', 'View:AuditLog',
            'ViewAny:SchoolSetting', 'View:SchoolSetting', 'Update:SchoolSetting',
            'ViewAny:SystemSetting', 'Update:SystemSetting',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleEnum->value,
                'guard_name' => 'web',
            ]);

            if ($roleEnum === UserRole::SuperAdmin) {
                $role->syncPermissions($permissions);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
