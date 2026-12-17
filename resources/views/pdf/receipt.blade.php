<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $payment->transaction_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; margin: 16px; }
        .header { border-bottom: 2px solid #17365D; padding-bottom: 10px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .school-name { font-size: 15px; font-weight: bold; color: #17365D; margin: 0; }
        .muted { color: #64748B; font-size: 10px; margin: 2px 0; }
        .badge { background: #17365D; color: #ffffff; padding: 4px 8px; font-size: 10px; font-weight: bold; display: inline-block; }
        .meta-box { background: #F8FAFC; border: 1px solid #E2E8F0; padding: 10px; margin-bottom: 12px; }
        .meta-table { width: 100%; border-collapse: collapse; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items-table th { background: #F1F5F9; color: #17365D; text-align: left; padding: 6px 8px; border-bottom: 1px solid #CBD5E1; }
        .items-table th.right, .right { text-align: right !important; }
        .items-table td { padding: 6px 8px; border-bottom: 1px solid #E2E8F0; }
        .total-row td { border-top: 2px solid #17365D; font-weight: bold; color: #17365D; background: #F8FAFC; }
        .void-banner { background: #FEF2F2; border: 1px solid #DC2626; color: #DC2626; padding: 6px; text-align: center; font-weight: bold; margin-bottom: 10px; }
        .footer-table { width: 100%; margin-top: 24px; border-collapse: collapse; page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 68%; vertical-align: top;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            @if (! empty($logoBase64))
                                <td style="width: 54px; vertical-align: top; padding-right: 10px;">
                                    <img src="{{ $logoBase64 }}" alt="Logo" style="height: 46px; width: 46px;">
                                </td>
                            @endif
                            <td style="vertical-align: top;">
                                <p class="school-name">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
                                @if ($school?->foundation_name)
                                    <p class="muted">{{ $school->foundation_name }}</p>
                                @endif
                                <p class="muted">{{ $school?->address ?? '-' }}</p>
                                <p class="muted">Telp: {{ $school?->phone ?? '-' }} | Email: {{ $school?->email ?? '-' }}</p>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width: 32%; text-align: right; vertical-align: top;">
                    <span class="badge">KUITANSI PEMBAYARAN</span>
                    <p style="font-weight: bold; margin: 6px 0 2px 0;">{{ $payment->transaction_number }}</p>
                    <p class="muted">Tanggal: {{ \App\Support\Formatters::date($payment->payment_date) }}</p>
                </td>
            </tr>
        </table>
    </div>

    @if ($payment->status === \App\Enums\PaymentStatus::Voided)
        <div class="void-banner">TRANSAKSI DIBATALKAN (VOID) — {{ $payment->void_reason }}</div>
    @endif

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td style="width: 50%;">
                    <div><span class="muted">Nama Siswa:</span> <strong>{{ $payment->student->full_name }}</strong></div>
                    <div><span class="muted">NIS:</span> <strong>{{ $payment->student->nis }}</strong></div>
                    <div><span class="muted">Kelas:</span> <strong>{{ $payment->student->activeEnrollment?->schoolClass?->name ?? '-' }}</strong></div>
                </td>
                <td style="width: 50%;">
                    <div><span class="muted">Metode Bayar:</span> <strong>{{ $payment->paymentMethod->name }}</strong></div>
                    <div><span class="muted">Akun Kas:</span> <strong>{{ $payment->cashAccount->name }}</strong></div>
                    <div><span class="muted">Referensi:</span> <strong>{{ $payment->reference_number ?: '-' }}</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>No. Tagihan</th>
                <th>Rincian Pembayaran</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payment->allocations->groupBy('invoice_id') as $group)
                @php
                    $invoice = $group->first()->invoice;
                    $amount = $group->sum('allocated_amount');
                @endphp
                <tr>
                    <td>{{ $invoice?->invoice_number ?? '-' }}</td>
                    <td>{{ $invoice?->title ?? 'Pembayaran' }}</td>
                    <td class="right">{{ \App\Support\Formatters::rupiah($amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="2" class="right">TOTAL PEMBAYARAN</td>
                <td class="right">{{ \App\Support\Formatters::rupiah($payment->total_amount) }}</td>
            </tr>
        </tfoot>
    </table>

    @if ($payment->notes)
        <p class="muted" style="margin-top: 8px;"><strong>Catatan:</strong> {{ $payment->notes }}</p>
    @endif

    <table class="footer-table">
        <tr>
            <td style="width: 60%; vertical-align: bottom;">
                <p class="muted">{{ $school?->receipt_footer_note ?? 'Simpan kuitansi ini sebagai bukti pembayaran yang sah.' }}</p>
            </td>
            <td style="width: 40%; text-align: center;">
                <p class="muted">Petugas Penerima / Bendahara,</p>
                <br><br><br>
                <p style="font-weight: bold; text-decoration: underline;">{{ $payment->receiver?->name ?? ($school?->treasurer_name ?? 'Bendahara Madrasah') }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
