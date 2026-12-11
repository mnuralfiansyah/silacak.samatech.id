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
use App\Services\StatusOrderRakitanService;
use App\Support\ProyekAktif;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function index(
        RingkasanOrderSekolahService $ringkasanOrder,
        CustomerOrderReportStatusService $statusLaporan,
        LaporanSortingService $laporanSorting,
        StatusOrderRakitanService $statusRakitan
    ) {
        if (auth()->user()->isSchoolUser()) {
            return redirect()->route('verifikasi_sekolah.index');
        }

        if (auth()->user()->hasRole('kurir')) {
            return redirect('/pengiriman');
        }

        $ringkasanOrder->tandaiOrderDiterima();

        // Superadmin di mode Semua Proyek: dashboard hanya berisi kartu per proyek. Kartu status
        // dan Progres Sorting tampil setelah memilih satu proyek, jadi totalnya tidak dihitung di sini.
        if (ProyekAktif::modeSemuaProyek()) {
            return view('dashboard.index', [
                'kartuProyek' => $this->kartuProyek($statusLaporan, $laporanSorting, $statusRakitan),
            ]);
        }

        // Proyek rakitan (kubar): Progres Pengiriman menggantikan Progres Sorting.
        if (ProyekAktif::rakitan()) {
            $orders = $this->applyPenyediaScope(CustomerOrder::query());
            $klasifikasi = $statusLaporan->klasifikasi(clone $orders);

            return view('dashboard.index', [
                'kartuProyek' => null,
                'ringkasan' => $klasifikasi['ringkasan'],
                'siswaPerStatus' => $klasifikasi['siswaPerStatus'],
                'kartuBast' => $this->kartuBast(),
                'progresPengiriman' => $statusRakitan->progresPengiriman(clone $orders),
            ]);
        }

        $orders = $this->applyPenyediaScope(CustomerOrder::query());
        $klasifikasi = $statusLaporan->klasifikasi(clone $orders);

        // Kartu BAST: jumlah sekolah yang BAST & tanda terimanya sudah diserahkan ke penyedia.
        $sekolahBast = BastCustomer::query()
            ->whereIn('bast_id', $this->applyPenyediaScope(Bast::query())->select('id'))
            ->distinct()
            ->count('customer_id');

        return view('dashboard.index', [
            'kartuProyek' => null,
            'ringkasan' => $klasifikasi['ringkasan'],
            'siswaPerStatus' => $klasifikasi['siswaPerStatus'],
            'kartuBast' => [
                'angka' => $sekolahBast,
                'url' => MenuHelper::can('view.basts') ? route('basts.index') : null,
            ],
            // Order yang sama dengan kartu status di atasnya: milik proyek aktif.
            'progresSorting' => $this->progresSorting($laporanSorting, clone $orders, $klasifikasi['ringkasan']),
        ]);
    }

    /** Kartu BAST proyek rakitan; sama dengan kartu BAST proyek standar di index(). */
    private function kartuBast(): array
    {
        return [
            'angka' => BastCustomer::query()
                ->whereIn('bast_id', $this->applyPenyediaScope(Bast::query())->select('id'))
                ->distinct()
                ->count('customer_id'),
            'url' => MenuHelper::can('view.basts') ? route('basts.index') : null,
        ];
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
     * Kartu per proyek untuk superadmin di mode Semua Proyek: tahap proyek (warna kepala kartu),
     * angka order, BAST, dan progres sorting. Urut Berjalan, Belum jalan, Selesai, Arsip, lalu kode.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function kartuProyek(
        CustomerOrderReportStatusService $statusLaporan,
        LaporanSortingService $laporanSorting,
        StatusOrderRakitanService $statusRakitan
    ): Collection {
        $proyeks = Proyek::query()->withCount('users')->orderBy('kode')->get();

        // Nama tampil yang sama di beberapa proyek: kartunya diberi tanda supaya tidak salah masuk.
        $kunciNama = fn (Proyek $proyek): string => mb_strtolower(trim($proyek->namaTampil()));
        $perNama = $proyeks->groupBy($kunciNama);
        $urutan = array_flip(array_keys(Proyek::STATUS_KARTU));
        $hariIni = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->toDateString();

        return $proyeks
            ->map(function (Proyek $proyek) use ($statusLaporan, $laporanSorting, $statusRakitan, $perNama, $kunciNama, $hariIni) {
                $orders = fn () => CustomerOrder::query()->where('customer_orders.proyek_id', $proyek->id);
                $klasifikasi = $statusLaporan->klasifikasi($orders());
                $ringkasan = $klasifikasi['ringkasan'];
                $rakitan = $proyek->isRakitan();
                if ($rakitan) {
                    // Rakitan: progres dan tanda Berjalan dari pengiriman (surat jalan terverifikasi).
                    // Order Selesai lewat berita acara tanpa surat jalan juga berarti proyek berjalan.
                    $sorting = null;
                    $pengiriman = $statusRakitan->progresPengiriman($orders());
                    $status = $proyek->statusKartu((int) $pengiriman['sudah'] + (int) $ringkasan['selesai']);
                } else {
                    $pengiriman = null;
                    $sorting = $this->progresSorting($laporanSorting, $orders(), $ringkasan);
                    $status = $proyek->statusKartu((int) $sorting['sudah']);
                }

                $sekolahBast = BastCustomer::query()
                    ->whereIn('bast_id', Bast::query()->where('proyek_id', $proyek->id)->select('id'))
                    ->distinct()
                    ->count('customer_id');

                return [
                    'proyek' => $proyek,
                    'status' => $status,
                    'alasan' => $this->alasanBelumJalan($proyek, $status, $ringkasan, $hariIni, $rakitan),
                    'namaSama' => $perNama[$kunciNama($proyek)]
                        ->reject(fn (Proyek $lain) => $lain->is($proyek))
                        ->pluck('kode')
                        ->all(),
                    'pita' => $this->pitaKartu($proyek, $status, $ringkasan, $hariIni),
                    'mulai' => $this->tanggalPendek($proyek->tanggal_mulai),
                    'ringkasan' => $ringkasan,
                    'siswa' => $klasifikasi['siswaPerStatus'],
                    'bast' => $sekolahBast,
                    'rakitan' => $rakitan,
                    // Proyek standar: progres sorting; proyek rakitan: progres pengiriman.
                    'sorting' => $sorting,
                    'pengiriman' => $pengiriman,
                ];
            })
            ->sortBy(fn (array $kartu) => $urutan[$kartu['status']])
            ->values();
    }

    /** Kalimat di kepala kartu yang menjelaskan kenapa proyek Aktif masih Belum jalan. */
    private function alasanBelumJalan(Proyek $proyek, string $status, array $ringkasan, string $hariIni, bool $rakitan = false): ?string
    {
        if ($status !== 'belum_jalan') {
            return null;
        }

        if ($proyek->tanggal_mulai !== null && $proyek->tanggal_mulai->toDateString() > $hariIni) {
            return 'Dimulai ' . $this->tanggalPendek($proyek->tanggal_mulai);
        }

        $sekolah = (int) $ringkasan['jumlah_sekolah'];

        return $sekolah > 0
            ? 'Order ' . number_format($sekolah, 0, ',', '.') . ' sekolah sudah masuk, ' . ($rakitan ? 'pengiriman' : 'sortir') . ' belum mulai'
            : null;
    }

    /**
     * Saran untuk superadmin di kartu proyek yang masih Aktif. Hanya saran: status proyek
     * tidak berubah sendiri, diubah lewat Edit proyek.
     *
     * @return list<array{jenis: string, teks: string}>
     */
    private function pitaKartu(Proyek $proyek, string $status, array $ringkasan, string $hariIni): array
    {
        if (! in_array($status, ['berjalan', 'belum_jalan'], true)) {
            return [];
        }

        $pita = [];
        $sekolah = (int) $ringkasan['jumlah_sekolah'];
        $sekolahSelesai = (int) $ringkasan['selesai'] + (int) $ringkasan['selesai_belum_klop'];

        if ($sekolah > 0 && $sekolahSelesai >= $sekolah) {
            $pita[] = ['jenis' => 'selesai', 'teks' => 'Semua sekolah sudah Selesai. Tandai proyek Selesai?'];
        }

        if ($proyek->tanggal_selesai !== null && $proyek->tanggal_selesai->toDateString() < $hariIni) {
            $pita[] = [
                'jenis' => 'lewat',
                'teks' => 'Sudah lewat tanggal selesai ' . $this->tanggalPendek($proyek->tanggal_selesai) . ', status masih Aktif.',
            ];
        }

        return $pita;
    }

    /** Tanggal seperti "7 Des 2026". */
    private function tanggalPendek(?CarbonInterface $tanggal): string
    {
        return $tanggal === null
            ? '-'
            : $tanggal->day . ' ' . self::BULAN_PENDEK[$tanggal->month - 1] . ' ' . $tanggal->year;
    }
}
