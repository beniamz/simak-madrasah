<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school?->school_name ?? 'SIMAK MADRASAH' }} — Sistem Administrasi & Keuangan</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#1E293B] antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-3.5 sm:gap-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                    @if ($school?->logoUrl())
                        <img src="{{ $school->logoUrl() }}" alt="Logo {{ $school->school_name }}" class="h-9 w-9 shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1 sm:h-10 sm:w-10">
                    @else
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#17365D] text-white shadow-sm sm:h-10 sm:w-10">
                            <x-lucide-school class="h-5 w-5" />
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold tracking-tight text-[#17365D] sm:text-sm">SIMAK MADRASAH</p>
                        <p class="truncate text-[11px] text-[#64748B] sm:text-xs">{{ $school?->school_name ?? 'Sistem Administrasi & Keuangan' }}</p>
                    </div>
                </a>

                <nav class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    <a href="{{ route('portal.login') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1E293B] transition hover:bg-slate-50 sm:gap-1.5 sm:px-3.5 sm:py-2 sm:text-sm">
                        <x-lucide-users class="h-3.5 w-3.5 text-[#2563EB] sm:h-4 sm:w-4" />
                        <span>Portal</span>
                        <span class="hidden sm:inline">Wali</span>
                    </a>
                    <a href="{{ url('/admin/login') }}" class="inline-flex items-center gap-1 rounded-lg bg-[#17365D] px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#102846] sm:gap-1.5 sm:px-3.5 sm:py-2 sm:text-sm">
                        <x-lucide-lock class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
                        <span>Admin</span>
                    </a>
                </nav>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-4 py-10 sm:px-6 lg:py-16">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-6">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-[#2563EB]">
                        <x-lucide-shield-check class="h-3.5 w-3.5" />
                        Transparan &bull; Akuntabel &bull; Terintegrasi
                    </span>

                    <h1 class="mt-4 text-3xl font-bold leading-tight tracking-tight text-[#17365D] sm:text-4xl">
                        Sistem Informasi Manajemen Administrasi &amp; Keuangan Madrasah
                    </h1>

                    <p class="mt-4 text-sm leading-relaxed text-[#64748B] sm:text-base">
                        {{ $school?->school_name ?? 'Madrasah' }} mengelola tagihan pendidikan berbasis invoice, pembayaran SPP &amp; cicilan, buku kas madrasah, laporan keuangan resmi, serta pemantauan wali siswa secara terpadu.
                    </p>

                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('portal.login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                            <x-lucide-users class="h-4 w-4" />
                            <span>Masuk Portal Orang Tua / Wali</span>
                        </a>
                        <a href="{{ url('/admin/login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-[#17365D] shadow-xs transition hover:bg-slate-50">
                            <x-lucide-lock class="h-4 w-4" />
                            <span>Masuk Panel Staf &amp; Bendahara</span>
                        </a>
                    </div>

                    @if ($school?->address || $school?->phone)
                        <div class="mt-7 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-slate-200 pt-5 text-xs text-[#64748B]">
                            @if ($school?->address)
                                <span class="inline-flex items-center gap-1.5">
                                    <x-lucide-map-pin class="h-3.5 w-3.5 text-[#17365D]" />
                                    <span>{{ $school->address }}</span>
                                </span>
                            @endif
                            @if ($school?->phone)
                                <span class="inline-flex items-center gap-1.5">
                                    <x-lucide-phone class="h-3.5 w-3.5 text-[#17365D]" />
                                    <span>{{ $school->phone }}</span>
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-6">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-blue-200 hover:shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-[#2563EB]">
                            <x-lucide-receipt class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Tagihan &amp; Cicilan Terstruktur</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#64748B]">Mendukung tagihan bulanan, tahunan, pembayaran bertahap, serta kuitansi resmi.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-emerald-200 hover:shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-[#16A34A]">
                            <x-lucide-wallet class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Buku Kas &amp; Rekening Akurat</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#64748B]">Setiap pembayaran terhubung langsung dengan kas tunai maupun rekening bank madrasah.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-amber-200 hover:shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-[#F59E0B]">
                            <x-lucide-bar-chart-3 class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Laporan PDF &amp; Excel</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#64748B]">Rekap pembayaran, tunggakan, pemasukan, dan pengeluaran siap cetak kapan saja.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 hover:shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-[#17365D]">
                            <x-lucide-smartphone class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Portal Wali Responsif</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-[#64748B]">Pantau tagihan dan unduh bukti pembayaran anak langsung dari ponsel atau desktop.</p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-[#64748B]">
            &copy; {{ date('Y') }} {{ $school?->school_name ?? 'SIMAK MADRASAH' }}. Seluruh hak cipta dilindungi.
        </footer>
    </div>
</body>
</html>
