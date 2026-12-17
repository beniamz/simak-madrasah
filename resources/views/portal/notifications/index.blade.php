@extends('layouts.portal')

@section('title', 'Notifikasi')
@section('page_title', 'Notifikasi Administrasi & Pembayaran')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div>
            <h1 class="text-base font-bold text-[#17365D]">Pusat Notifikasi</h1>
            <p class="text-xs text-[#64748B]">Pemberitahuan penerbitan tagihan baru dan konfirmasi transaksi pembayaran siswa.</p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('portal.notifications.read-all') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#17365D] px-4 py-2 text-xs font-semibold text-white hover:bg-[#102846]">
                    <x-lucide-check-check class="h-4 w-4" />
                    Tandai Semua Dibaca ({{ $unreadCount }})
                </button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <x-lucide-bell-off class="mx-auto h-10 w-10 text-slate-400" />
            <h2 class="mt-3 text-base font-bold text-[#1E293B]">Belum Ada Notifikasi</h2>
            <p class="mt-1 text-sm text-[#64748B]">Pemberitahuan terbaru terkait tagihan atau pembayaran akan muncul di sini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notification)
                @php
                    $isUnread = $notification->read_at === null;
                    $data = $notification->data ?? [];
                    $isPayment = ($data['category'] ?? '') === 'payment_recorded';
                @endphp
                <div class="rounded-2xl border p-4 shadow-sm transition sm:p-5 {{ $isUnread ? 'border-blue-300 bg-blue-50/50' : 'border-slate-200 bg-white' }}">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 rounded-xl p-2 {{ $isPayment ? 'bg-emerald-100 text-[#16A34A]' : 'bg-blue-100 text-[#2563EB]' }}">
                                <x-dynamic-component :component="$isPayment ? 'lucide-check-circle-2' : 'lucide-file-text'" class="h-4 w-4" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-[#1E293B]">{{ $data['title'] ?? 'Pemberitahuan' }}</p>
                                    @if ($isUnread)
                                        <span class="rounded-full bg-[#2563EB] px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-[#64748B]">{{ $data['message'] ?? '-' }}</p>
                                <p class="mt-1.5 text-[11px] text-slate-400">{{ $notification->created_at?->format('d-m-Y H:i') }} WIB</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('portal.notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="rounded-xl {{ $isUnread ? 'bg-[#17365D] text-white hover:bg-[#102846]' : 'border border-slate-300 bg-white text-[#1E293B] hover:bg-slate-50' }} px-3.5 py-2 text-xs font-semibold">
                                    {{ ! empty($data['url']) ? 'Buka Rincian' : 'Tandai Dibaca' }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
