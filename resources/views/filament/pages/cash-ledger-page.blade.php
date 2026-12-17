<x-filament-panels::page>
    {{ $this->content }}

    @php($ledger = $this->ledger)

    <x-filament::section
        heading="Rincian Mutasi Buku Kas"
        description="{{ $ledger ? 'Mutasi kas masuk, kas keluar, dan saldo berjalan untuk '.$ledger['account']->name : 'Pilih akun kas pada filter di atas untuk melihat rincian mutasi.' }}"
    >
        @if ($ledger)
            <div class="simak-ledger-wrap">
                <table class="simak-ledger-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Transaksi</th>
                            <th>Keterangan</th>
                            <th>Akun Kas</th>
                            <th class="text-right">Kas Masuk</th>
                            <th class="text-right">Kas Keluar</th>
                            <th class="text-right">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="simak-ledger-opening">
                            <td colspan="6">Saldo Awal Periode</td>
                            <td class="text-right tabular-nums">
                                {{ \App\Support\Formatters::rupiah($ledger['opening_balance']) }}
                            </td>
                        </tr>

                        @forelse ($ledger['entries'] as $row)
                            @php($tx = $row['transaction'])
                            <tr>
                                <td class="whitespace-nowrap">
                                    {{ \App\Support\Formatters::date($tx->transaction_date) }}
                                </td>
                                <td class="whitespace-nowrap font-mono">
                                    {{ $tx->reference_code }}
                                </td>
                                <td>
                                    {{ $tx->description }}
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ $ledger['account']->name }}
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums simak-in">
                                    {{ $tx->direction === \App\Enums\CashDirection::In ? \App\Support\Formatters::rupiah($tx->amount) : '-' }}
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums simak-out">
                                    {{ $tx->direction === \App\Enums\CashDirection::Out ? \App\Support\Formatters::rupiah($tx->amount) : '-' }}
                                </td>
                                <td class="whitespace-nowrap text-right tabular-nums simak-balance">
                                    {{ \App\Support\Formatters::rupiah($row['running_balance']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="simak-ledger-empty">
                                    Tidak ada mutasi kas pada rentang tanggal yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="simak-ledger-total">
                            <td colspan="4">Total &amp; Saldo Akhir Periode</td>
                            <td class="text-right tabular-nums simak-in">{{ \App\Support\Formatters::rupiah($ledger['total_in']) }}</td>
                            <td class="text-right tabular-nums simak-out">{{ \App\Support\Formatters::rupiah($ledger['total_out']) }}</td>
                            <td class="text-right tabular-nums simak-balance">{{ \App\Support\Formatters::rupiah($ledger['closing_balance']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>

    <style>
        .simak-ledger-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
        }
        .dark .simak-ledger-wrap {
            border-color: rgba(255, 255, 255, 0.12);
        }
        .simak-ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
            text-align: left;
        }
        .simak-ledger-table thead th {
            background-color: #f8fafc;
            color: #17365d;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .dark .simak-ledger-table thead th {
            background-color: rgba(255, 255, 255, 0.04);
            color: #e2e8f0;
            border-bottom-color: rgba(255, 255, 255, 0.12);
        }
        .simak-ledger-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: top;
        }
        .dark .simak-ledger-table td {
            border-bottom-color: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
        }
        .simak-ledger-table tbody tr:hover {
            background-color: #f8fafc;
        }
        .dark .simak-ledger-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03);
        }
        .simak-ledger-opening td {
            background-color: #f1f5f9;
            font-weight: 600;
            color: #17365d;
        }
        .dark .simak-ledger-opening td {
            background-color: rgba(255, 255, 255, 0.05);
            color: #f8fafc;
        }
        .simak-ledger-total td {
            background-color: #f8fafc;
            border-top: 2px solid #cbd5e1;
            border-bottom: none;
            font-weight: 700;
            padding: 0.85rem 1rem;
        }
        .dark .simak-ledger-total td {
            background-color: rgba(255, 255, 255, 0.05);
            border-top-color: rgba(255, 255, 255, 0.18);
        }
        .simak-ledger-empty {
            text-align: center;
            color: #64748b;
            padding: 2rem 1rem !important;
        }
        .simak-ledger-table .text-right {
            text-align: right;
        }
        .simak-ledger-table .whitespace-nowrap {
            white-space: nowrap;
        }
        .simak-ledger-table .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        .simak-ledger-table .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.8125rem;
        }
        .simak-in {
            color: #16a34a !important;
            font-weight: 600;
        }
        .simak-out {
            color: #dc2626 !important;
            font-weight: 600;
        }
        .simak-balance {
            color: #17365d !important;
            font-weight: 700;
        }
        .dark .simak-balance {
            color: #60a5fa !important;
        }
    </style>
</x-filament-panels::page>
