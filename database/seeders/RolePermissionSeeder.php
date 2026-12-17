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

            // Phase 3 — Konfigurasi Pembayaran
            'ViewAny:PaymentCategory', 'View:PaymentCategory', 'Create:PaymentCategory', 'Update:PaymentCategory', 'Delete:PaymentCategory', 'Restore:PaymentCategory',
            'ViewAny:PaymentType', 'View:PaymentType', 'Create:PaymentType', 'Update:PaymentType', 'Delete:PaymentType', 'Restore:PaymentType',
            'ViewAny:PaymentRule', 'View:PaymentRule', 'Create:PaymentRule', 'Update:PaymentRule', 'Delete:PaymentRule', 'Restore:PaymentRule',
            'ViewAny:PaymentSchedule', 'View:PaymentSchedule', 'Create:PaymentSchedule', 'Update:PaymentSchedule', 'Delete:PaymentSchedule',
            'ViewAny:Discount', 'View:Discount', 'Create:Discount', 'Update:Discount', 'Delete:Discount', 'Restore:Discount',
            'ViewAny:StudentPaymentExemption', 'View:StudentPaymentExemption', 'Create:StudentPaymentExemption', 'Update:StudentPaymentExemption', 'Delete:StudentPaymentExemption',

            // Phase 4 — Billing / Tagihan
            'ViewAny:Invoice', 'View:Invoice', 'Create:Invoice', 'Update:Invoice', 'Delete:Invoice',

            // Phase 5 — Transaksi Pembayaran, Void, Refund & Metode
            'ViewAny:Payment', 'View:Payment', 'Create:Payment', 'Void:Payment',
            'ViewAny:PaymentRefund', 'View:PaymentRefund', 'Create:PaymentRefund',
            'ViewAny:PaymentMethod', 'View:PaymentMethod', 'Create:PaymentMethod', 'Update:PaymentMethod', 'Delete:PaymentMethod',

            // Phase 6 — Kas, Pengeluaran & Rekonsiliasi
            'ViewAny:CashAccount', 'View:CashAccount', 'Create:CashAccount', 'Update:CashAccount', 'Delete:CashAccount',
            'ViewAny:CashTransaction', 'View:CashTransaction', 'Create:CashTransaction',
            'ViewAny:ExpenseCategory', 'View:ExpenseCategory', 'Create:ExpenseCategory', 'Update:ExpenseCategory', 'Delete:ExpenseCategory', 'Restore:ExpenseCategory',
            'ViewAny:Expense', 'View:Expense', 'Create:Expense', 'Void:Expense',
            'ViewAny:FinancialPeriod', 'Create:FinancialPeriod',

            // Phase 8 — Laporan
            'ViewAny:Report',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $readOnlyMasterAndConfig = [
            'ViewAny:AcademicYear', 'View:AcademicYear',
            'ViewAny:Semester', 'View:Semester',
            'ViewAny:SchoolClass', 'View:SchoolClass',
            'ViewAny:Student', 'View:Student',
            'ViewAny:ParentProfile', 'View:ParentProfile',
            'ViewAny:PaymentCategory', 'View:PaymentCategory',
            'ViewAny:PaymentType', 'View:PaymentType',
            'ViewAny:PaymentRule', 'View:PaymentRule',
            'ViewAny:PaymentSchedule', 'View:PaymentSchedule',
            'ViewAny:Discount', 'View:Discount',
            'ViewAny:StudentPaymentExemption', 'View:StudentPaymentExemption',
            'ViewAny:Invoice', 'View:Invoice',
            'ViewAny:Payment', 'View:Payment',
            'ViewAny:PaymentRefund', 'View:PaymentRefund',
            'ViewAny:PaymentMethod', 'View:PaymentMethod',
        ];

        $bendaharaConfigPermissions = [
            ...$readOnlyMasterAndConfig,
            'Create:PaymentCategory', 'Update:PaymentCategory', 'Delete:PaymentCategory', 'Restore:PaymentCategory',
            'Create:PaymentType', 'Update:PaymentType', 'Delete:PaymentType', 'Restore:PaymentType',
            'Create:PaymentRule', 'Update:PaymentRule', 'Delete:PaymentRule', 'Restore:PaymentRule',
            'Create:PaymentSchedule', 'Update:PaymentSchedule', 'Delete:PaymentSchedule',
            'Create:Discount', 'Update:Discount', 'Delete:Discount', 'Restore:Discount',
            'Create:StudentPaymentExemption', 'Update:StudentPaymentExemption', 'Delete:StudentPaymentExemption',
            'Create:Invoice', 'Update:Invoice', 'Delete:Invoice',
            'Create:Payment', 'Void:Payment',
            'Create:PaymentRefund',
            'Create:PaymentMethod', 'Update:PaymentMethod', 'Delete:PaymentMethod',
            'ViewAny:CashAccount', 'View:CashAccount', 'Create:CashAccount', 'Update:CashAccount', 'Delete:CashAccount',
            'ViewAny:CashTransaction', 'View:CashTransaction', 'Create:CashTransaction',
            'ViewAny:ExpenseCategory', 'View:ExpenseCategory', 'Create:ExpenseCategory', 'Update:ExpenseCategory', 'Delete:ExpenseCategory', 'Restore:ExpenseCategory',
            'ViewAny:Expense', 'View:Expense', 'Create:Expense', 'Void:Expense',
            'ViewAny:FinancialPeriod', 'Create:FinancialPeriod',
            'ViewAny:Report',
        ];

        $kepalaPermissions = [
            ...$readOnlyMasterAndConfig,
            'ViewAny:CashAccount', 'View:CashAccount',
            'ViewAny:CashTransaction', 'View:CashTransaction',
            'ViewAny:ExpenseCategory', 'View:ExpenseCategory',
            'ViewAny:Expense', 'View:Expense',
            'ViewAny:FinancialPeriod',
            'ViewAny:Report',
        ];

        $petugasPermissions = [
            ...$readOnlyMasterAndConfig,
            'Create:Payment',
        ];

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleEnum->value,
                'guard_name' => 'web',
            ]);

            match ($roleEnum) {
                UserRole::SuperAdmin => $role->syncPermissions($permissions),
                UserRole::Bendahara => $role->syncPermissions($bendaharaConfigPermissions),
                UserRole::PetugasPembayaran => $role->syncPermissions($petugasPermissions),
                UserRole::KepalaMadrasah => $role->syncPermissions($kepalaPermissions),
                UserRole::OrangTua => $role->syncPermissions([]),
            };
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
