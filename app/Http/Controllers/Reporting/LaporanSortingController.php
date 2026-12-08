<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Kota;
use App\Services\LaporanSortingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Menu Laporan Sorting: progres sorting per kategori barang (dikelompokkan per paket
 * seperti BAST di proyek seragam, atau per kategori proyek itu sendiri) dan per sekolah.
 * Status verifikasi diabaikan; data terhapus tidak ikut.
 */
class LaporanSortingController extends Controller
{
    public function __construct(private LaporanSortingService $laporan)
    {
    }

    public function kategori(Request $request)
    {
        $kotaId = $this->kotaId($request);
        // Kelompok dari semua order proyek, jadi sama di setiap filter kota.
        $kelompok = $this->laporan->kelompok($this->orders($request, 0));
        $baris = $this->laporan->perSekolah($this->orders($request, $kotaId), $kelompok);

        return view('reporting.laporan_sorting.kategori', [
            'paket' => $this->laporan->perKategori($baris, $kelompok),
            'daftarPaket' => $kelompok->daftar(),
            'total' => $this->laporan->total($baris),
            'jumlahSekolah' => $baris->count(),
            'kotas' => $this->kotas($request),
            'kotaId' => $kotaId,
        ]);
    }

    public function sekolah(Request $request)
    {
        $kotaId = $this->kotaId($request);
        $cari = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $kelompok = $this->laporan->kelompok($this->orders($request, 0));
        $pilihanKategori = $this->laporan->pilihanKategori($this->orders($request, 0), $kelompok);
        $barang = $this->barang($request->query('barang'), $pilihanKategori, array_keys($kelompok->daftar()));
        $status = is_string($request->query('status')) && array_key_exists($request->query('status'), LaporanSortingService::STATUS)
            ? $request->query('status')
            : '';

        $semua = $this->laporan->perSekolah($this->orders($request, $kotaId, $cari), $kelompok);
        $jumlahStatus = array_fill_keys(array_keys(LaporanSortingService::STATUS), 0);
        foreach ($semua as $row) {
            $jumlahStatus[LaporanSortingService::statusBarang($row, $barang)]++;
        }

        return view('reporting.laporan_sorting.sekolah', [
            'baris' => $status === ''
                ? $semua
                : $semua->filter(fn (array $row) => LaporanSortingService::statusBarang($row, $barang) === $status)->values(),
            'jumlahSekolah' => $semua->count(),
            'jumlahStatus' => $jumlahStatus,
            'pilihanKategori' => $pilihanKategori,
            'daftarPaket' => $kelompok->daftar(),
            'paketBast' => $kelompok->seragam(),
            'barang' => $barang,
            'status' => $status,
            'cari' => $cari,
            'kotas' => $this->kotas($request),
            'kotaId' => $kotaId,
        ]);
    }

    /** Order milik penyedia pengguna, disaring kabupaten/kota dan nama sekolah. */
    private function orders(Request $request, int $kotaId, string $cari = ''): Builder
    {
        return $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
            ->when($kotaId > 0, fn ($query) => $query->whereHas('customer', fn ($customer) => $customer->where('kota_id', $kotaId)))
            ->when($cari !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('nama_customer', 'like', "%{$cari}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('nama_customer', 'like', "%{$cari}%"))));
    }

    /** Pilihan kabupaten/kota hanya yang punya sekolah dengan order. */
    private function kotas(Request $request)
    {
        $orders = $this->applyPenyediaScope(CustomerOrder::query(), $request->user());

        return Kota::query()
            ->whereIn('id', Customer::query()->whereIn('id', $orders->select('customer_id'))->select('kota_id'))
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota']);
    }

    private function kotaId(Request $request): int
    {
        $nilai = $request->query('kota_id');

        return is_scalar($nilai) ? max((int) $nilai, 0) : 0;
    }

    /**
     * Pilihan barang yang dikenal: '' (semua), 'paket:kunci' (kelompok proyek ini), atau
     * 'kategori:Nama'. Selain itu diabaikan.
     */
    private function barang(mixed $nilai, array $pilihanKategori, array $kunciPaket): string
    {
        if (! is_string($nilai)) {
            return '';
        }
        if (str_starts_with($nilai, 'paket:') && in_array(substr($nilai, 6), $kunciPaket, true)) {
            return $nilai;
        }
        if (str_starts_with($nilai, 'kategori:') && in_array(substr($nilai, 9), array_merge(...array_values($pilihanKategori) ?: [[]]), true)) {
            return $nilai;
        }

        return '';
    }
}
