@extends('layouts.portal')

@section('title', 'Daftar Tagihan')
@section('page_title', 'Daftar Tagihan Pendidikan')

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('portal.invoices.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="search" class="mb-1 block text-xs font-semibold text-[#64748B]">Cari Nomor / Judul Tagihan</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Contoh: INV-2026 atau SPP..."
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
            >
        </div>

        <div>
            <label for="student_id" class="mb-1 block text-xs font-semibold text-[#64748B]">Siswa / Anak</label>
            <select id="student_id" name="student_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none">
                <option value="">Semua Anak</option>
                @foreach ($students as $child)
                    <option value="{{ $child->id }}" @selected(($filters['student_id'] ?? null) == $child->id)>{{ $child->full_name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="mb-1 block text-xs font-semibold text-[#64748B]">Status Pembayaran</label>
            <select id="status" name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="unpaid" @selected(($filters['status'] ?? null) === 'unpaid')>Belum Bayar</option>
                <option value="partial" @selected(($filters['status'] ?? null) === 'partial')>Dibayar Sebagian</option>
                <option value="overdue" @selected(($filters['status'] ?? null) === 'overdue')>Jatuh Tempo</option>
                <option value="paid" @selected(($filters['status'] ?? null) === 'paid')>Lunas</option>
                <option value="cancelled" @selected(($filters['status'] ?? null) === 'cancelled')>Dibatalkan</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#17365D] px-4 py-2 text-sm font-semibold text-white hover:bg-[#102846]">
                <x-lucide-search class="h-4 w-4" />
                Terapkan Filter
            </button>
            <a href="{{ route('portal.invoices.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-[#64748B] hover:bg-slate-50">
                Reset
            </a>
        </div>
    </form>

    @if ($invoices->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <x-lucide-file-check class="mx-auto h-10 w-10 text-slate-400" />
            <h2 class="mt-3 text-base font-bold text-[#1E293B]">Tidak Ada Tagihan Ditemukan</h2>
            <p class="mt-1 text-sm text-[#64748B]">Belum ada tagihan atau tidak ada tagihan yang sesuai dengan filter yang dipilih.</p>
        </div>
    @else
        {{-- Desktop Table --}}
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3.5">Tagihan</th>
                            <th class="px-4 py-3.5">Siswa</th>
                            <th class="px-4 py-3.5">Jatuh Tempo</th>
                            <th class="px-4 py-3.5 text-right">Nominal</th>
                            <th class="px-4 py-3.5 text-right">Dibayar</th>
                            <th class="px-4 py-3.5 text-right">Sisa</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($invoices as $invoice)
                            @php
                                $eff = $invoice->effectiveStatus();
                                $badgeClass = match ($eff) {
                                    \App\Enums\InvoiceStatus::Paid => 'bg-emerald-50 text-[#16A34A]',
                                    \App\Enums\InvoiceStatus::Partial => 'bg-amber-50 text-[#F59E0B]',
                                    \App\Enums\InvoiceStatus::Overdue => 'bg-red-50 text-[#DC2626]',
                                    default => 'bg-slate-100 text-[#64748B]',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-[#1E293B]">{{ $invoice->title }}</p>
                                    <p class="font-mono text-xs text-[#64748B]">{{ $invoice->invoice_number }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-[#1E293B]">{{ $invoice->student->full_name }}</p>
                                    <p class="text-xs text-[#64748B]">{{ $invoice->student->nis }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#1E293B]">
                                    {{ \App\Support\Formatters::date($invoice->due_date) }}
                                    @if ($invoice->daysOverdue() > 0)
                                        <p class="font-semibold text-[#DC2626]">Terlambat {{ $invoice->daysOverdue() }} hari</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right font-medium">{{ \App\Support\Formatters::rupiah($invoice->total_amount) }}</td>
                                <td class="px-4 py-3.5 text-right font-medium text-[#16A34A]">{{ \App\Support\Formatters::rupiah($invoice->paid_amount) }}</td>
                                <td class="px-4 py-3.5 text-right font-bold {{ bccomp($invoice->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                    {{ \App\Support\Formatters::rupiah($invoice->remaining_amount) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">{{ $eff->label() }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('portal.invoices.show', $invoice) }}" class="inline-flex items-center rounded-lg bg-[#2563EB] px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                        Rincian
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Card List --}}
        <div class="space-y-3 md:hidden">
            @foreach ($invoices as $invoice)
                @php
                    $eff = $invoice->effectiveStatus();
                    $badgeClass = match ($eff) {
                        \App\Enums\InvoiceStatus::Paid => 'bg-emerald-50 text-[#16A34A]',
                        \App\Enums\InvoiceStatus::Partial => 'bg-amber-50 text-[#F59E0B]',
                        \App\Enums\InvoiceStatus::Overdue => 'bg-red-50 text-[#DC2626]',
                        default => 'bg-slate-100 text-[#64748B]',
                    };
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-[#1E293B]">{{ $invoice->title }}</p>
                            <p class="font-mono text-xs text-[#64748B]">{{ $invoice->invoice_number }} &bull; {{ $invoice->student->full_name }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">{{ $eff->label() }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <div>
                            <p class="text-[#64748B]">Tagihan</p>
                            <p class="font-semibold">{{ \App\Support\Formatters::rupiah($invoice->total_amount) }}</p>
                        </div>
                        <div>
                            <p class="text-[#64748B]">Dibayar</p>
                            <p class="font-semibold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($invoice->paid_amount) }}</p>
                        </div>
                        <div>
                            <p class="text-[#64748B]">Sisa</p>
                            <p class="font-bold {{ bccomp($invoice->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">{{ \App\Support\Formatters::rupiah($invoice->remaining_amount) }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="text-[#64748B]">Jatuh Tempo: {{ \App\Support\Formatters::date($invoice->due_date) }}</span>
                        <a href="{{ route('portal.invoices.show', $invoice) }}" class="rounded-lg bg-[#2563EB] px-3 py-1.5 font-semibold text-white">Lihat Rincian</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            {{ $invoices->links() }}
        </div>
    @endif
</div>
@endsection
