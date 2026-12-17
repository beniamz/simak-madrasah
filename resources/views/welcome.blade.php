<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $school?->school_name ?? 'SIMAK MADRASAH' }} — Sistem Administrasi & Keuangan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#1E293B] antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#17365D] text-white shadow-sm">
                        <x-lucide-school class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-sm font-bold tracking-tight text-[#17365D]">SIMAK MADRASAH</p>
                        <p class="text-xs text-[#64748B]">{{ $school?->school_name ?? 'Sistem Informasi Manajemen Administrasi & Keuangan' }}</p>
                    </div>
                </div>
                <nav class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('portal.login') }}" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-[#1E293B] transition hover:bg-slate-50">
                        Portal Wali
                    </a>
                    <a href="{{ url('/admin/login') }}" class="rounded-lg bg-[#17365D] px-3.5 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-[#102846]">
                        Panel Admin
                    </a>
                </nav>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-4 py-12 sm:px-6">
            <div class="grid items-center gap-8 lg:grid-cols-2">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#2563EB]">
                        <x-lucide-shield-check class="h-3.5 w-3.5" />
                        Transparan • Akuntabel • Terintegrasi
                    </span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight text-[#17365D] sm:text-4xl">
                        Manajemen Administrasi &amp; Keuangan Madrasah Modern
                    </h1>
                    <p class="mt-4 text-base leading-relaxed text-[#64748B]">
                        {{ $school?->school_name ?? 'Madrasah' }} mengelola tagihan pendidikan, pembayaran SPP &amp; cicilan, buku kas madrasah, laporan keuangan, serta akses pemantauan wali siswa secara terpadu.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('portal.login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#2563EB] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                            <x-lucide-users class="h-4 w-4" />
                            Masuk Portal Orang Tua / Wali
                        </a>
                        <a href="{{ url('/admin/login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-[#17365D] transition hover:bg-slate-50">
                            <x-lucide-lock class="h-4 w-4" />
                            Masuk Panel Staf &amp; Bendahara
                        </a>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-[#2563EB]">
                            <x-lucide-receipt class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Tagihan &amp; Cicilan Terstruktur</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Mendukung tagihan bulanan, rutin, pembayaran bertahap, serta kuitansi resmi.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-[#16A34A]">
                            <x-lucide-wallet class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Buku Kas &amp; Rekening Akurat</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Setiap transaksi terhubung langsung dengan kas tunai maupun rekening bank madrasah.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-[#F59E0B]">
                            <x-lucide-bar-chart-3 class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Laporan PDF &amp; Excel</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Rekap pembayaran, tunggakan, pemasukan, dan pengeluaran siap cetak kapan saja.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-[#17365D]">
                            <x-lucide-smartphone class="h-5 w-5" />
                        </div>
                        <h2 class="mt-4 text-sm font-semibold text-[#1E293B]">Portal Wali Responsif</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[#64748B]">Pantau tagihan dan unduh bukti pembayaran anak langsung dari ponsel.</p>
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
