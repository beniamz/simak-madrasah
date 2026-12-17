@extends('layouts.portal')

@section('title', 'Dashboard Portal')
@section('page_title', 'Dashboard Orang Tua / Wali')

@section('content')
<div class="space-y-6">
    @if (! empty($usingDefaultPassword))
        <div class="flex flex-col gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-[#1E293B] shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <x-lucide-shield-alert class="mt-0.5 h-5 w-5 shrink-0 text-[#F59E0B]" />
                <div>
                    <p class="font-bold text-[#17365D]">Anda Masih Menggunakan Kata Sandi Bawaan</p>
                    <p class="mt-0.5 text-xs text-[#64748B]">
                        Demi keamanan data administrasi dan keuangan putra/putri Anda, segera perbarui kata sandi awal Anda.
                    </p>
                </div>
            </div>
            <a href="{{ route('portal.profile.edit') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[#17365D] px-4 py-2 text-xs font-semibold text-white hover:bg-[#102846]">
                Perbarui Kata Sandi
            </a>
        </div>
    @endif

    {{-- Greeting Banner & Child Switcher --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#17365D] to-[#2563EB] p-5 text-white shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Assalamu'alaikum</p>
                <h1 class="mt-1 text-xl font-bold sm:text-2xl">{{ $parentProfile?->name ?? $user->name }}</h1>
                <p class="mt-1 text-sm text-blue-100">
                    Pantau tagihan pendidikan, status cicilan, dan bukti pembayaran putra/putri Anda di {{ $school?->school_name ?? 'Madrasah' }}.
                </p>
            </div>

            @if ($students->count() > 1)
                <form method="GET" action="{{ route('portal.dashboard') }}" class="flex flex-col gap-1.5 sm:flex-row sm:items-center">
                    <label for="student_id" class="text-xs font-medium text-blue-100">Filter Anak:</label>
                    <select
                        id="student_id"
                        name="student_id"
                        onchange="this.form.submit()"
                        class="rounded-xl border border-white/25 bg-white/15 px-3.5 py-2 text-sm font-medium text-white focus:bg-[#17365D] focus:outline-none"
                    >
                        <option value="" class="text-[#1E293B]" @selected($selectedStudent === null)>Semua Anak ({{ $students->count() }})</option>
                        @foreach ($students as $child)
                            <option value="{{ $child->id }}" class="text-[#1E293B]" @selected($selectedStudent?->id === $child->id)>
                                {{ $child->full_name }} ({{ $child->nis }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </div>

    @if ($students->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
            <x-lucide-user-x class="mx-auto h-10 w-10 text-[#F59E0B]" />
            <h2 class="mt-3 text-base font-bold text-[#1E293B]">Belum Ada Data Siswa Terhubung</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-[#64748B]">
                Akun Anda belum terhubung dengan data siswa yang memiliki izin akses portal. Silakan hubungi bagian tata usaha atau bendahara madrasah.
            </p>
        </div>
    @else
        {{-- Stat Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Total Tagihan</span>
                    <span class="rounded-lg bg-blue-50 p-2 text-[#2563EB]"><x-lucide-file-text class="h-4 w-4" /></span>
                </div>
                <p class="mt-3 text-xl font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($summary['total_billed']) }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ $selectedStudent ? $selectedStudent->full_name : $students->count() . ' siswa terhubung' }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Total Dibayar</span>
                    <span class="rounded-lg bg-emerald-50 p-2 text-[#16A34A]"><x-lucide-check-circle-2 class="h-4 w-4" /></span>
                </div>
                <p class="mt-3 text-xl font-bold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($summary['total_paid']) }}</p>
                <p class="mt-1 text-xs text-[#64748B]">{{ $summary['payment_count'] }} transaksi pembayaran sah</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Sisa Tunggakan</span>
                    <span class="rounded-lg {{ bccomp($summary['total_remaining'], '0.00', 2) > 0 ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }} p-2">
                        <x-lucide-wallet class="h-4 w-4" />
                    </span>
                </div>
                <p class="mt-3 text-xl font-bold {{ bccomp($summary['total_remaining'], '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                    {{ \App\Support\Formatters::rupiah($summary['total_remaining']) }}
                </p>
                <p class="mt-1 text-xs text-[#64748B]">
                    {{ $summary['unpaid_count'] }} tagihan aktif
                    @if ($summary['overdue_count'] > 0)
                        &bull; <span class="font-semibold text-[#DC2626]">{{ $summary['overdue_count'] }} jatuh tempo</span>
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">Notifikasi Baru</span>
                    <span class="rounded-lg bg-amber-50 p-2 text-[#F59E0B]"><x-lucide-bell class="h-4 w-4" /></span>
                </div>
                <p class="mt-3 text-xl font-bold text-[#1E293B]">{{ $unreadNotificationsCount }}</p>
                <a href="{{ route('portal.notifications.index') }}" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-[#2563EB] hover:underline">
                    Lihat semua notifikasi &rarr;
                </a>
            </div>
        </div>

        {{-- Daftar Anak --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#17365D]">Daftar Putra / Putri Terhubung</h2>
                    <p class="text-xs text-[#64748B]">Pilih anak untuk melihat rincian profil dan posisi keuangannya.</p>
                </div>
                <a href="{{ route('portal.children.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                    Kelola Tampilan Anak &rarr;
                </a>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($childSummaries as $item)
                    @php
                        $child = $item['student'];
                        $hasArrears = bccomp($item['total_remaining'], '0.00', 2) > 0;
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4 transition hover:border-[#2563EB]/50">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-[#1E293B]">{{ $child->full_name }}</p>
                                <p class="mt-0.5 text-xs text-[#64748B]">
                                    NIS: {{ $child->nis }} &bull; Kelas: {{ $child->activeEnrollment?->schoolClass?->name ?? '-' }}
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $hasArrears ? 'bg-amber-50 text-[#F59E0B]' : 'bg-emerald-50 text-[#16A34A]' }}">
                                {{ $hasArrears ? $item['unpaid_count'] . ' Tagihan Aktif' : 'Lunas' }}
                            </span>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 rounded-lg bg-slate-50 p-3 text-xs">
                            <div>
                                <p class="text-[#64748B]">Tagihan</p>
                                <p class="mt-0.5 font-semibold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($item['total_billed']) }}</p>
                            </div>
                            <div>
                                <p class="text-[#64748B]">Dibayar</p>
                                <p class="mt-0.5 font-semibold text-[#16A34A]">{{ \App\Support\Formatters::rupiah($item['total_paid']) }}</p>
                            </div>
                            <div>
                                <p class="text-[#64748B]">Sisa</p>
                                <p class="mt-0.5 font-semibold {{ $hasArrears ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">{{ \App\Support\Formatters::rupiah($item['total_remaining']) }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('portal.children.index', ['student_id' => $child->id]) }}" class="rounded-lg bg-[#17365D] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#102846]">
                                Detail Keuangan Anak
                            </a>
                            <a href="{{ route('portal.invoices.index', ['student_id' => $child->id]) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                                Tagihan
                            </a>
                            <a href="{{ route('portal.payments.index', ['student_id' => $child->id]) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                                Riwayat Bayar
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Latest Invoices & Payments --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Tagihan Terbaru --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#17365D]">Tagihan Terbaru</h2>
                    <a href="{{ route('portal.invoices.index', $selectedStudent ? ['student_id' => $selectedStudent->id] : []) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($latestInvoices->isEmpty())
                    <p class="mt-6 text-center text-sm text-[#64748B]">Belum ada data tagihan.</p>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($latestInvoices as $invoice)
                            @php
                                $effStatus = $invoice->effectiveStatus();
                                $badgeClass = match ($effStatus) {
                                    \App\Enums\InvoiceStatus::Paid => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
                                    \App\Enums\InvoiceStatus::Partial => 'bg-amber-50 text-[#F59E0B] border-amber-200',
                                    \App\Enums\InvoiceStatus::Overdue => 'bg-red-50 text-[#DC2626] border-red-200',
                                    default => 'bg-slate-100 text-[#64748B] border-slate-200',
                                };
                            @endphp
                            <a href="{{ route('portal.invoices.show', $invoice) }}" class="block rounded-xl border border-slate-200 p-3.5 transition hover:border-[#2563EB]/60 hover:bg-slate-50/70">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[#1E293B]">{{ $invoice->title }}</p>
                                        <p class="mt-0.5 text-xs text-[#64748B]">
                                            {{ $invoice->student->full_name }} &bull; {{ $invoice->invoice_number }} &bull; JT: {{ \App\Support\Formatters::date($invoice->due_date) }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                        {{ $effStatus->label() }}
                                    </span>
                                </div>
                                <div class="mt-2 flex items-center justify-between text-xs">
                                    <span class="text-[#64748B]">Total: {{ \App\Support\Formatters::rupiah($invoice->total_amount) }}</span>
                                    <span class="font-bold {{ bccomp($invoice->remaining_amount, '0.00', 2) > 0 ? 'text-[#DC2626]' : 'text-[#16A34A]' }}">
                                        Sisa: {{ \App\Support\Formatters::rupiah($invoice->remaining_amount) }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Histori Pembayaran Terbaru --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#17365D]">Pembayaran Terbaru</h2>
                    <a href="{{ route('portal.payments.index', $selectedStudent ? ['student_id' => $selectedStudent->id] : []) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($latestPayments->isEmpty())
                    <p class="mt-6 text-center text-sm text-[#64748B]">Belum ada riwayat pembayaran.</p>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($latestPayments as $payment)
                            @php
                                $isVoided = $payment->status === \App\Enums\PaymentStatus::Voided;
                            @endphp
                            <div class="rounded-xl border border-slate-200 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs font-bold text-[#17365D]">{{ $payment->transaction_number }}</p>
                                        <p class="mt-0.5 text-xs text-[#64748B]">
                                            {{ $payment->student->full_name }} &bull; {{ \App\Support\Formatters::date($payment->payment_date) }} &bull; {{ $payment->paymentMethod->name }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isVoided ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50 text-[#16A34A]' }}">
                                        {{ $payment->status->label() }}
                                    </span>
                                </div>
                                <div class="mt-2.5 flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-[#1E293B]">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('portal.payments.show', $payment) }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                                            Detail
                                        </a>
                                        <a href="{{ route('portal.payments.receipt', $payment) }}" target="_blank" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-[#17365D] hover:bg-slate-200">
                                            Kuitansi
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        @if ($school?->bank_name || $school?->bank_account_number)
            <section class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-[#1E293B] sm:p-5">
                <p class="font-bold text-[#17365D]">Informasi Rekening Pembayaran Resmi Madrasah</p>
                <p class="mt-1">
                    {{ $school->bank_name ?? '-' }} &bull; No. Rekening: <strong class="font-mono">{{ $school->bank_account_number ?? '-' }}</strong>
                    @if ($school->bank_account_holder)
                        a.n. <strong>{{ $school->bank_account_holder }}</strong>
                    @endif
                </p>
                <p class="mt-1 text-[#64748B]">Bukti transfer dapat ditunjukkan kepada petugas pembayaran madrasah untuk diterbitkan kuitansi resmi.</p>
            </section>
        @endif
    @endif
</div>
@endsection
