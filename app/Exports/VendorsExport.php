<?php

namespace App\Exports;

use App\Models\Vendor;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class VendorsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'vendors.xlsx';

    protected ?string $search;
    protected string $sortBy;
    protected string $sortOrder;

    public function __construct(Request $request)
    {
        $this->search = $request->get('search');
        $this->sortBy = $request->get('sort_by', 'created_at');
        $this->sortOrder = $request->get('sort_order', 'desc');
    }

    public function query()
    {
        $q = Vendor::query();

        if ($this->search) {
            $q->search($this->search);
        }

        $q->orderBy($this->sortBy, $this->sortOrder);

        return $q->select(['kode_vendor','nama_vendor','no_wa','alamat','created_at']);
    }

    public function headings(): array
    {
        return [
            'Kode Vendor',
            'Nama Vendor',
            'Nomor WA',
            'Alamat',
            'Dibuat Pada',
        ];
    }

    public function map($vendor): array
    {
        return [
            $vendor->kode_vendor,
            $vendor->nama_vendor,
            $vendor->no_wa,
            $vendor->alamat,
            optional($vendor->created_at)?->format('Y-m-d H:i:s'),
        ];
    }
}

