<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak {{ $report['title'] }} — {{ $school?->school_name ?? 'SIMAK MADRASAH' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/filament/filament/inter/index.css') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .report-sheet { border: none !important; box-shadow: none !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8FAFC] p-4 text-[#1E293B] sm:p-8">
    <div class="no-print mx-auto mb-4 flex max-w-6xl flex-wrap items-center justify-between gap-2">
        <a href="{{ url('/admin') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#1E293B] hover:bg-slate-50">
            &larr; Kembali ke Admin
        </a>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="rounded-lg bg-[#17365D] px-4 py-2 text-xs font-semibold text-white hover:bg-[#102846]">
                Cetak Sekarang
            </button>
            <a href="{{ route('admin.reports.pdf', array_merge(['type' => $report['type']], $queryParams)) }}" class="rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                Unduh PDF
            </a>
            <a href="{{ route('admin.reports.excel', array_merge(['type' => $report['type']], $queryParams)) }}" class="rounded-lg bg-[#16A34A] px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                Unduh Excel
            </a>
        </div>
    </div>

    <div class="report-sheet mx-auto max-w-6xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#17365D] pb-4">
            <div class="flex items-center gap-3">
                @if ($school?->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="Logo" class="h-14 w-14 rounded-lg border border-slate-200 object-contain p-1">
                @endif
                <div>
                    <h1 class="text-lg font-bold text-[#17365D]">{{ $school?->school_name ?? 'SIMAK MADRASAH' }}</h1>
                    @if ($school?->foundation_name)
                        <p class="text-xs font-medium text-[#64748B]">{{ $school->foundation_name }}</p>
                    @endif
                    <p class="text-xs text-[#64748B]">{{ $school?->address ?? '-' }}</p>
                    <p class="text-[11px] text-[#64748B]">Telp: {{ $school?->phone ?? '-' }} &bull; Email: {{ $school?->email ?? '-' }}</p>
                </div>
            </div>
            <div class="text-right text-xs text-[#64748B]">
                <p class="font-semibold text-[#1E293B]">Tanggal Cetak</p>
                <p>{{ now()->format('d-m-Y H:i') }} WIB</p>
            </div>
        </div>

        <div class="my-5 text-center">
            <h2 class="text-base font-bold uppercase tracking-wide text-[#17365D]">{{ $report['title'] }}</h2>
            <p class="text-xs text-[#64748B]">{{ $report['period_label'] }}</p>
        </div>

        @if (! empty($report['summary']))
            <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($report['summary'] as $stat)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-semibold uppercase text-[#64748B]">{{ $stat['label'] }}</p>
                        <p class="mt-1 text-sm font-bold text-[#17365D]">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full border-collapse text-xs">
                <thead>
                    <tr class="bg-[#17365D] text-white">
                        @foreach ($report['columns'] as $col)
                            <th class="border border-[#17365D] px-3 py-2 {{ $col['align'] === 'right' ? 'text-right' : 'text-left' }}">
                                {{ $col['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr class="even:bg-slate-50">
                            @foreach ($report['columns'] as $col)
                                @php($val = $row[$col['key']] ?? '-')
                                <td class="border border-slate-200 px-3 py-2 {{ $col['align'] === 'right' ? 'text-right tabular-nums' : 'text-left' }} {{ ($col['format'] ?? '') === 'mono' ? 'font-mono' : '' }}">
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
                            <td colspan="{{ count($report['columns']) }}" class="border border-slate-200 px-4 py-6 text-center text-[#64748B]">
                                Tidak ada data pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (! empty($report['totals']))
                    <tfoot>
                        <tr class="bg-blue-50 font-bold text-[#17365D]">
                            @foreach ($report['columns'] as $col)
                                @php($val = $report['totals'][$col['key']] ?? '')
                                <td class="border-t-2 border-[#17365D] border-x border-b border-slate-200 px-3 py-2 {{ $col['align'] === 'right' ? 'text-right tabular-nums' : 'text-left' }}">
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
        </div>

        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
            <div>
                <p class="text-[#64748B]">Mengetahui,</p>
                <p class="font-bold text-[#1E293B]">Kepala Madrasah</p>
                <div class="h-16"></div>
                <p class="font-semibold underline">{{ $school?->principal_name ?: '________________________' }}</p>
            </div>
            <div>
                <p class="text-[#64748B]">{{ now()->format('d-m-Y') }}</p>
                <p class="font-bold text-[#1E293B]">Bendahara Madrasah</p>
                <div class="h-16"></div>
                <p class="font-semibold underline">{{ $school?->treasurer_name ?: '________________________' }}</p>
            </div>
        </div>
    </div>
</body>
</html>
