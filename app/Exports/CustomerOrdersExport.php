<?php

namespace App\Exports;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomerOrdersExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'sekolah_orders.xlsx';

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
            'Nomor Order',
            'Tanggal',
            'Nama Sekolah',
            'Jumlah Siswa',
            'Jumlah Pria',
            'Jumlah Wanita',
            'Status Verifikasi Admin',
            'Status Verifikasi Sekolah',
            'Status',
        ];
    }

    public function map($order): array
    {
        return [
            ++$this->rowNumber,
            $order->nomor,
            optional($order->tanggal)->format('d/m/Y'),
            $order->nama_customer ?? optional($order->customer)->nama_customer ?? '-',
            (int) ($order->jumlah_siswa ?? 0),
            (int) ($order->jumlah_pria ?? 0),
            (int) ($order->jumlah_wanita ?? 0),
            $order->is_verified ? 'Sudah Diverifikasi' : 'Belum Diverifikasi',
            $order->is_verified_sekolah ? 'Sudah Diverifikasi' : 'Belum Diverifikasi',
            $order->status_order_label,
        ];
    }
}
