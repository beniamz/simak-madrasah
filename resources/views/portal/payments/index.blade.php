@extends('layouts.portal')

@section('title', 'Histori Pembayaran')
@section('page_title', 'Histori Pembayaran & Kuitansi')

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('portal.payments.index') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="search" class="mb-1 block text-xs font-semibold text-[#64748B]">Cari Nomor Transaksi</label>
            <input
                id="search"
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Contoh: TRX-2026..."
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
            <label for="status" class="mb-1 block text-xs font-semibold text-[#64748B]">Status Transaksi</label>
            <select id="status" name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="posted" @selected(($filters['status'] ?? null) === 'posted')>Sah / Tercatat</option>
                <option value="voided" @selected(($filters['status'] ?? null) === 'voided')>Dibatalkan (Void)</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#17365D] px-4 py-2 text-sm font-semibold text-white hover:bg-[#102846]">
                <x-lucide-search class="h-4 w-4" />
                Cari
            </button>
            <a href="{{ route('portal.payments.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-[#64748B] hover:bg-slate-50">
                Reset
            </a>
        </div>
    </form>

    @if ($payments->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <x-lucide-receipt class="mx-auto h-10 w-10 text-slate-400" />
            <h2 class="mt-3 text-base font-bold text-[#1E293B]">Belum Ada Histori Pembayaran</h2>
            <p class="mt-1 text-sm text-[#64748B]">Transaksi pembayaran yang telah diproses petugas akan muncul di halaman ini.</p>
        </div>
    @else
        {{-- Desktop Table --}}
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3.5">No. Transaksi</th>
                            <th class="px-4 py-3.5">Tanggal</th>
                            <th class="px-4 py-3.5">Siswa</th>
                            <th class="px-4 py-3.5">Pembayaran Untuk</th>
                            <th class="px-4 py-3.5">Metode</th>
                            <th class="px-4 py-3.5 text-right">Nominal</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Bukti / Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $payment)
                            @php
                                $isVoided = $payment->status === \App\Enums\PaymentStatus::Voided;
                                $allocTitles = $payment->allocations->map(fn ($a) => $a->invoice?->title)->filter()->unique()->implode(', ');
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#17365D]">{{ $payment->transaction_number }}</td>
                                <td class="px-4 py-3.5 text-xs text-[#1E293B]">{{ \App\Support\Formatters::date($payment->payment_date) }}</td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-[#1E293B]">{{ $payment->student->full_name }}</p>
                                    <p class="text-xs text-[#64748B]">{{ $payment->student->nis }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-[#64748B]">{{ $allocTitles ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-xs text-[#1E293B]">{{ $payment->paymentMethod->name }}</td>
                                <td class="px-4 py-3.5 text-right font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isVoided ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }}">
                                        {{ $payment->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('portal.payments.show', $payment) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                                            Detail
                                        </a>
                                        <a href="{{ route('portal.payments.receipt', $payment) }}" target="_blank" class="rounded-lg bg-[#17365D] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#102846]">
                                            Kuitansi
                                        </a>
                                        <a href="{{ route('portal.payments.receipt.pdf', $payment) }}" class="rounded-lg bg-[#2563EB] px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700">
                                            PDF
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Card List --}}
        <div class="space-y-3 md:hidden">
            @foreach ($payments as $payment)
                @php
                    $isVoided = $payment->status === \App\Enums\PaymentStatus::Voided;
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-xs font-bold text-[#17365D]">{{ $payment->transaction_number }}</p>
                            <p class="mt-0.5 text-sm font-bold text-[#1E293B]">{{ $payment->student->full_name }}</p>
                            <p class="text-xs text-[#64748B]">{{ \App\Support\Formatters::date($payment->payment_date) }} &bull; {{ $payment->paymentMethod->name }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isVoided ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }}">
                            {{ $payment->status->label() }}
                        </span>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="text-base font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</span>
                        <div class="flex items-center gap-2 text-xs">
                            <a href="{{ route('portal.payments.show', $payment) }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-semibold text-[#1E293B]">Detail</a>
                            <a href="{{ route('portal.payments.receipt.pdf', $payment) }}" class="rounded-lg bg-[#2563EB] px-2.5 py-1.5 font-semibold text-white">PDF</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            {{ $payments->links() }}
        </div>
    @endif
</div>
@endsection
