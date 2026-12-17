<?php

namespace Database\Seeders;

use App\Enums\CashAccountType;
use App\Models\CashAccount;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class FinanceDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $kasTunai = CashAccount::query()->firstOrCreate(
            ['code' => 'KAS-TUNAI'],
            [
                'name' => 'Kas Tunai Madrasah',
                'account_type' => CashAccountType::Cash->value,
                'opening_balance' => '0.00',
                'opening_balance_date' => now()->toDateString(),
                'is_active' => true,
            ],
        );

        $bankMadrasah = CashAccount::query()->firstOrCreate(
            ['code' => 'BANK-UTAMA'],
            [
                'name' => 'Rekening Bank Madrasah',
                'account_type' => CashAccountType::Bank->value,
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'opening_balance' => '0.00',
                'opening_balance_date' => now()->toDateString(),
                'is_active' => true,
            ],
        );

        $methods = [
            ['code' => 'cash', 'name' => 'Tunai', 'requires_reference' => false, 'default_cash_account_id' => $kasTunai->getKey(), 'sort_order' => 1],
            ['code' => 'bank_transfer', 'name' => 'Transfer Bank', 'requires_reference' => true, 'default_cash_account_id' => $bankMadrasah->getKey(), 'sort_order' => 2],
            ['code' => 'qris', 'name' => 'QRIS (Pencatatan Manual)', 'requires_reference' => true, 'default_cash_account_id' => $bankMadrasah->getKey(), 'sort_order' => 3],
        ];

        foreach ($methods as $method) {
            PaymentMethod::query()->firstOrCreate(
                ['code' => $method['code']],
                [
                    'name' => $method['name'],
                    'requires_reference' => $method['requires_reference'],
                    'default_cash_account_id' => $method['default_cash_account_id'],
                    'is_active' => true,
                    'sort_order' => $method['sort_order'],
                ],
            );
        }

        $expenseCategories = [
            ['code' => 'HONOR', 'name' => 'Honor Guru'],
            ['code' => 'ATK', 'name' => 'ATK'],
            ['code' => 'OPERASIONAL', 'name' => 'Operasional'],
            ['code' => 'LISTRIK', 'name' => 'Listrik'],
            ['code' => 'AIR', 'name' => 'Air'],
            ['code' => 'PEMELIHARAAN', 'name' => 'Pemeliharaan'],
            ['code' => 'KEGIATAN', 'name' => 'Kegiatan Siswa'],
            ['code' => 'PERLENGKAPAN', 'name' => 'Pembelian Perlengkapan'],
            ['code' => 'LAINNYA', 'name' => 'Pengeluaran Lainnya'],
        ];

        foreach ($expenseCategories as $cat) {
            ExpenseCategory::query()->firstOrCreate(
                ['code' => $cat['code']],
                [
                    'name' => $cat['name'],
                    'is_active' => true,
                ],
            );
        }
    }
}
