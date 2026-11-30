<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CustomerOrderKoliService
{
    /**
     * Total koli dari surat jalan customer aktif untuk order yang sedang ditampilkan.
     * Satu surat jalan dihitung sekali per order meski punya beberapa sorting.
     *
     * @return array<int, array{dikirim: int, diterima: int}>
     */
    public function totalsForOrders(iterable $orderIds): array
    {
        $ids = collect($orderIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            return [];
        }

        $langsung = DB::table('surat_jalan_customers as sj')
            ->whereIn('sj.customer_order_id', $ids)
            ->whereNull('sj.deleted_at')
            ->get(['sj.id as surat_jalan_id', 'sj.customer_order_id as order_id', 'sj.jumlah_koli', 'sj.is_terima']);

        // Surat jalan lama dapat menunjuk order lewat pivot sorting tanpa customer_order_id.
        $lewatPivot = DB::table('surat_jalan_customers as sj')
            ->join('surat_jalan_customer_pengeluaran as sjp', 'sjp.surat_jalan_customer_id', '=', 'sj.id')
            ->join('pengeluarans as p', 'p.id', '=', 'sjp.pengeluaran_id')
            ->whereNull('sj.customer_order_id')
            ->whereNull('sj.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereIn('p.customer_order_id', $ids)
            ->get(['sj.id as surat_jalan_id', 'p.customer_order_id as order_id', 'sj.jumlah_koli', 'sj.is_terima']);

        // Surat jalan yang lebih lama lagi hanya menunjuk satu baris pengeluaran.
        $lewatBaris = DB::table('surat_jalan_customers as sj')
            ->join('pengeluaran_barangs as pb', 'pb.id', '=', 'sj.pengeluaran_barang_id')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->whereNull('sj.customer_order_id')
            ->whereNull('sj.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereIn('p.customer_order_id', $ids)
            ->get(['sj.id as surat_jalan_id', 'p.customer_order_id as order_id', 'sj.jumlah_koli', 'sj.is_terima']);

        $hasil = [];
        $terhitung = [];
        foreach ([$langsung, $lewatPivot, $lewatBaris] as $baris) {
            foreach ($baris as $suratJalan) {
                $orderId = (int) $suratJalan->order_id;
                $suratJalanId = (int) $suratJalan->surat_jalan_id;
                if (isset($terhitung[$orderId][$suratJalanId])) {
                    continue;
                }
                $terhitung[$orderId][$suratJalanId] = true;

                $jumlahKoli = (int) ($suratJalan->jumlah_koli ?? 0);
                $hasil[$orderId] ??= ['dikirim' => 0, 'diterima' => 0];
                $hasil[$orderId]['dikirim'] += $jumlahKoli;
                if ((int) $suratJalan->is_terima === 1) {
                    $hasil[$orderId]['diterima'] += $jumlahKoli;
                }
            }
        }

        return $hasil;
    }
}
