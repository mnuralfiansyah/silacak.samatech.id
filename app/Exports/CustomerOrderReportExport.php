<?php

namespace App\Exports;

use App\Services\CustomerOrderReportStatusService;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomerOrderReportExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, Responsable
{
    use Exportable;

    public string $fileName = 'laporan_order_customer.xlsx';

    /**
     * @param  array<string, string>  $labelStatus  label tahap proyek (CustomerOrderReportStatusService::label())
     */
    public function __construct(
        private Builder $query,
        private array $statusPerOrder,
        private array $labelStatus = CustomerOrderReportStatusService::LABEL
    ) {
    }

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Nomor',
            'Tanggal',
            'Customer',
            'Qty Order',
            'Qty Dikirim',
            'Qty Diterima Sekolah',
            'Qty Belum Dikirim',
            'Status',
        ];
    }

    public function map($order): array
    {
        $statusLaporan = $this->statusPerOrder[(int) $order->id] ?? $order->status_order;
        $ordered = max((int) ($order->report_ordered_qty ?? $order->jumlah_qty ?? 0), 0);
        $isCompleted = $statusLaporan === 'selesai';
        $shipped = $isCompleted ? $ordered : max((int) ($order->shipped_qty ?? 0), 0);
        $received = $isCompleted ? $ordered : max((int) ($order->received_qty ?? 0), 0);
        $pending = $isCompleted ? 0 : max($ordered - $shipped, 0);

        return [
            $order->nomor,
            optional($order->tanggal)->format('Y-m-d'),
            $order->nama_customer ?? ($order->customer->nama_customer ?? '-'),
            $ordered,
            $shipped,
            $received,
            $pending,
            $this->labelStatus[$statusLaporan] ?? $order->status_order_label,
        ];
    }
}
