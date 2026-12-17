<x-filament-panels::page>
    {{ $this->content }}

    @php($backups = $this->backups)
    @php($backupService = app(\App\Services\BackupService::class))

    <x-filament::section
        heading="Riwayat Backup Database & Lampiran"
        description="Setiap arsip diverifikasi integritas ZIP dan checksum SHA-256 sebelum ditandai terverifikasi."
    >
        <div class="simak-backup-wrap">
            <table class="simak-backup-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Nama Arsip</th>
                        <th>Jenis</th>
                        <th class="text-right">Ukuran</th>
                        <th>Checksum SHA-256</th>
                        <th>Status</th>
                        <th>Dibuat Oleh</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($backups as $item)
                        <tr>
                            <td class="whitespace-nowrap">{{ \App\Support\Formatters::dateTime($item->created_at) }}</td>
                            <td class="font-mono">{{ $item->filename }}</td>
                            <td class="whitespace-nowrap">{{ $item->backup_type === 'full' ? 'Database + Lampiran' : 'Database' }}</td>
                            <td class="text-right tabular-nums whitespace-nowrap">{{ $backupService->formatBytes($item->size_bytes) }}</td>
                            <td class="font-mono">{{ $item->checksum_sha256 ? substr($item->checksum_sha256, 0, 16).'...' : '-' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($item->status === 'verified')
                                    <span class="simak-badge-ok">Terverifikasi</span>
                                @elseif ($item->status === 'failed')
                                    <span class="simak-badge-fail" title="{{ $item->error_message }}">Gagal</span>
                                @else
                                    <span class="simak-badge-wait">{{ ucfirst($item->status) }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">{{ $item->creator?->name ?? 'Scheduler Otomatis' }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="simak-actions">
                                    <button type="button" wire:click="verifyEntry({{ $item->id }})" class="simak-btn-verify">
                                        Verifikasi
                                    </button>
                                    @if ($item->status === 'verified')
                                        <a href="{{ route('admin.backups.download', $item) }}" class="simak-btn-dl">
                                            Unduh
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="deleteEntry({{ $item->id }})"
                                        wire:confirm="Hapus arsip backup {{ $item->filename }}?"
                                        class="simak-btn-del"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="simak-backup-empty">
                                Belum ada riwayat backup. Klik tombol "Backup Database Sekarang" di pojok kanan atas untuk membuat backup pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section
        heading="Panduan Pemulihan Database (Restore) & Penjadwalan"
        description="Prosedur standar pemulihan data apabila terjadi gangguan server."
    >
        <div class="simak-guide">
            <ol>
                <li>Unduh arsip backup berstatus <strong>Terverifikasi</strong> dan cocokkan checksum SHA-256 pada server tujuan.</li>
                <li>Ekstrak file ZIP, lalu ambil berkas <code>database/database.sql</code> serta folder <code>files/</code> (jika menggunakan backup lengkap).</li>
                <li>Jalankan perintah CLI pemulihan pada server MySQL 8:
                    <pre>mysql -u root -p simak_madrasah &lt; database/database.sql</pre>
                </li>
                <li>Untuk penjadwalan otomatis di server Linux/VPS, pastikan cron menjalankan Laravel Scheduler setiap menit:
                    <pre>* * * * * cd /var/www/simak-madrasah &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
                </li>
                <li>Simpan salinan berkala arsip backup di penyimpanan terpisah (<em>off-site / cloud storage</em>) sesuai SOP madrasah.</li>
            </ol>
        </div>
    </x-filament::section>

    <style>
        .simak-backup-wrap { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 0.75rem; }
        .dark .simak-backup-wrap { border-color: rgba(255, 255, 255, 0.12); }
        .simak-backup-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left; }
        .simak-backup-table thead th { background-color: #f8fafc; color: #17365d; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; padding: 0.75rem 1rem; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .dark .simak-backup-table thead th { background-color: rgba(255, 255, 255, 0.04); color: #e2e8f0; border-bottom-color: rgba(255, 255, 255, 0.12); }
        .simak-backup-table td { padding: 0.7rem 1rem; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
        .dark .simak-backup-table td { border-bottom-color: rgba(255, 255, 255, 0.08); color: #e2e8f0; }
        .simak-backup-table .text-right { text-align: right; }
        .simak-backup-table .whitespace-nowrap { white-space: nowrap; }
        .simak-backup-table .tabular-nums { font-variant-numeric: tabular-nums; }
        .simak-backup-table .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.8rem; }
        .simak-backup-empty { text-align: center; color: #64748b; padding: 2rem 1rem !important; }
        .simak-badge-ok { background: #dcfce7; color: #15803d; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 9999px; }
        .simak-badge-fail { background: #fee2e2; color: #b91c1c; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 9999px; }
        .simak-badge-wait { background: #fef3c7; color: #b45309; font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.55rem; border-radius: 9999px; }
        .simak-actions { display: inline-flex; gap: 0.4rem; }
        .simak-btn-verify, .simak-btn-dl, .simak-btn-del { font-size: 0.75rem; font-weight: 600; padding: 0.3rem 0.65rem; border-radius: 0.5rem; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #ffffff; color: #1e293b; }
        .simak-btn-dl { background: #2563eb; border-color: #2563eb; color: #ffffff; }
        .simak-btn-del { color: #dc2626; border-color: #fecaca; }
        .simak-guide { font-size: 0.875rem; color: #334155; line-height: 1.6; }
        .dark .simak-guide { color: #cbd5e1; }
        .simak-guide ol { margin: 0; padding-left: 1.25rem; }
        .simak-guide li { margin-bottom: 0.5rem; }
        .simak-guide pre { background: #0f172a; color: #e2e8f0; padding: 0.65rem 0.9rem; border-radius: 0.5rem; overflow-x: auto; font-size: 0.8rem; margin-top: 0.35rem; }
    </style>
</x-filament-panels::page>
