<?php

namespace App\Exports;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuratJalanCustomersExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'surat_jalan_customers.xlsx';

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
            'Nomor SJ',
            'Tanggal',
            'Nomor Order',
            'Sekolah',
            'Kurir',
            'Koli',
            'Karung',
            'Kardus',
            'Status',
        ];
    }

    public function map($row): array
    {
        $isVerified = $row->status_pengiriman === 'verified';
        $isTerima = (bool) ($row->is_terima ?? false);

        if (! $isVerified && ! $isTerima) {
            $status = 'Belum diverifikasi';
        } elseif ($isVerified && ! $isTerima) {
            $status = 'Proses Pengiriman';
        } else {
            $status = 'Selesai';
        }

        return [
            ++$this->rowNumber,
            $row->nomor_surat_jalan,
            optional($row->tanggal)->format('d/m/Y'),
            optional($row->customerOrder)->nomor ?? $row->nomor_pengeluaran_barang,
            $row->nama_customer ?? optional($row->customer)->nama_customer ?? '-',
            $row->nama_kurir ?? optional($row->kurir)->nama_kurir ?? '-',
            (int) ($row->jumlah_koli ?? 0),
            (int) ($row->jumlah_karung ?? 0),
            (int) ($row->jumlah_kardus ?? 0),
            $status,
        ];
    }
}
