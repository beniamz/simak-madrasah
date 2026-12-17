<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\SchoolSetting;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialSetupSeeder extends Seeder
{
    public function run(): void
    {
        if (! SchoolSetting::query()->exists()) {
            SchoolSetting::query()->create([
                'school_name' => 'Madrasah SIMAK',
                'foundation_name' => 'Yayasan Pendidikan Madrasah',
                'address' => 'Silakan lengkapi alamat madrasah di Pengaturan > Profil & Logo Madrasah',
                'receipt_footer_note' => 'Simpan kuitansi ini sebagai bukti pembayaran yang sah.',
                'bank_account_info' => [],
            ]);
        }

        $defaults = [
            ['group' => 'transaction_format', 'key' => 'trx_prefix', 'value' => 'TRX', 'desc' => 'Prefix nomor transaksi pembayaran siswa'],
            ['group' => 'transaction_format', 'key' => 'inv_prefix', 'value' => 'INV', 'desc' => 'Prefix nomor tagihan / invoice'],
            ['group' => 'transaction_format', 'key' => 'exp_prefix', 'value' => 'EXP', 'desc' => 'Prefix nomor pengeluaran'],
            ['group' => 'transaction_format', 'key' => 'rfd_prefix', 'value' => 'RFD', 'desc' => 'Prefix nomor pengembalian dana'],
            ['group' => 'notification', 'key' => 'due_reminder_days', 'value' => 7, 'desc' => 'Pengingat jatuh tempo (hari)'],
            ['group' => 'notification', 'key' => 'notify_parent_on_payment', 'value' => true, 'desc' => 'Notifikasi saat pembayaran dicatat'],
            ['group' => 'notification', 'key' => 'notify_parent_on_invoice', 'value' => true, 'desc' => 'Notifikasi saat tagihan baru terbit'],
        ];

        foreach ($defaults as $item) {
            if (! SystemSetting::query()->where('group', $item['group'])->where('key', $item['key'])->exists()) {
                SystemSetting::setValue($item['group'], $item['key'], $item['value'], $item['desc']);
            }
        }

        $adminEmail = env('SIMAK_ADMIN_EMAIL', 'admin@simak-madrasah.local');
        $adminPassword = env('SIMAK_ADMIN_PASSWORD');

        if (! User::query()->where('email', $adminEmail)->exists() && (app()->environment('local', 'testing') || filled($adminPassword))) {
            $admin = User::query()->create([
                'name' => 'Super Admin Madrasah',
                'username' => 'superadmin',
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword ?: 'AdminMadrasah#2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $admin->assignRole(UserRole::SuperAdmin->value);
        }
    }
}
