<x-filament-panels::page>
    {{ $this->content }}

    @php($report = $this->report)

    <x-filament::section
        :heading="$report['title']"
        :description="$report['subtitle'] ?? null"
    >
        <div class="simak-report-wrap">
            <table class="simak-report-table">
                <thead>
                    <tr>
                        @foreach ($report['columns'] as $col)
                            <th class="{{ $col['align'] === 'right' ? 'text-right' : '' }}">
                                {{ $col['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($report['columns'] as $col)
                                @php($val = $row[$col['key']] ?? '-')
                                <td class="{{ $col['align'] === 'right' ? 'text-right tabular-nums' : '' }} {{ ($col['format'] ?? '') === 'mono' ? 'font-mono' : '' }}">
                                    {{ $this->formatCell($val, $col['format'] ?? 'text') }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['columns']) }}" class="simak-report-empty">
                                Tidak ada data laporan yang sesuai dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (! empty($report['totals']))
                    <tfoot>
                        <tr class="simak-report-total">
                            @foreach ($report['columns'] as $col)
                                @php($val = $report['totals'][$col['key']] ?? '')
                                <td class="{{ $col['align'] === 'right' ? 'text-right tabular-nums' : '' }}">
                                    {{ $val === '' ? '' : $this->formatCell($val, $col['format'] ?? 'text') }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-filament::section>

    <style>
        .simak-report-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
        }
        .dark .simak-report-wrap {
            border-color: rgba(255, 255, 255, 0.12);
        }
        .simak-report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            text-align: left;
        }
        .simak-report-table thead th {
            background-color: #f8fafc;
            color: #17365d;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .dark .simak-report-table thead th {
            background-color: rgba(255, 255, 255, 0.04);
            color: #e2e8f0;
            border-bottom-color: rgba(255, 255, 255, 0.12);
        }
        .simak-report-table td {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            vertical-align: top;
        }
        .dark .simak-report-table td {
            border-bottom-color: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
        }
        .simak-report-table tbody tr:hover {
            background-color: #f8fafc;
        }
        .dark .simak-report-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03);
        }
        .simak-report-total td {
            background-color: #eff6ff;
            border-top: 2px solid #cbd5e1;
            border-bottom: none;
            font-weight: 700;
            color: #17365d;
            padding: 0.85rem 1rem;
        }
        .dark .simak-report-total td {
            background-color: rgba(37, 99, 235, 0.12);
            border-top-color: rgba(255, 255, 255, 0.18);
            color: #93c5fd;
        }
        .simak-report-empty {
            text-align: center;
            color: #64748b;
            padding: 2rem 1rem !important;
        }
        .simak-report-table .text-right {
            text-align: right;
        }
        .simak-report-table .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        .simak-report-table .font-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.8rem;
        }
    </style>
</x-filament-panels::page>
