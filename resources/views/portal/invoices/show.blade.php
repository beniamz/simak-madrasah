@extends('layouts.portal')

@section('title', 'Detail Tagihan ' . $invoice->invoice_number)
@section('page_title', 'Detail Tagihan')

@section('content')
@php
    $eff = $invoice->effectiveStatus();
    $badgeClass = match ($eff) {
        \App\Enums\InvoiceStatus::Paid => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
        \App\Enums\InvoiceStatus::Partial => 'bg-amber-50 text-[#F59E0B] border-amber-200',
        \App\Enums\InvoiceStatus::Overdue => 'bg-red-50 text-[#DC2626] border-red-200',
        default => 'bg-slate-100 text-[#64748B] border-slate-200',
    };
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('portal.invoices.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
            <x-lucide-arrow-left class="h-4 w-4" />
            Kembali ke Daftar Tagihan
        </a>
        <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $badgeClass }}">{{ $eff->label() }}</span>
    </div>

    {{-- Header Info --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="font-mono text-xs font-bold text-[#2563EB]">{{ $invoice->invoice_number }}</p>
                <h1 class="mt-1 text-lg font-bold text-[#17365D] sm:text-xl">{{ $invoice->title }}</h1>
                <p class="mt-1 text-xs text-[#64748B]">
                    Siswa: <strong class="text-[#1E293B]">{{ $invoice->student->full_name }} ({{ $invoice->student->nis }})</strong>
                    &bull; Kelas: <strong class="text-[#1E293B]">{{ $invoice->schoolClass?->name ?? $invoice->student->activeEnrollment?->schoolClass?->name ?? '-' }}</strong>
                    &bull; Tahun Ajaran: <strong class="text-[#1E293B]">{{ $invoice->academicYear?->name ?? '-' }}</strong>
                </p>
            </div>
            <div class="text-left sm:text-right text-xs text-[#64748B]">
                <p>Tanggal Terbit: <strong class="text-[#1E293B]">{{ \App\Support\Formatters::date($invoice->issue_date) }}</strong></p>
                <p class="mt-0.5">Jatuh Tempo: <strong class="{{ $invoice->daysOverdue() > 0 ? 'text-[#DC2626]' : 'text-[#1E293B]' }}">{{ \App\Support\Formatters::date($invoice->due_date) }}</strong></p>
                @if ($invoice->daysOverdue() > 0)
                    <p class="mt-0.5 font-semibold text-[#DC2626]">Terlambat {{ $invoice->daysOverdue() }} hari</p>
                @endif
            </div>
        </div>

        {{-- Progress & Totals --}}
        <div class="mt-5 grid gap-3 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-xs text-[#64748B]">Total Tagihan</p>
                <p class="mt-1 text-base font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($invoice->total_amount) }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50/70 p-3.5">
                <p class="text-xs text-[#64748B]">Sudah Dibayar</p>
                <p class="mt-1 text-base font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($invoice->paid_amount) }}</p>
            </div>
            <div class="rounded-xl {{ bccomp($invoice->remaining_amount, '0.00', 2) > 0 ? 'bg-red-50/70' : 'bg-emerald-50/70' }} p-3.5">
                <p class="text-xs text-[#64748B]">Sisa Tagihan</p>
                <p class="mt-1 text-base font-bold {{ bccomp($invoice->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">{{ \App\Support\Formatters::rupiah($invoice->remaining_amount) }}</p>
            </div>
            <div class="rounded-xl bg-blue-50/70 p-3.5">
                <p class="text-xs text-[#64748B]">Progres Pelunasan</p>
                <p class="mt-1 text-base font-bold text-[#2563EB]">{{ $invoice->paymentProgressPercent() }}%</p>
            </div>
        </div>

        @if ($invoice->status === \App\Enums\InvoiceStatus::Cancelled && $invoice->cancellation_reason)
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-[#64748B]">
                <strong class="text-[#1E293B]">Alasan Pembatalan Tagihan:</strong> {{ $invoice->cancellation_reason }}
            </div>
        @endif
    </section>

    {{-- Invoice Items --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-bold text-[#17365D]">Rincian Komponen Tagihan</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-[#64748B]">
                    <tr>
                        <th class="px-3.5 py-2.5">Komponen Pembayaran</th>
                        <th class="px-3.5 py-2.5">Periode</th>
                        <th class="px-3.5 py-2.5 text-right">Nominal Awal</th>
                        <th class="px-3.5 py-2.5 text-right">Diskon</th>
                        <th class="px-3.5 py-2.5 text-right">Netto</th>
                        <th class="px-3.5 py-2.5 text-right">Sisa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td class="px-3.5 py-3 font-medium text-[#1E293B]">
                                {{ $item->item_name }}
                                @if ($item->allow_installment)
                                    <span class="ml-1.5 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#2563EB]">Dapat Dicicil</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-3 text-xs text-[#64748B]">{{ $item->period_label ?? '-' }}</td>
                            <td class="px-3.5 py-3 text-right">{{ \App\Support\Formatters::rupiah($item->original_amount) }}</td>
                            <td class="px-3.5 py-3 text-right text-[#16A34A]">{{ \App\Support\Formatters::rupiah($item->discount_amount) }}</td>
                            <td class="px-3.5 py-3 text-right font-semibold">{{ \App\Support\Formatters::rupiah($item->net_amount) }}</td>
                            <td class="px-3.5 py-3 text-right font-bold {{ bccomp($item->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">{{ \App\Support\Formatters::rupiah($item->remaining_amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Allocations / Payments on this invoice --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-bold text-[#17365D]">Riwayat Pembayaran / Cicilan pada Tagihan Ini</h2>
        @if ($invoice->allocations->isEmpty())
            <p class="mt-4 text-sm text-[#64748B]">Belum ada pembayaran yang dialokasikan ke tagihan ini.</p>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($invoice->allocations as $alloc)
                    @php
                        $pay = $alloc->payment;
                        $netAlloc = bcsub((string) $alloc->allocated_amount, (string) $alloc->reversed_amount, 2);
                    @endphp
                    <div class="flex flex-col gap-2 rounded-xl border border-slate-200 p-3.5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-mono text-xs font-bold text-[#17365D]">{{ $pay->transaction_number }}</p>
                            <p class="text-xs text-[#64748B]">
                                {{ \App\Support\Formatters::date($pay->payment_date) }} &bull; {{ $pay->paymentMethod->name }}
                                &bull; Status: <strong class="{{ $pay->status === \App\Enums\PaymentStatus::Voided ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">{{ $pay->status->label() }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($netAlloc) }}</span>
                            <a href="{{ route('portal.payments.show', $pay) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                                Detail
                            </a>
                            <a href="{{ route('portal.payments.receipt', $pay) }}" target="_blank" class="rounded-lg bg-[#17365D] px-3 py-1 text-xs font-semibold text-white hover:bg-[#102846]">
                                Kuitansi
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
