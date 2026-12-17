@extends('layouts.portal')

@section('title', 'Data Anak')
@section('page_title', 'Data Anak & Ringkasan Keuangan')

@section('content')
<div class="space-y-6">
    @if ($students->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
            <x-lucide-user-x class="mx-auto h-10 w-10 text-[#F59E0B]" />
            <h2 class="mt-3 text-base font-bold text-[#1E293B]">Belum Ada Siswa Terhubung</h2>
            <p class="mt-1 text-sm text-[#64748B]">Akun Anda belum terhubung dengan data siswa yang diizinkan mengakses portal.</p>
        </div>
    @else
        {{-- Multi-child selector --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Pilih Putra / Putri</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($students as $child)
                    @php
                        $isSelected = $selectedStudent?->id === $child->id;
                    @endphp
                    <a
                        href="{{ route('portal.children.index', ['student_id' => $child->id]) }}"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition {{ $isSelected ? 'border-[#17365D] bg-[#17365D] text-white shadow-sm' : 'border-slate-200 bg-slate-50 text-[#1E293B] hover:border-[#2563EB]/50' }}"
                    >
                        <x-lucide-graduation-cap class="h-4 w-4" />
                        <span>{{ $child->full_name }}</span>
                        <span class="rounded-md px-1.5 py-0.5 text-[10px] {{ $isSelected ? 'bg-white/20 text-white' : 'bg-white text-[#64748B]' }}">
                            {{ $child->activeEnrollment?->schoolClass?->name ?? 'Tanpa Kelas' }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        @if ($selectedStudent && $childFinancials)
            {{-- Child Profile Card --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold text-[#17365D]">{{ $selectedStudent->full_name }}</h1>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-[#16A34A]">
                                {{ $selectedStudent->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-[#64748B]">
                            NIS: <strong class="text-[#1E293B]">{{ $selectedStudent->nis }}</strong>
                            @if ($selectedStudent->nisn)
                                &bull; NISN: <strong class="text-[#1E293B]">{{ $selectedStudent->nisn }}</strong>
                            @endif
                            &bull; Kelas Aktif: <strong class="text-[#1E293B]">{{ $selectedStudent->activeEnrollment?->schoolClass?->name ?? '-' }}</strong>
                            &bull; TA: <strong class="text-[#1E293B]">{{ $selectedStudent->activeEnrollment?->academicYear?->name ?? '-' }}</strong>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('portal.invoices.index', ['student_id' => $selectedStudent->id]) }}" class="rounded-xl bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                            Lihat Semua Tagihan
                        </a>
                        <a href="{{ route('portal.payments.index', ['student_id' => $selectedStudent->id]) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                            Histori Pembayaran
                        </a>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-[#64748B]">Total Kewajiban Tagihan</p>
                        <p class="mt-1 text-lg font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($childFinancials['total_billed']) }}</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50/70 p-4">
                        <p class="text-xs text-[#64748B]">Total Sudah Dibayar</p>
                        <p class="mt-1 text-lg font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($childFinancials['total_paid']) }}</p>
                    </div>
                    <div class="rounded-xl {{ bccomp($childFinancials['total_remaining'], '0.00', 2) > 0 ? 'bg-red-50/70' : 'bg-emerald-50/70' }} p-4">
                        <p class="text-xs text-[#64748B]">Sisa Tunggakan Saat Ini</p>
                        <p class="mt-1 text-lg font-bold {{ bccomp($childFinancials['total_remaining'], '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                            {{ \App\Support\Formatters::rupiah($childFinancials['total_remaining']) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-[#64748B]">
                            {{ $childFinancials['unpaid_count'] }} tagihan belum lunas &bull; {{ $childFinancials['overdue_count'] }} jatuh tempo
                        </p>
                    </div>
                </div>
            </div>

            {{-- Invoices & Payments tables for this child --}}
            <div class="grid gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-[#17365D]">Daftar Tagihan Anak</h2>
                    @if ($recentInvoices->isEmpty())
                        <p class="mt-6 text-center text-sm text-[#64748B]">Belum ada tagihan untuk siswa ini.</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($recentInvoices as $inv)
                                @php
                                    $eff = $inv->effectiveStatus();
                                    $badge = match ($eff) {
                                        \App\Enums\InvoiceStatus::Paid => 'bg-emerald-50 text-[#16A34A]',
                                        \App\Enums\InvoiceStatus::Partial => 'bg-amber-50 text-[#F59E0B]',
                                        \App\Enums\InvoiceStatus::Overdue => 'bg-red-50 text-[#DC2626]',
                                        default => 'bg-slate-100 text-[#64748B]',
                                    };
                                @endphp
                                <a href="{{ route('portal.invoices.show', $inv) }}" class="block rounded-xl border border-slate-200 p-3.5 hover:border-[#2563EB]/60">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-[#1E293B]">{{ $inv->title }}</p>
                                            <p class="text-xs text-[#64748B]">{{ $inv->invoice_number }} &bull; Jatuh Tempo: {{ \App\Support\Formatters::date($inv->due_date) }}</p>
                                        </div>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badge }}">{{ $eff->label() }}</span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-xs">
                                        <span>Tagihan: {{ \App\Support\Formatters::rupiah($inv->total_amount) }}</span>
                                        <span class="font-bold {{ bccomp($inv->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                            Sisa: {{ \App\Support\Formatters::rupiah($inv->remaining_amount) }}
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-[#17365D]">Riwayat Pembayaran Anak</h2>
                    @if ($recentPayments->isEmpty())
                        <p class="mt-6 text-center text-sm text-[#64748B]">Belum ada pembayaran tercatat untuk siswa ini.</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($recentPayments as $pay)
                                <div class="rounded-xl border border-slate-200 p-3.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-mono text-xs font-bold text-[#17365D]">{{ $pay->transaction_number }}</p>
                                            <p class="text-xs text-[#64748B]">{{ \App\Support\Formatters::date($pay->payment_date) }} &bull; {{ $pay->paymentMethod->name }}</p>
                                        </div>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $pay->status === \App\Enums\PaymentStatus::Voided ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }}">
                                            {{ $pay->status->label() }}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between">
                                        <span class="text-sm font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($pay->total_amount) }}</span>
                                        <div class="flex items-center gap-2 text-xs">
                                            <a href="{{ route('portal.payments.show', $pay) }}" class="font-semibold text-[#2563EB] hover:underline">Detail</a>
                                            <a href="{{ route('portal.payments.receipt.pdf', $pay) }}" class="rounded-lg bg-[#17365D] px-2.5 py-1 font-semibold text-white hover:bg-[#102846]">PDF Kuitansi</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        @endif
    @endif
</div>
@endsection
