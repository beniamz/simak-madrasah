<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class TabularReportExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  array{
     *     title: string,
     *     columns: array<int, array{key: string, label: string, format?: string}>,
     *     rows: array<int, array<string, mixed>>,
     *     totals?: array<string, mixed>
     * }  $report
     */
    public function __construct(private readonly array $report) {}

    public function title(): string
    {
        return substr(preg_replace('/[^A-Za-z0-9 \-]/', '', $this->report['title']) ?: 'Laporan', 0, 31);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return collect($this->report['columns'])
            ->pluck('label')
            ->all();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $columns = $this->report['columns'];
        $rows = [];

        foreach ($this->report['rows'] as $row) {
            $mapped = [];
            foreach ($columns as $col) {
                $val = $row[$col['key']] ?? '';
                if (($col['format'] ?? 'text') === 'currency' && is_numeric($val)) {
                    $mapped[] = (float) $val;
                } else {
                    $mapped[] = $val;
                }
            }
            $rows[] = $mapped;
        }

        if (! empty($this->report['totals'])) {
            $totalRow = [];
            foreach ($columns as $col) {
                $val = $this->report['totals'][$col['key']] ?? '';
                if (($col['format'] ?? 'text') === 'currency' && is_numeric($val)) {
                    $totalRow[] = (float) $val;
                } else {
                    $totalRow[] = $val;
                }
            }
            $rows[] = $totalRow;
        }

        return $rows;
    }
}
