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

            // Phase 2 — Data Master Akademik & Wali
            'ViewAny:AcademicYear', 'View:AcademicYear', 'Create:AcademicYear', 'Update:AcademicYear', 'Delete:AcademicYear',
            'ViewAny:Semester', 'View:Semester', 'Create:Semester', 'Update:Semester', 'Delete:Semester',
            'ViewAny:SchoolClass', 'View:SchoolClass', 'Create:SchoolClass', 'Update:SchoolClass', 'Delete:SchoolClass', 'Restore:SchoolClass',
            'ViewAny:Student', 'View:Student', 'Create:Student', 'Update:Student', 'Delete:Student', 'Restore:Student',
            'ViewAny:ParentProfile', 'View:ParentProfile', 'Create:ParentProfile', 'Update:ParentProfile', 'Delete:ParentProfile', 'Restore:ParentProfile',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $readOnlyMasterPermissions = [
            'ViewAny:AcademicYear', 'View:AcademicYear',
            'ViewAny:Semester', 'View:Semester',
            'ViewAny:SchoolClass', 'View:SchoolClass',
            'ViewAny:Student', 'View:Student',
            'ViewAny:ParentProfile', 'View:ParentProfile',
        ];

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleEnum->value,
                'guard_name' => 'web',
            ]);

            match ($roleEnum) {
                UserRole::SuperAdmin => $role->syncPermissions($permissions),
                UserRole::Bendahara,
                UserRole::PetugasPembayaran,
                UserRole::KepalaMadrasah => $role->syncPermissions($readOnlyMasterPermissions),
                UserRole::OrangTua => $role->syncPermissions([]),
            };
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
