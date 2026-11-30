<?php

namespace App\Exports;

use App\Models\Barang;
use App\Models\Customer;
use App\Support\CustomerOrderColumns;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class CustomerOrderTemplateExport implements WithMultipleSheets, Responsable
{
    use Exportable;

    public string $fileName = 'template_customer_order.xlsx';

    protected ?Authenticatable $user;

    public function __construct(?Authenticatable $user = null)
    {
        $this->user = $user;
    }

    public function sheets(): array
    {
        return [
            new CustomerOrderTemplateSheet(),
            new CustomerSheet($this->user),
            new BarangSheet($this->user),
        ];
    }
}

class CustomerOrderTemplateSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return CustomerOrderColumns::importHeadings();
    }

    public function title(): string
    {
        return 'Template CO';
    }
}

class CustomerSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    protected ?Authenticatable $user;

    public function __construct(?Authenticatable $user = null)
    {
        $this->user = $user;
    }

    public function collection()
    {
        $query = Customer::query()->orderBy('nama_customer');

        if ($this->user && $this->user->penyedia_id) {
            $jenis = optional($this->user->penyedia)->jenis;
            if ($jenis === 'penyedia') {
                $query->where('penyedia_id', $this->user->penyedia_id);
            }
        }

        return $query->get(['id', 'kode_customer', 'nama_customer']);
    }

    public function headings(): array
    {
        return ['id', 'kode_customer', 'nama_customer'];
    }

    public function title(): string
    {
        return 'Customer';
    }
}

class BarangSheet implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    protected ?Authenticatable $user;

    public function __construct(?Authenticatable $user = null)
    {
        $this->user = $user;
    }

    public function collection()
    {
        $query = Barang::query()->orderBy('nama_barang');

        if ($this->user && $this->user->penyedia_id) {
            $jenis = optional($this->user->penyedia)->jenis;
            if ($jenis === 'penyedia') {
                $query->where('penyedia_id', $this->user->penyedia_id);
            }
        }

        return $query->get(['id', 'kode_barang', 'nama_barang', 'satuan']);
    }

    public function headings(): array
    {
        return ['id', 'kode_barang', 'nama_barang', 'satuan'];
    }

    public function title(): string
    {
        return 'Barang';
    }
}

