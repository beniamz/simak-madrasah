<x-filament-panels::page>
    {{ $this->content }}

    @php($ledger = $this->ledger)

    @if ($ledger)
        <div class="mt-6 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs text-slate-500">Saldo Awal Periode</p>
                    <p class="mt-1 text-lg font-bold text-[#17365D]">{{ \App\Support\Formatters::rupiah($ledger['opening_balance']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs text-slate-500">Total Kas Masuk</p>
                    <p class="mt-1 text-lg font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($ledger['total_in']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs text-slate-500">Total Kas Keluar</p>
                    <p class="mt-1 text-lg font-bold text-[#DC2626]">{{ \App\Support\Formatters::rupiah($ledger['total_out']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-xs text-slate-500">Saldo Akhir Buku Kas</p>
                    <p class="mt-1 text-lg font-bold text-[#2563EB]">{{ \App\Support\Formatters::rupiah($ledger['closing_balance']) }}</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-[#17365D]">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">No. Transaksi</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3">Akun Kas</th>
                            <th class="px-4 py-3 text-right">Kas Masuk</th>
                            <th class="px-4 py-3 text-right">Kas Keluar</th>
                            <th class="px-4 py-3 text-right">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr class="bg-slate-50/70 font-medium">
                            <td class="px-4 py-2.5" colspan="6">Saldo Awal</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ \App\Support\Formatters::rupiah($ledger['opening_balance']) }}</td>
                        </tr>
                        @forelse ($ledger['entries'] as $row)
                            @php($tx = $row['transaction'])
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2.5">{{ \App\Support\Formatters::date($tx->transaction_date) }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs">{{ $tx->reference_code }}</td>
                                <td class="px-4 py-2.5">{{ $tx->description }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5">{{ $ledger['account']->name }}</td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-[#16A34A] tabular-nums">
                                    {{ $tx->direction === \App\Enums\CashDirection::In ? \App\Support\Formatters::rupiah($tx->amount) : '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-[#DC2626] tabular-nums">
                                    {{ $tx->direction === \App\Enums\CashDirection::Out ? \App\Support\Formatters::rupiah($tx->amount) : '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-[#1E293B] tabular-nums">
                                    {{ \App\Support\Formatters::rupiah($row['running_balance']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada mutasi kas pada rentang tanggal yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-filament-panels::page>
