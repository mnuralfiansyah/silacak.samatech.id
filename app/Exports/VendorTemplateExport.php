<?php

namespace App\Exports;

use App\Support\VendorColumns;
use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class VendorTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'template_vendor.xlsx';

    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return VendorColumns::importHeadings();
    }
}

