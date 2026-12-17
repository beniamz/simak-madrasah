<?php

namespace Database\Seeders;

use App\Enums\PaymentFrequency;
use App\Models\PaymentCategory;
use App\Models\PaymentType;
use Illuminate\Database\Seeder;

class PaymentDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $bulanan = PaymentCategory::query()->firstOrCreate(
            ['code' => 'BULANAN'],
            [
                'name' => 'Bulanan',
                'description' => 'Kewajiban pembayaran rutin setiap bulan.',
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        $wajib = PaymentCategory::query()->firstOrCreate(
            ['code' => 'WAJIB'],
            [
                'name' => 'Wajib/Rutin',
                'description' => 'Kewajiban pembayaran rutin tahunan atau pendaftaran.',
                'is_active' => true,
                'sort_order' => 2,
            ],
        );

        $cicilan = PaymentCategory::query()->firstOrCreate(
            ['code' => 'CICILAN'],
            [
                'name' => 'Dapat Dicicil',
                'description' => 'Kewajiban pembayaran yang mendukung pelunasan bertahap.',
                'is_active' => true,
                'sort_order' => 3,
            ],
        );

        $types = [
            [
                'code' => 'SPP',
                'name' => 'SPP',
                'payment_category_id' => $bulanan->getKey(),
                'default_frequency' => PaymentFrequency::Monthly->value,
                'allow_installment' => false,
                'description' => 'Sumbangan Pembinaan Pendidikan bulanan.',
            ],
            [
                'code' => 'BUKU',
                'name' => 'Uang Buku',
                'payment_category_id' => $wajib->getKey(),
                'default_frequency' => PaymentFrequency::Yearly->value,
                'allow_installment' => false,
                'description' => 'Biaya buku paket dan perlengkapan belajar.',
            ],
            [
                'code' => 'PPDB',
                'name' => 'Uang PPDB',
                'payment_category_id' => $wajib->getKey(),
                'default_frequency' => PaymentFrequency::OneTime->value,
                'allow_installment' => true,
                'description' => 'Biaya Penerimaan Peserta Didik Baru.',
            ],
            [
                'code' => 'GEDUNG',
                'name' => 'Uang Gedung',
                'payment_category_id' => $cicilan->getKey(),
                'default_frequency' => PaymentFrequency::OneTime->value,
                'allow_installment' => true,
                'description' => 'Sumbangan pengembangan sarana dan prasarana madrasah.',
            ],
        ];

        foreach ($types as $type) {
            PaymentType::query()->firstOrCreate(
                ['code' => $type['code']],
                [
                    'payment_category_id' => $type['payment_category_id'],
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'default_frequency' => $type['default_frequency'],
                    'allow_installment' => $type['allow_installment'],
                    'is_active' => true,
                ],
            );
        }
    }
}
