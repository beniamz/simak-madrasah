@php
    $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'portal.dashboard',
            'active' => request()->routeIs('portal.dashboard'),
            'icon' => 'layout-dashboard',
        ],
        [
            'label' => 'Data Anak',
            'route' => 'portal.children.index',
            'active' => request()->routeIs('portal.children.*'),
            'icon' => 'users',
        ],
        [
            'label' => 'Daftar Tagihan',
            'route' => 'portal.invoices.index',
            'active' => request()->routeIs('portal.invoices.*'),
            'icon' => 'file-text',
        ],
        [
            'label' => 'Histori Pembayaran',
            'route' => 'portal.payments.index',
            'active' => request()->routeIs('portal.payments.*'),
            'icon' => 'receipt',
        ],
        [
            'label' => 'Notifikasi',
            'route' => 'portal.notifications.index',
            'active' => request()->routeIs('portal.notifications.*'),
            'icon' => 'bell',
            'badge' => $unreadCount,
        ],
        [
            'label' => 'Profil & Sandi',
            'route' => 'portal.profile.edit',
            'active' => request()->routeIs('portal.profile.*'),
            'icon' => 'user-cog',
        ],
    ];
@endphp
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
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#1E293B] antialiased">
    <div x-data="{ mobileMenuOpen: false }" class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Sidebar --}}
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-[#17365D] text-white lg:flex">
            <div class="border-b border-white/10 px-5 py-5">
                <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-3">
                    @if ($school?->logoUrl())
                        <img src="{{ $school->logoUrl() }}" alt="Logo Madrasah" class="h-10 w-10 rounded-xl bg-white object-contain p-1">
                    @else
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                            <x-lucide-school class="h-5 w-5 text-white" />
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold leading-tight">Portal Orang Tua</p>
                        <p class="truncate text-[11px] text-slate-200">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
                    </div>
                </a>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-[#2563EB] text-white shadow-sm' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}"
                    >
                        <span class="flex items-center gap-3">
                            <x-dynamic-component :component="'lucide-' . $item['icon']" class="h-4 w-4 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if (! empty($item['badge']))
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] font-bold text-[#17365D]">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 p-4">
                <div class="mb-3 rounded-xl bg-white/10 px-3 py-2.5">
                    <p class="truncate text-xs font-semibold text-white">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[11px] text-slate-200">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/20">
                        <x-lucide-log-out class="h-4 w-4" />
                        Keluar Portal
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Shell --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Topbar (Mobile/Tablet & Breadcrumb Header) --}}
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-[#17365D] hover:bg-slate-50 lg:hidden"
                            aria-label="Buka navigasi portal"
                        >
                            <x-lucide-menu class="h-5 w-5" />
                        </button>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-[#17365D] sm:text-base">@yield('page_title', 'Dashboard Portal')</p>
                            <p class="truncate text-xs text-[#64748B]">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <a href="{{ route('portal.notifications.index') }}" class="relative inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-[#1E293B] hover:bg-slate-50" aria-label="Notifikasi">
                            <x-lucide-bell class="h-4 w-4" />
                            @if ($unreadCount > 0)
                                <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#DC2626] px-1 text-[10px] font-bold text-white">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </a>

                        <a href="{{ route('portal.profile.edit') }}" class="hidden items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-[#1E293B] hover:bg-slate-50 sm:inline-flex">
                            <x-lucide-user class="h-3.5 w-3.5 text-[#17365D]" />
                            <span class="max-w-36 truncate">{{ auth()->user()->name }}</span>
                        </a>

                        <form method="POST" action="{{ route('portal.logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#17365D] hover:bg-slate-50">
                                <x-lucide-log-out class="h-3.5 w-3.5" />
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Mobile & Tablet Drawer --}}
                <div x-show="mobileMenuOpen" x-cloak class="border-t border-slate-200 bg-[#17365D] px-4 py-3 text-white lg:hidden">
                    <nav class="space-y-1">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                @click="mobileMenuOpen = false"
                                class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-medium {{ $item['active'] ? 'bg-[#2563EB] text-white' : 'text-slate-200 hover:bg-white/10' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <x-dynamic-component :component="'lucide-' . $item['icon']" class="h-4 w-4 shrink-0" />
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                @if (! empty($item['badge']))
                                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] font-bold text-[#17365D]">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 sm:py-6">
                @if (session('status'))
                    <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-[#16A34A]">
                        <x-lucide-check-circle-2 class="h-4 w-4 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                        <div class="flex items-center gap-2 font-semibold">
                            <x-lucide-alert-circle class="h-4 w-4 shrink-0" />
                            <span>Terdapat kesalahan pada data yang dikirim:</span>
                        </div>
                        <ul class="mt-1.5 list-disc pl-6 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-[#64748B]">
                {{ $school?->school_name ?? 'SIMAK MADRASAH' }} &bull; Portal Resmi Orang Tua/Wali &bull; Pemantauan Administrasi &amp; Keuangan Siswa
            </footer>
        </div>
    </div>
    @livewireScripts
</body>
</html>
