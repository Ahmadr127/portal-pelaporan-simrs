<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ComplaintReportExport implements FromArray, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['No', 'Waktu', 'Unit', 'Kategori', 'Keluhan', 'Jumlah Keluhan', 'Pelapor', 'Lampiran'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF0F766E']],
                'alignment' => ['vertical' => 'center'],
            ],
            'A2:H'.$sheet->getHighestRow() => [
                'alignment' => ['vertical' => 'top', 'wrapText' => true],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 18,
            'C' => 24,
            'D' => 28,
            'E' => 60,
            'F' => 10,
            'G' => 22,
            'H' => 10,
        ];
    }

    public function title(): string
    {
        return 'Laporan Keluhan';
    }
}
