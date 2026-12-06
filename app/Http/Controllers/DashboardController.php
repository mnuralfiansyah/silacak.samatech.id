<?php

namespace App\Http\Controllers;

use App\Helpers\MenuHelper;
use App\Models\Bast;
use App\Models\BastCustomer;
use App\Models\CustomerOrder;
use App\Services\CustomerOrderReportStatusService;
use App\Models\Proyek;
use App\Services\LaporanSortingService;
use App\Services\RingkasanOrderSekolahService;
use App\Support\ProyekAktif;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index(
        RingkasanOrderSekolahService $ringkasanOrder,
        CustomerOrderReportStatusService $statusLaporan,
        LaporanSortingService $laporanSorting
    ) {
        if (auth()->user()->isSchoolUser()) {
            return redirect()->route('verifikasi_sekolah.index');
        }

        if (auth()->user()->hasRole('kurir')) {
            return redirect('/pengiriman');
        }

        $ringkasanOrder->tandaiOrderDiterima();
        $orders = $this->applyPenyediaScope(CustomerOrder::query());
        $klasifikasi = $statusLaporan->klasifikasi(clone $orders);

        // Kartu BAST: jumlah sekolah yang BAST & tanda terimanya sudah diserahkan ke penyedia.
        $sekolahBast = BastCustomer::query()
            ->whereIn('bast_id', $this->applyPenyediaScope(Bast::query())->select('id'))
            ->distinct()
            ->count('customer_id');

        // Superadmin di mode Semua Proyek: kartu di atas adalah total, ditambah ringkasan per proyek.
        $ringkasanProyek = ProyekAktif::modeSemuaProyek()
            ? $this->ringkasanPerProyek($statusLaporan, $laporanSorting)
            : null;

        return view('dashboard.index', [
            'ringkasanProyek' => $ringkasanProyek,
            'ringkasan' => $klasifikasi['ringkasan'],
            'siswaPerStatus' => $klasifikasi['siswaPerStatus'],
            'kartuBast' => [
                'angka' => $sekolahBast,
                'url' => MenuHelper::can('view.basts') ? route('basts.index') : null,
            ],
            // Order yang sama dengan kartu di atas: proyek aktif, atau semua proyek di mode Semua Proyek.
            'progresSorting' => $this->progresSorting($laporanSorting, clone $orders, $klasifikasi['ringkasan']),
        ]);
    }

    /**
     * Angka panel Progres Sorting. Qty sama persis dengan baris Total di Laporan Sorting,
     * karena dihitung oleh service yang sama.
     */
    private function progresSorting(LaporanSortingService $laporanSorting, Builder $orders, array $ringkasan): array
    {
        return $laporanSorting->total($laporanSorting->perSekolah($orders)) + [
            // Sekolah yang sortingnya 100% = semua sekolah di luar Antrian Sorting.
            'sekolah' => [
                'lengkap' => $ringkasan['jumlah_sekolah'] - $ringkasan['menunggu_sorting'],
                'semua' => $ringkasan['jumlah_sekolah'],
            ],
        ];
    }

    /**
     * Ringkasan status order, BAST, dan progres sorting untuk setiap proyek.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function ringkasanPerProyek(CustomerOrderReportStatusService $statusLaporan, LaporanSortingService $laporanSorting)
    {
        return Proyek::query()
            ->orderByRaw("case when status = 'aktif' then 0 else 1 end")
            ->orderBy('kode')
            ->get()
            ->map(function (Proyek $proyek) use ($statusLaporan, $laporanSorting) {
                $orders = fn () => CustomerOrder::query()->where('customer_orders.proyek_id', $proyek->id);
                $klasifikasi = $statusLaporan->klasifikasi($orders());

                $sekolahBast = BastCustomer::query()
                    ->whereIn('bast_id', Bast::query()->where('proyek_id', $proyek->id)->select('id'))
                    ->distinct()
                    ->count('customer_id');

                return [
                    'proyek' => $proyek,
                    'ringkasan' => $klasifikasi['ringkasan'],
                    'siswa' => $klasifikasi['siswaPerStatus'],
                    'bast' => $sekolahBast,
                    'sorting' => $this->progresSorting($laporanSorting, $orders(), $klasifikasi['ringkasan']),
                ];
            });
    }
}
