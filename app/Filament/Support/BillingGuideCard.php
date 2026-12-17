<?php

namespace App\Filament\Support;

use Filafly\Icons\Lucide\Enums\Lucide;
use Filament\Schemas\Components\Callout;
use Illuminate\Support\HtmlString;

class BillingGuideCard
{
    public static function make(string $currentMenu): Callout
    {
        $steps = [
            'rules' => [
                'num' => '1',
                'title' => 'Pengaturan Tarif',
                'desc' => 'Menetapkan nominal resmi per Jenis Pembayaran, Tahun Ajaran, Target Kelas (atau seluruh kelas), Frekuensi, serta batas cicilan. Perubahan tarif hanya berlaku ke depan dan tidak mengubah tagihan lama.',
            ],
            'schedules' => [
                'num' => '2',
                'title' => 'Jadwal Pembayaran',
                'desc' => 'Menyusun kalender periode penagihan dan tanggal jatuh tempo resmi (mis. SPP Juli 2026 s.d. Juni 2027) dari aturan tarif aktif sebagai jadwal acuan penagihan madrasah.',
            ],
            'generate' => [
                'num' => '3',
                'title' => 'Generate Tagihan',
                'desc' => 'Menerbitkan tagihan massal otomatis untuk semua siswa aktif, per kelas, atau siswa terpilih berdasarkan Pengaturan Tarif aktif, sekaligus mencegah tagihan ganda untuk periode yang sama.',
            ],
            'invoices' => [
                'num' => '4',
                'title' => 'Daftar Tagihan',
                'desc' => 'Memantau seluruh tagihan terbit serta membuat tagihan manual khusus per siswa (mis. tagihan susulan siswa pindahan atau biaya kegiatan khusus di luar generate massal).',
            ],
        ];

        $current = $steps[$currentMenu] ?? $steps['rules'];

        $listHtml = '<div style="margin-top: 0.5rem; line-height: 1.55;">'
            .'<p style="margin: 0 0 0.6rem 0;"><strong>Fungsi Menu Ini ('
            .e($current['title']).'):</strong> '.e($current['desc']).'</p>'
            .'<p style="margin: 0 0 0.35rem 0; font-weight: 600;">Alur Keterkaitan Menu Penagihan (Urutan Penggunaan):</p>'
            .'<ol style="margin: 0; padding-left: 1.25rem;">';

        foreach ($steps as $key => $step) {
            $isActive = $key === $currentMenu;
            $badge = $isActive ? ' <strong>[Sedang Dibuka]</strong>' : '';
            $listHtml .= '<li style="margin-bottom: 0.25rem;"><strong>'.e($step['title']).'</strong>'.$badge.' &mdash; '.e($step['desc']).'</li>';
        }

        $listHtml .= '</ol></div>';

        return Callout::make("Panduan & Tujuan Menu: {$current['title']}")
            ->info()
            ->icon(Lucide::Info)
            ->description(new HtmlString($listHtml))
            ->columnSpanFull();
    }
}
