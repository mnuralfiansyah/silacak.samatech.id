<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Kota;
use App\Services\LaporanProgresService;
use Illuminate\Http\Request;

/**
 * Laporan Progres: per sekolah, qty order, sorting, dan surat jalan per kelompok
 * barang, diberi warna dan bisa disaring per warna di setiap kelompok.
 */
class LaporanProgresController extends Controller
{
    public function index(Request $request, LaporanProgresService $laporan)
    {
        $cari = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $kotaId = $request->integer('kota_id');

        $orders = $this->applyPenyediaScope(CustomerOrder::query(), $request->user());
        // Kolom kelompok dari semua order proyek, jadi sama di setiap filter.
        $kelompok = $laporan->kelompok((clone $orders)->select('customer_orders.id'));

        // Pilihan kabupaten/kota hanya yang punya sekolah dengan order.
        $kotas = Kota::query()
            ->whereIn('id', Customer::query()->whereIn('id', (clone $orders)->select('customer_id'))->select('kota_id'))
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota']);

        $orderIds = $orders
            ->when($cari !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('nama_customer', 'like', "%{$cari}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('nama_customer', 'like', "%{$cari}%"))))
            ->when($kotaId > 0, fn ($query) => $query->whereHas('customer', fn ($customer) => $customer->where('kota_id', $kotaId)))
            ->pluck('id');

        $semua = $laporan->rekap($orderIds, $kelompok);
        $daftarKelompok = $laporan->daftarKelompok($kelompok);
        $filterWarna = $laporan->bacaFilter($request->query('warna'), $daftarKelompok);

        return view('reporting.laporan_progres.index', [
            'baris' => $laporan->saring($semua, $filterWarna),
            'jumlahSekolah' => $semua->count(),
            'jumlahWarna' => $laporan->jumlahPerWarna($semua, $filterWarna, $daftarKelompok),
            'daftarKelompok' => $daftarKelompok,
            'filterWarna' => $filterWarna,
            'kotas' => $kotas,
            'cari' => $cari,
            'kotaId' => $kotaId,
        ]);
    }
}
