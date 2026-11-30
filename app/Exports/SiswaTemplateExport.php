<?php

namespace App\Exports;

use App\Support\SiswaColumns;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SiswaTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'template_siswa.xlsx';

    public function array(): array
    {
        // Optional: provide a sample row (empty here)
        return [];
    }

    public function headings(): array
    {
        return SiswaColumns::headings();
    }
}

