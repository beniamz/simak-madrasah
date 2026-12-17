<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Orang Tua') — {{ $school?->school_name ?? 'SIMAK MADRASAH' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#1E293B] antialiased">
    <div x-data="{ mobileMenuOpen: false }" class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-[#17365D] text-white shadow-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" class="rounded-lg p-1.5 text-slate-200 hover:bg-white/10 lg:hidden" aria-label="Buka menu">
                        <x-lucide-menu class="h-5 w-5" />
                    </button>
                    <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/15">
                            <x-lucide-school class="h-5 w-5 text-white" />
                        </div>
                        <div>
                            <p class="text-sm font-bold leading-tight">Portal Orang Tua/Wali</p>
                            <p class="text-[11px] text-slate-200">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
                        </div>
                    </a>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden text-xs text-slate-200 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('portal.logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-white/20">
                            <x-lucide-log-out class="h-3.5 w-3.5" />
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            <div x-show="mobileMenuOpen" x-cloak class="border-t border-white/10 bg-[#122b4a] px-4 py-3 lg:hidden">
                <nav class="space-y-1">
                    <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-sm font-medium text-white">
                        <x-lucide-layout-dashboard class="h-4 w-4" />
                        Beranda Portal
                    </a>
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6">
            @if (session('status'))
                <div class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#16A34A]">
                    <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-[#64748B]">
            {{ $school?->school_name ?? 'SIMAK MADRASAH' }} &bull; Portal Pemantauan Administrasi &amp; Keuangan Siswa
        </footer>
    </div>
    @livewireScripts
</body>
</html>
