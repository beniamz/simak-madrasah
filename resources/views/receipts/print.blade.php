<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi {{ $payment->transaction_number }} — {{ $school?->school_name ?? 'SIMAK MADRASAH' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .receipt-sheet { box-shadow: none !important; border: 1px solid #cbd5e1 !important; margin: 0 !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8FAFC] p-4 text-[#1E293B] sm:p-8">
    <div class="no-print mx-auto mb-4 flex max-w-3xl flex-wrap items-center justify-between gap-2">
        @if (! empty($isPortalView))
            <a href="{{ route('portal.payments.show', $payment) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                &larr; Kembali ke Portal Orang Tua
            </a>
        @else
            <a href="{{ url('/admin/payments/'.$payment->id) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                &larr; Kembali ke Detail Transaksi
            </a>
        @endif
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-lg bg-[#17365D] px-4 py-2 text-xs font-semibold text-white hover:bg-[#102846]">
                Cetak Kuitansi
            </button>
            @if (empty($isPortalView))
                <a href="{{ route('payments.receipt.show', ['payment' => $payment, 'reprint' => 1]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
                    Cetak Ulang (Tercatat)
                </a>
            @endif
            <a href="{{ ! empty($isPortalView) ? route('portal.payments.receipt.pdf', $payment) : route('payments.receipt.pdf', $payment) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                Unduh PDF
            </a>
        </div>
    </div>

    <div class="receipt-sheet mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex items-start justify-between gap-4 border-b-2 border-[#17365D] pb-4">
            <div class="flex items-center gap-3">
                @if ($school?->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="Logo" class="h-14 w-14 rounded-lg border border-slate-200 object-contain p-1">
                @endif
                <div>
                    <h1 class="text-lg font-bold text-[#17365D]">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</h1>
                    @if ($school?->foundation_name)
                        <p class="text-xs font-medium text-[#64748B]">{{ $school->foundation_name }}</p>
                    @endif
                    <p class="mt-0.5 text-xs text-[#64748B]">{{ $school?->address ?? '-' }}</p>
                    @if ($school?->phone || $school?->email)
                        <p class="text-[11px] text-[#64748B]">Telp: {{ $school?->phone ?? '-' }} &bull; Email: {{ $school?->email ?? '-' }}</p>
                    @endif
                </div>
            </div>
            <div class="text-right">
                <span class="inline-block rounded-md bg-[#17365D] px-3 py-1 text-xs font-bold tracking-wider text-white">KUITANSI PEMBAYARAN</span>
                <p class="mt-2 font-mono text-sm font-bold text-[#1E293B]">{{ $payment->transaction_number }}</p>
                <p class="text-xs text-[#64748B]">Tanggal: {{ \App\Support\Formatters::date($payment->payment_date) }}</p>
                @if ($payment->receipt_printed_count > 1)
                    <p class="mt-1 text-[10px] font-semibold text-[#F59E0B]">CETAK ULANG (#{{ $payment->receipt_printed_count }})</p>
                @endif
            </div>
        </div>

        @if ($payment->status === \App\Enums\PaymentStatus::Voided)
            <div class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-2 text-center text-xs font-bold text-[#DC2626]">
                TRANSAKSI DIBATALKAN (VOID) — Alasan: {{ $payment->void_reason }}
            </div>
        @endif

        <div class="mt-5 grid gap-3 rounded-xl bg-slate-50 p-4 text-xs sm:grid-cols-2">
            <div class="space-y-1">
                <p><span class="text-[#64748B]">Nama Siswa:</span> <strong class="text-[#1E293B]">{{ $payment->student->full_name }}</strong></p>
                <p><span class="text-[#64748B]">NIS:</span> <strong class="text-[#1E293B]">{{ $payment->student->nis }}</strong></p>
                <p><span class="text-[#64748B]">Kelas:</span> <strong class="text-[#1E293B]">{{ $payment->student->activeEnrollment?->schoolClass?->name ?? '-' }}</strong></p>
            </div>
            <div class="space-y-1">
                <p><span class="text-[#64748B]">Metode Bayar:</span> <strong class="text-[#1E293B]">{{ $payment->paymentMethod->name }}</strong></p>
                <p><span class="text-[#64748B]">Akun Kas:</span> <strong class="text-[#1E293B]">{{ $payment->cashAccount->name }}</strong></p>
                <p><span class="text-[#64748B]">No. Referensi:</span> <strong class="text-[#1E293B]">{{ $payment->reference_number ?: '-' }}</strong></p>
            </div>
        </div>

        <table class="mt-5 w-full border-collapse text-xs">
            <thead>
                <tr class="border-b border-slate-300 bg-slate-100 text-left text-[#17365D]">
                    <th class="px-3 py-2">No. Tagihan</th>
                    <th class="px-3 py-2">Rincian Pembayaran</th>
                    <th class="px-3 py-2 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($payment->allocations->groupBy('invoice_id') as $invoiceId => $group)
                    @php
                        $invoice = $group->first()->invoice;
                        $amount = $group->sum('allocated_amount');
                    @endphp
                    <tr>
                        <td class="px-3 py-2 font-mono">{{ $invoice?->invoice_number ?? '-' }}</td>
                        <td class="px-3 py-2">{{ $invoice?->title ?? 'Pembayaran' }}</td>
                        <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ \App\Support\Formatters::rupiah($amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-[#17365D] bg-slate-50 font-bold text-[#17365D]">
                    <td colspan="2" class="px-3 py-2.5 text-right">TOTAL PEMBAYARAN</td>
                    <td class="px-3 py-2.5 text-right text-sm tabular-nums">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</td>
                </tr>
            </tfoot>
        </table>

        @if ($payment->notes)
            <p class="mt-4 text-xs text-[#64748B]"><strong>Catatan:</strong> {{ $payment->notes }}</p>
        @endif

        <div class="mt-8 grid grid-cols-2 items-end gap-6 text-xs">
            <div class="text-[#64748B]">
                <p>{{ $school?->receipt_footer_note ?? 'Simpan kuitansi ini sebagai bukti pembayaran yang sah.' }}</p>
            </div>
            <div class="text-center">
                <p class="text-[#64748B]">Petugas Penerima / Bendahara,</p>
                <div class="h-14"></div>
                <p class="font-bold text-[#1E293B] underline">{{ $payment->receiver?->name ?? ($school?->treasurer_name ?? 'Bendahara Madrasah') }}</p>
            </div>
        </div>
    </div>
</body>
</html>
