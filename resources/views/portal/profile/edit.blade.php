@extends('layouts.portal')

@section('title', 'Profil & Kata Sandi')
@section('page_title', 'Profil Pengguna & Keamanan Akun')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    {{-- Form Profil --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="border-b border-slate-100 pb-4">
            <h1 class="text-base font-bold text-[#17365D]">Informasi Profil Akun</h1>
            <p class="mt-0.5 text-xs text-[#64748B]">Perbarui nama, nomor HP, alamat, atau pekerjaan Anda.</p>
        </div>

        <form method="POST" action="{{ route('portal.profile.update') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="mb-1 block text-xs font-semibold text-[#64748B]">Email Akun</label>
                <input type="text" value="{{ $user->email }}" disabled class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-sm text-[#64748B]">
                <p class="mt-1 text-[11px] text-[#64748B]">Hubungi admin madrasah apabila perlu mengganti alamat email login.</p>
            </div>

            <div>
                <label for="name" class="mb-1 block text-xs font-semibold text-[#1E293B]">Nama Lengkap</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $parentProfile?->name ?? $user->name) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <div>
                <label for="phone" class="mb-1 block text-xs font-semibold text-[#1E293B]">Nomor HP / WhatsApp</label>
                <input
                    id="phone"
                    type="text"
                    name="phone"
                    value="{{ old('phone', $parentProfile?->phone ?? $user->phone) }}"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <div>
                <label for="occupation" class="mb-1 block text-xs font-semibold text-[#1E293B]">Pekerjaan</label>
                <input
                    id="occupation"
                    type="text"
                    name="occupation"
                    value="{{ old('occupation', $parentProfile?->occupation) }}"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <div>
                <label for="address" class="mb-1 block text-xs font-semibold text-[#1E293B]">Alamat Lengkap</label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >{{ old('address', $parentProfile?->address) }}</textarea>
            </div>

            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#17365D] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#102846]">
                <x-lucide-save class="h-4 w-4" />
                Simpan Perubahan Profil
            </button>
        </form>
    </section>

    {{-- Form Ubah Password --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-[#17365D]">Ubah Kata Sandi</h2>
            <p class="mt-0.5 text-xs text-[#64748B]">Gunakan kata sandi yang kuat minimal 8 karakter untuk menjaga keamanan data anak.</p>
        </div>

        <form method="POST" action="{{ route('portal.profile.password') }}" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1 block text-xs font-semibold text-[#1E293B]">Kata Sandi Saat Ini</label>
                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="mb-1 block text-xs font-semibold text-[#1E293B]">Kata Sandi Baru</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-[#1E293B]">Konfirmasi Kata Sandi Baru</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#1E293B] focus:border-[#2563EB] focus:outline-none"
                >
            </div>

            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#2563EB] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                <x-lucide-key-round class="h-4 w-4" />
                Perbarui Kata Sandi
            </button>
        </form>
    </section>
</div>
@endsection
