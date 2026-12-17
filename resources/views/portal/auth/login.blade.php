<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Portal Orang Tua — {{ $school?->school_name ?? 'SIMAK MADRASAH' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-8 text-[#1E293B] antialiased">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#17365D] text-white shadow-sm">
                <x-lucide-school class="h-6 w-6" />
            </div>
            <h1 class="mt-4 text-xl font-bold text-[#17365D]">Portal Orang Tua / Wali</h1>
            <p class="mt-1 text-sm text-[#64748B]">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @if (session('status'))
                <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-[#2563EB]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#DC2626]">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-[#1E293B]">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="wali@contoh.id"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#1E293B] shadow-sm focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#1E293B]">Kata Sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-[#1E293B] shadow-sm focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                    >
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-[#64748B]">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#17365D] px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#102846]">
                    <x-lucide-log-in class="h-4 w-4" />
                    Masuk ke Portal
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-[#64748B]">
            <a href="{{ route('home') }}" class="font-medium text-[#2563EB] hover:underline">&larr; Kembali ke Beranda</a>
        </p>
    </div>
</body>
</html>
