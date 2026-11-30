<?php

namespace App\Exports;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PengeluaranBarangsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'sorting_barangs.xlsx';

    private int $rowNumber = 0;

    public function __construct(
        private Builder $query
    ) {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nomor',
            'Tanggal',
            'Sekolah',
            'Jumlah Koli',
            'Gudang',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            ++$this->rowNumber,
            $row->nomor,
            optional($row->tanggal)->format('d/m/Y'),
            $row->nama_customer ?? optional($row->customer)->nama_customer ?? '-',
            (int) ($row->jumlah_koli ?? 0),
            optional($row->gudang)->nama_gudang ?? '-',
            $row->is_verified ? 'Sorted' : 'Pending',
        ];
    }
}
