@extends('layouts.portal')

@section('title', 'Dashboard Orang Tua')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#2563EB]">Assalamu'alaikum</p>
                    <h1 class="mt-1 text-xl font-bold text-[#17365D]">{{ $user->name }}</h1>
                    <p class="mt-1 text-sm text-[#64748B]">Selamat datang di Portal Pemantauan Administrasi &amp; Keuangan {{ $school?->school_name ?? 'SIMAK MADRASAH' }}.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-[#16A34A]">
                    <x-lucide-shield-check class="h-3.5 w-3.5" />
                    Akun Wali Aktif
                </span>
            </div>
        </div>

        <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-5 text-sm text-[#17365D]">
            <div class="flex items-start gap-3">
                <x-lucide-info class="mt-0.5 h-5 w-5 shrink-0 text-[#2563EB]" />
                <div>
                    <p class="font-semibold">Fondasi Portal Terotentikasi Aktif (Phase 1)</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#64748B]">
                        Autentikasi, proteksi sesi, dan pemisahan hak akses portal orang tua telah aktif. Data anak, daftar tagihan, histori pembayaran, dan cetak kuitansi akan terhubung otomatis setelah modul Data Master, Tagihan, dan Portal Orang Tua (Phase 2–7) diaktifkan.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
