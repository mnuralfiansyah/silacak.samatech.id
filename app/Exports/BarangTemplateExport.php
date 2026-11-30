<?php

namespace App\Exports;

use App\Support\BarangColumns;
use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class BarangTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, Responsable
{
    use Exportable;

    public string $fileName = 'template_barang.xlsx';

    public function __construct($user = null)
    {
    }

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return BarangColumns::importHeadings();
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
