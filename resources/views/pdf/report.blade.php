<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }} — {{ $school?->school_name ?? 'SIMAK MADRASAH' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1E293B; margin: 14px; }
        .kop { border-bottom: 2px solid #17365D; padding-bottom: 8px; margin-bottom: 12px; }
        .kop-table { width: 100%; border-collapse: collapse; }
        .school-name { font-size: 14px; font-weight: bold; color: #17365D; margin: 0; }
        .muted { color: #64748B; font-size: 8.5px; margin: 2px 0; }
        .doc-title { text-align: center; margin-bottom: 10px; }
        .doc-title h1 { font-size: 12.5px; font-weight: bold; color: #17365D; margin: 0 0 2px 0; text-transform: uppercase; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary-table td { border: 1px solid #CBD5E1; background: #F8FAFC; padding: 6px 8px; width: 25%; }
        .summary-label { font-size: 8px; color: #64748B; text-transform: uppercase; }
        .summary-val { font-size: 10.5px; font-weight: bold; color: #17365D; margin-top: 2px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .data-table th { background: #17365D; color: #FFFFFF; padding: 5px 6px; text-align: left; font-size: 8.5px; border: 1px solid #17365D; }
        .data-table td { padding: 5px 6px; border: 1px solid #E2E8F0; vertical-align: top; }
        .data-table tbody tr:nth-child(even) { background: #F8FAFC; }
        .data-table tfoot td { background: #EFF6FF; font-weight: bold; color: #17365D; border-top: 2px solid #17365D; }
        .right { text-align: right !important; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 8.5px; }
        .sign-table { width: 100%; margin-top: 24px; border-collapse: collapse; page-break-inside: avoid; }
        .sign-table td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    <div class="kop">
        <table class="kop-table">
            <tr>
                <td style="width: 72%; vertical-align: top;">
                    @if (! empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="Logo" style="height: 44px; float: left; margin-right: 10px;">
                    @endif
                    <p class="school-name">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</p>
                    @if ($school?->foundation_name)
                        <p class="muted">{{ $school->foundation_name }}</p>
                    @endif
                    <p class="muted">{{ $school?->address ?? '-' }}</p>
                    <p class="muted">Telp: {{ $school?->phone ?? '-' }} | Email: {{ $school?->email ?? '-' }}</p>
                </td>
                <td style="width: 28%; text-align: right; vertical-align: top;">
                    <p class="muted"><strong>Tanggal Cetak:</strong></p>
                    <p class="muted">{{ now()->format('d-m-Y H:i') }} WIB</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="doc-title">
        <h1>{{ $report['title'] }}</h1>
        <p class="muted">{{ $report['period_label'] }}</p>
    </div>

    @if (! empty($report['summary']))
        <table class="summary-table">
            <tr>
                @foreach ($report['summary'] as $stat)
                    <td>
                        <div class="summary-label">{{ $stat['label'] }}</div>
                        <div class="summary-val">{{ $stat['value'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                @foreach ($report['columns'] as $col)
                    <th class="{{ $col['align'] === 'right' ? 'right' : '' }}">{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($report['columns'] as $col)
                        @php($val = $row[$col['key']] ?? '-')
                        <td class="{{ $col['align'] === 'right' ? 'right' : '' }} {{ ($col['format'] ?? '') === 'mono' ? 'mono' : '' }}">
                            @if (($col['format'] ?? 'text') === 'currency' && is_numeric($val))
                                {{ \App\Support\Formatters::rupiah($val) }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['columns']) }}" style="text-align: center; padding: 14px; color: #64748B;">
                        Tidak ada data pada filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if (! empty($report['totals']))
            <tfoot>
                <tr>
                    @foreach ($report['columns'] as $col)
                        @php($val = $report['totals'][$col['key']] ?? '')
                        <td class="{{ $col['align'] === 'right' ? 'right' : '' }}">
                            @if (($col['format'] ?? 'text') === 'currency' && is_numeric($val))
                                {{ \App\Support\Formatters::rupiah($val) }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <p class="muted">Mengetahui,</p>
                <p><strong>Kepala Madrasah</strong></p>
                <br><br><br>
                <p><u>{{ $school?->principal_name ?: '________________________' }}</u></p>
            </td>
            <td>
                <p class="muted">{{ now()->format('d-m-Y') }}</p>
                <p><strong>Bendahara Madrasah</strong></p>
                <br><br><br>
                <p><u>{{ $school?->treasurer_name ?: '________________________' }}</u></p>
            </td>
        </tr>
    </table>
</body>
</html>
