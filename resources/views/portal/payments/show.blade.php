@extends('layouts.portal')

@section('title', 'Detail Pembayaran ' . $payment->transaction_number)
@section('page_title', 'Detail Transaksi Pembayaran')

@section('content')
@php
    $isVoided = $payment->status === \App\Enums\PaymentStatus::Voided;
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('portal.payments.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
            <x-lucide-arrow-left class="h-4 w-4" />
            Kembali ke Histori Pembayaran
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('portal.payments.receipt', $payment) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-[#17365D] px-4 py-2 text-xs font-semibold text-white hover:bg-[#102846]">
                <x-lucide-printer class="h-4 w-4" />
                Lihat &amp; Cetak Kuitansi
            </a>
            <a href="{{ route('portal.payments.receipt.pdf', $payment) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                <x-lucide-download class="h-4 w-4" />
                Unduh PDF Kuitansi
            </a>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="font-mono text-sm font-bold text-[#17365D]">{{ $payment->transaction_number }}</p>
                <p class="mt-1 text-xs text-[#64748B]">
                    Tanggal Pembayaran: <strong class="text-[#1E293B]">{{ \App\Support\Formatters::date($payment->payment_date) }}</strong>
                    &bull; Petugas Penerima: <strong class="text-[#1E293B]">{{ $payment->receiver?->name ?? '-' }}</strong>
                </p>
            </div>
            <span class="self-start rounded-full px-3 py-1 text-xs font-bold {{ $isVoided ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }}">
                {{ $payment->status->label() }}
            </span>
        </div>

        @if ($isVoided)
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-[#DC2626]">
                <strong>Transaksi Dibatalkan:</strong> {{ $payment->void_reason }}
            </div>
        @endif

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-xs text-[#64748B]">Siswa</p>
                <p class="mt-1 text-sm font-bold text-[#1E293B]">{{ $payment->student->full_name }}</p>
                <p class="text-xs text-[#64748B]">NIS: {{ $payment->student->nis }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-xs text-[#64748B]">Metode Pembayaran</p>
                <p class="mt-1 text-sm font-bold text-[#1E293B]">{{ $payment->paymentMethod->name }}</p>
                <p class="text-xs text-[#64748B]">Ref: {{ $payment->reference_number ?: '-' }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50/70 p-3.5">
                <p class="text-xs text-[#64748B]">Total Nominal Dibayar</p>
                <p class="mt-1 text-base font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5">
                <p class="text-xs text-[#64748B]">Penyetor / Catatan</p>
                <p class="mt-1 text-sm font-semibold text-[#1E293B]">{{ $payment->payer_name ?: 'Orang Tua/Wali' }}</p>
                <p class="text-xs text-[#64748B]">{{ $payment->notes ?: '-' }}</p>
            </div>
        </div>
    </section>

    {{-- Alokasi ke Tagihan --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-bold text-[#17365D]">Rincian Tagihan yang Dibayarkan</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-[#64748B]">
                    <tr>
                        <th class="px-3.5 py-2.5">Nomor Tagihan</th>
                        <th class="px-3.5 py-2.5">Judul Tagihan</th>
                        <th class="px-3.5 py-2.5 text-right">Dialokasikan</th>
                        <th class="px-3.5 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($payment->allocations as $alloc)
                        <tr>
                            <td class="px-3.5 py-3 font-mono text-xs font-semibold text-[#17365D]">{{ $alloc->invoice->invoice_number }}</td>
                            <td class="px-3.5 py-3 text-[#1E293B]">{{ $alloc->invoice->title }}</td>
                            <td class="px-3.5 py-3 text-right font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($alloc->allocated_amount) }}</td>
                            <td class="px-3.5 py-3 text-right">
                                <a href="{{ route('portal.invoices.show', $alloc->invoice) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                                    Lihat Tagihan
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
