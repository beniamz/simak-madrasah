<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'nis',
            'nisn',
            'nama_lengkap',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'alamat',
            'telepon',
            'tanggal_masuk',
            'kode_kelas',
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            [
                '20260001',
                '0091234567',
                'Ahmad Fauzi',
                'L',
                'Jakarta',
                '15-05-2012',
                'Jl. Madrasah No. 10',
                '081234567890',
                '15-07-2026',
                'VII-A',
            ],
        ];
    }
}
