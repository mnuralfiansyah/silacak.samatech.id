<?php

namespace App\Http\Controllers\Reporting;

use App\Exports\CustomerOrderReportExport;
use App\Exports\RincianOrderSekolahPdf;
use App\Exports\RincianOrderSekolahXlsx;
use App\Helpers\MenuHelper;
use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\BastCustomer;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Kota;
use App\Models\Setting;
use App\Models\SuratJalanCustomer;
use App\Services\CustomerOrderKoliService;
use App\Services\CustomerOrderReportStatusService;
use App\Services\LaporanSortingService;
use App\Services\RincianOrderSekolahService;
use App\Services\RingkasanOrderSekolahService;
use App\Support\KelompokBarang;
use App\Support\ProyekAktif;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\HeaderUtils;

class CustomerOrderReportController extends Controller
{
    /** Pilihan jumlah baris per halaman; "all" menampilkan semua order dalam satu halaman. */
    public const PER_PAGE = ['10', '25', '50', '100', 'all'];

    public function __construct(
        private RingkasanOrderSekolahService $ringkasanOrder,
        private CustomerOrderKoliService $koli,
        private CustomerOrderReportStatusService $statusLaporan,
        private RincianOrderSekolahService $rincianOrder
    ) {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.laporan_order_sekolah');
    }

    public function index(Request $request)
    {
        $this->ringkasanOrder->tandaiOrderDiterima();

        $filter = $this->bacaFilter($request);
        $klasifikasi = $this->statusLaporan->klasifikasi($this->filteredQuery($request, $filter));
        $orders = $this->paginasi($this->buildReportQuery($request, $filter, $klasifikasi['ids']), $filter['per_page'], $request);
        $koliPerOrder = $this->koli->totalsForOrders($orders->getCollection()->pluck('id'));

        // Kartu ringkasan mengikuti pencarian, kota, dan tanggal, tapi tidak filter status.
        $ringkasan = $klasifikasi['ringkasan'];
        $siswaPerStatus = $klasifikasi['siswaPerStatus'];
        $statusPerOrder = $klasifikasi['status'];
        $kartuBast = [
            'angka' => BastCustomer::query()
                ->whereIn('bast_id', $this->applyPenyediaScope(Bast::query(), $request->user())->select('id'))
                ->distinct()
                ->count('customer_id'),
            'url' => MenuHelper::can('view.basts') ? route('basts.index') : null,
        ];
        $ringkasanKota = $filter['kota_id'] === 0 ? $this->ringkasanKota($statusPerOrder) : [];
        if (ProyekAktif::rakitan()) {
            // Rakitan: Selesai = berita acara divalidasi, tidak ada pemeriksaan qty klop.
            $periksaQty = [];
            $rincianBarang = [];
        } else {
            $periksaQty = $this->ringkasanOrder->periksaQty($orders->getCollection()->pluck('id'));
            // Rincian barang hanya untuk order selesai yang belum klop.
            $rincianBarang = $this->ringkasanOrder->rincianBarang(
                collect($periksaQty)->reject(fn (array $hasil) => $hasil['klop'])->keys()
            );
        }

        // Pilihan kabupaten/kota hanya yang punya sekolah dengan order.
        $kotas = Kota::query()
            ->whereIn('id', Customer::query()
                ->whereIn('id', $this->applyPenyediaScope(CustomerOrder::query(), $request->user())->select('customer_id'))
                ->select('kota_id'))
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota']);

        return view('reporting.customer_order_report.index', compact('orders', 'ringkasan', 'siswaPerStatus', 'kartuBast', 'ringkasanKota', 'periksaQty', 'rincianBarang', 'koliPerOrder', 'kotas', 'filter', 'statusPerOrder'));
    }

    /** Status per order sudah mengikuti pencarian, penyedia, dan tanggal. */
    private function ringkasanKota(array $statusPerOrder): array
    {
        $statusList = [
            RingkasanOrderSekolahService::MENUNGGU_SORTING,
            RingkasanOrderSekolahService::SORTING,
            RingkasanOrderSekolahService::PROSES_KIRIM,
            RingkasanOrderSekolahService::SELESAI,
        ];
        $hasil = array_fill_keys($statusList, []);
        if ($statusPerOrder === []) {
            return $hasil;
        }

        $baris = DB::table('customer_orders as report_order')
            ->leftJoin('customers as report_customer_kota', function ($join) {
                $join->on('report_customer_kota.id', '=', 'report_order.customer_id')
                    ->whereNull('report_customer_kota.deleted_at');
            })
            ->leftJoin('kotas as report_kota', function ($join) {
                $join->on('report_kota.id', '=', 'report_customer_kota.kota_id')
                    ->whereNull('report_kota.deleted_at');
            })
            ->whereIn('report_order.id', array_keys($statusPerOrder))
            ->whereNull('report_order.deleted_at')
            ->orderByRaw('report_kota.nama_kota IS NULL')
            ->orderBy('report_kota.nama_kota')
            ->orderBy('report_order.id')
            ->get(['report_order.id as order_id', 'report_kota.id as kota_id', 'report_kota.nama_kota']);

        foreach ($baris as $order) {
            $status = $statusPerOrder[(int) $order->order_id];
            $kunciKota = $order->kota_id === null ? 'tanpa_kota' : (string) $order->kota_id;
            if (! isset($hasil[$status][$kunciKota])) {
                $hasil[$status][$kunciKota] = [
                    'kota_id' => $order->kota_id === null ? null : (int) $order->kota_id,
                    'nama_kota' => $order->nama_kota ?? 'Tanpa kota',
                    'jumlah' => 0,
                ];
            }
            $hasil[$status][$kunciKota]['jumlah']++;
        }

        foreach ($statusList as $status) {
            $hasil[$status] = array_values($hasil[$status]);
        }

        return $hasil;
    }

    private function paginasi($query, string $perPage, Request $request): LengthAwarePaginator
    {
        if ($perPage !== 'all') {
            return $query->paginate((int) $perPage)->withQueryString();
        }

        $semua = $query->get();

        return new LengthAwarePaginator($semua, $semua->count(), max($semua->count(), 1), 1, [
            'path' => Paginator::resolveCurrentPath(),
            'query' => $request->query(),
        ]);
    }

    public function export(Request $request)
    {
        $this->ringkasanOrder->tandaiOrderDiterima();
        $filter = $this->bacaFilter($request);
        $klasifikasi = $this->statusLaporan->klasifikasi($this->filteredQuery($request, $filter));
        $query = $this->buildReportQuery($request, $filter, $klasifikasi['ids']);

        return Excel::download(
            new CustomerOrderReportExport($query, $klasifikasi['status'], CustomerOrderReportStatusService::labelProyekAktif(), ProyekAktif::rakitan()),
            'laporan_order_customer.xlsx'
        );
    }

    /**
     * Detail satu sekolah: qty order, disortir, dikirim, dan diterima per kategori dan per
     * barang, plus riwayat sorting dan surat jalan. Tidak menandai order diterima (itu tugas
     * halaman laporan) supaya halaman ini cepat dan tidak menulis ke database.
     */
    public function show(Request $request, int $order)
    {
        $data = $this->rincianSatu($request, $order);
        $kategori = $this->rincianKategori($request, $data);
        $riwayat = $this->rincianOrder->riwayat($order);
        $sebelumnya = url()->previous();
        $kembali = str_starts_with($sebelumnya, route('reports.customer_order')) && ! str_starts_with($sebelumnya, route('reports.customer_order.show', $order))
            ? $sebelumnya
            : route('reports.customer_order');

        return view('reporting.customer_order_report.show', compact('data', 'kategori', 'riwayat', 'kembali'));
    }

    /** Excel per kategori barang satu sekolah. */
    public function kategoriExcel(Request $request, int $order)
    {
        $data = $this->rincianSatu($request, $order);
        $path = $this->fileSementara('xlsx');
        (new RincianOrderSekolahXlsx($this->waktuCetak(), Setting::appName()))
            ->kategori($data, $this->rincianKategori($request, $data), $path);

        return $this->unduhExcel($path, $this->namaFile($data, 'xlsx', 'Kategori'));
    }

    /** PDF per kategori barang satu sekolah. */
    public function kategoriPdf(Request $request, int $order)
    {
        $data = $this->rincianSatu($request, $order);

        return $this->unduhPdf(
            $this->pdfBaru($request)->kategori($data, $this->rincianKategori($request, $data)),
            $this->namaFile($data, 'pdf', 'Kategori')
        );
    }

    /** Excel rincian barang satu sekolah. */
    public function excel(Request $request, int $order)
    {
        $data = $this->rincianSatu($request, $order);
        $path = $this->fileSementara('xlsx');
        (new RincianOrderSekolahXlsx($this->waktuCetak(), Setting::appName()))->satuSekolah($data, $path);

        return $this->unduhExcel($path, $this->namaFile($data, 'xlsx'));
    }

    /** PDF rincian barang satu sekolah. */
    public function pdf(Request $request, int $order)
    {
        $data = $this->rincianSatu($request, $order);

        return $this->unduhPdf($this->pdfBaru($request)->satuSekolah($data), $this->namaFile($data, 'pdf'));
    }

    /**
     * Download semua sekolah yang lolos filter laporan: sheet Ringkasan lalu satu sheet
     * per sekolah.
     */
    public function downloadExcel(Request $request)
    {
        [$rincian, $keterangan] = $this->rincianSemua($request);
        $path = $this->fileSementara('xlsx');
        (new RincianOrderSekolahXlsx($this->waktuCetak(), Setting::appName()))->semua($rincian, $keterangan, $path, ProyekAktif::rakitan());

        return $this->unduhExcel($path, 'Laporan_Order_Sekolah_semua_' . $this->sekarang()->format('Y-m-d') . '.xlsx');
    }

    /**
     * Download semua sekolah yang lolos filter laporan: halaman ringkasan lalu satu
     * halaman A4 per sekolah, dengan bookmark.
     */
    public function downloadPdf(Request $request)
    {
        [$rincian, $keterangan] = $this->rincianSemua($request);

        return $this->unduhPdf(
            $this->pdfBaru($request)->semua($rincian, $keterangan, ProyekAktif::rakitan()),
            'Laporan_Order_Sekolah_semua_' . $this->sekarang()->format('Y-m-d') . '.pdf'
        );
    }

    /**
     * Rincian satu order yang boleh dilihat user ini (proyek dan penyedia), atau 404.
     */
    private function rincianSatu(Request $request, int $orderId): array
    {
        $query = CustomerOrder::query()->whereKey($orderId);
        if ($this->restrictsByPenyedia($request->user())) {
            $query->where('customer_orders.penyedia_id', $request->user()->penyedia_id);
        }
        $status = $this->statusLaporan->klasifikasi($query)['status'];
        abort_unless(isset($status[$orderId]), 404);

        $rincian = $this->rincianOrder->untuk([$orderId], $status);
        abort_unless(isset($rincian[$orderId]), 404);

        return $rincian[$orderId];
    }

    /**
     * Angka per kelompok dan kategori barang satu order. Kelompoknya ditentukan dari semua
     * order proyek, sama seperti Laporan Sorting, supaya sekolah yang hanya memesan tas tetap
     * masuk kelompok proyek seragam.
     */
    private function rincianKategori(Request $request, array $data): array
    {
        $kelompok = LaporanSortingService::kelompokDari(KelompokBarang::kategoriOrder(
            $this->applyPenyediaScope(CustomerOrder::query(), $request->user())->select('customer_orders.id')
        ));

        return RincianOrderSekolahService::perKategori($data, $kelompok);
    }

    /**
     * Rincian semua order yang lolos filter laporan, urut seperti tabel laporan,
     * beserta keterangan filternya.
     *
     * @return array{0: array<int, array>, 1: string}
     */
    private function rincianSemua(Request $request): array
    {
        $filter = $this->bacaFilter($request);
        $klasifikasi = $this->statusLaporan->klasifikasi($this->filteredQuery($request, $filter));
        $ids = $this->queryTerurut($request, $filter, $klasifikasi['ids'])->pluck('customer_orders.id')->all();

        return [$this->rincianOrder->untuk($ids, $klasifikasi['status']), $this->keteranganFilter($filter)];
    }

    /** Filter yang sedang dipakai dalam satu kalimat, untuk judul ringkasan. */
    private function keteranganFilter(array $filter): string
    {
        $bagian = [];
        if ($filter['search'] !== '') {
            $bagian[] = 'pencarian "' . $filter['search'] . '"';
        }
        $bagian[] = $filter['kota_id'] > 0
            ? (Kota::query()->whereKey($filter['kota_id'])->value('nama_kota') ?? 'kab/kota #' . $filter['kota_id'])
            : 'semua kab/kota';
        if ($filter['tanggal_from'] !== '' || $filter['tanggal_to'] !== '') {
            $tanggal = fn (string $nilai) => $nilai === '' ? '…' : DateTime::createFromFormat('!Y-m-d', $nilai)->format('d/m/Y');
            $bagian[] = 'tanggal ' . $tanggal($filter['tanggal_from']) . ' s/d ' . $tanggal($filter['tanggal_to']);
        }
        $bagian[] = $filter['status'] !== ''
            ? 'status ' . (CustomerOrderReportStatusService::labelProyekAktif()[$filter['status']] ?? RingkasanOrderSekolahService::STATUS[$filter['status']])
            : 'semua status';

        return 'Filter: ' . implode(', ', $bagian);
    }

    private function pdfBaru(Request $request): RincianOrderSekolahPdf
    {
        return new RincianOrderSekolahPdf(
            $this->waktuCetak(),
            (string) ($request->user()->name ?? '-'),
            Setting::appName(),
            Setting::kopSuratFile()
        );
    }

    private function waktuCetak(): string
    {
        return $this->sekarang()->format('d/m/Y H:i');
    }

    /** Waktu sekarang di zona waktu pengguna (aplikasi menyimpan UTC). */
    private function sekarang(): \Illuminate\Support\Carbon
    {
        return now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
    }

    /** Nama file satu sekolah, misalnya Rincian_SDN-1-SUKAMAJU_CO-20261207-0065.xlsx. */
    private function namaFile(array $data, string $ekstensi, string $awalan = 'Rincian'): string
    {
        $aman = fn (string $teks) => Str::limit(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($teks)), '-'), 60, '');

        return $awalan . '_' . ($aman(RincianOrderSekolahService::singkatSekolah($data['sekolah'])) ?: 'sekolah')
            . '_' . ($aman($data['nomor']) ?: $data['id']) . '.' . $ekstensi;
    }

    private function fileSementara(string $ekstensi): string
    {
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rincian_order_' . Str::uuid() . '.' . $ekstensi;
    }

    private function unduhExcel(string $path, string $nama)
    {
        return response()
            ->download($path, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }

    private function unduhPdf(string $isi, string $nama)
    {
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $nama, Str::ascii($nama)),
            'Content-Length' => (string) strlen($isi),
        ]);
    }

    /**
     * Filter dari URL. Hanya teks biasa yang dipakai; nilai lain (misalnya array dari URL
     * yang diketik manual), tanggal yang tidak valid, dan status yang tidak dikenal
     * diabaikan supaya halaman tidak error. per_page di luar pilihan kembali ke 10.
     *
     * @return array{search: string, kota_id: int, tanggal_from: string, tanggal_to: string, status: string, per_page: string}
     */
    private function bacaFilter(Request $request): array
    {
        $teks = fn (string $kunci): string => is_string($nilai = $request->query($kunci)) ? trim($nilai) : '';
        $tanggal = function (string $kunci) use ($teks): string {
            $nilai = $teks($kunci);
            $hasil = DateTime::createFromFormat('!Y-m-d', $nilai);

            return $hasil && $hasil->format('Y-m-d') === $nilai ? $nilai : '';
        };
        $status = $teks('status');
        // Proyek rakitan tidak punya subfilter Selesai klop/belum klop.
        if (ProyekAktif::rakitan() && in_array($status, [RingkasanOrderSekolahService::SELESAI_KLOP, RingkasanOrderSekolahService::SELESAI_BELUM_KLOP], true)) {
            $status = '';
        }
        $perPage = strtolower($teks('per_page'));

        return [
            'search' => $teks('search'),
            'kota_id' => max((int) $teks('kota_id'), 0),
            'tanggal_from' => $tanggal('tanggal_from'),
            'tanggal_to' => $tanggal('tanggal_to'),
            'status' => array_key_exists($status, RingkasanOrderSekolahService::STATUS) ? $status : '',
            'per_page' => in_array($perPage, self::PER_PAGE, true) ? $perPage : self::PER_PAGE[0],
        ];
    }

    private function buildReportQuery(Request $request, array $filter, array $idsPerStatus)
    {
        return $this->queryTerurut($request, $filter, $idsPerStatus)
            ->select('customer_orders.*')
            ->with(['customer.kota', 'customer.kecamatan'])
            ->addSelect(DB::raw('COALESCE(customer_orders.jumlah_qty, 0) as report_ordered_qty'))
            ->addSelect([
                'shipped_qty' => $this->shipmentQuantitySubquery(),
                'received_qty' => $this->shipmentQuantitySubquery(receivedOnly: true),
                // Satu order idealnya satu surat jalan; jika lebih dari satu, ambil yang terbaru.
                'latest_surat_jalan_id' => SuratJalanCustomer::query()
                    ->select('surat_jalan_customers.id')
                    ->whereColumn('surat_jalan_customers.customer_order_id', 'customer_orders.id')
                    ->orderByDesc('surat_jalan_customers.tanggal')
                    ->orderByDesc('surat_jalan_customers.id')
                    ->limit(1),
            ]);
    }

    /**
     * Order yang lolos filter (termasuk status), urut per kabupaten/kota seperti tabel
     * laporan. Dipakai tabel laporan dan Download semua supaya urutannya sama.
     */
    private function queryTerurut(Request $request, array $filter, array $idsPerStatus)
    {
        $query = $this->filteredQuery($request, $filter)
            ->leftJoin('customers as urut_customer', function ($join) {
                $join->on('urut_customer.id', '=', 'customer_orders.customer_id')
                    ->whereNull('urut_customer.deleted_at');
            })
            ->leftJoin('kotas as urut_kota', function ($join) {
                $join->on('urut_kota.id', '=', 'urut_customer.kota_id')
                    ->whereNull('urut_kota.deleted_at');
            });

        if ($filter['status'] !== '') {
            $query->whereIn('customer_orders.id', $idsPerStatus[$filter['status']]);
        }

        // Kota tanpa nama tampil terakhir; id menstabilkan urutan di dalam kota saat paginasi.
        return $query->orderByRaw('urut_kota.nama_kota IS NULL')
            ->orderBy('urut_kota.nama_kota')
            ->orderBy('customer_orders.id');
    }

    /**
     * Order dalam lingkup penyedia yang lolos pencarian, kabupaten/kota, dan rentang tanggal.
     */
    private function filteredQuery(Request $request, array $filter)
    {
        $query = CustomerOrder::query();
        if ($this->restrictsByPenyedia($request->user())) {
            $query->where('customer_orders.penyedia_id', $request->user()->penyedia_id);
        }

        if ($filter['search'] !== '') {
            $cari = '%' . $filter['search'] . '%';
            // Nama sekolah ada di data sekolah; nama_customer di order umumnya kosong.
            $query->where(fn ($q) => $q
                ->where('customer_orders.nomor', 'like', $cari)
                ->orWhere('customer_orders.nama_customer', 'like', $cari)
                ->orWhereHas('customer', fn ($customer) => $customer->where('customers.nama_customer', 'like', $cari)));
        }
        if ($filter['kota_id'] > 0) {
            $query->whereHas('customer', fn ($customer) => $customer->where('kota_id', $filter['kota_id']));
        }
        if ($filter['tanggal_from'] !== '') {
            $query->whereDate('tanggal', '>=', $filter['tanggal_from']);
        }
        if ($filter['tanggal_to'] !== '') {
            $query->whereDate('tanggal', '<=', $filter['tanggal_to']);
        }

        return $query;
    }

    private function shipmentQuantitySubquery(bool $receivedOnly = false)
    {
        // MySQL 5.7 memindai seluruh tabel anak untuk EXISTS dan SUM yang
        // berkorelasi pada setiap baris sorting. Hitung total anak aktif sekali.
        $childQuantities = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->selectRaw('COALESCE(SUM(qty), 0) as qty')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->groupBy('parent_id');

        $query = DB::query()
            ->from('pengeluarans as report_p')
            ->selectRaw('COALESCE(SUM(
                CASE
                    WHEN report_pb.parent_id IS NOT NULL THEN 0
                    WHEN report_child_totals.parent_id IS NOT NULL THEN report_child_totals.qty
                    ELSE COALESCE(report_pb.qty, 0)
                END
            ), 0)')
            ->join('pengeluaran_barangs as report_pb', 'report_pb.pengeluaran_id', '=', 'report_p.id')
            ->leftJoinSub($childQuantities, 'report_child_totals', 'report_child_totals.parent_id', '=', 'report_pb.id')
            ->whereNull('report_p.deleted_at')
            ->whereNull('report_pb.deleted_at')
            ->whereColumn('report_p.customer_order_id', 'customer_orders.id')
            ->where(function ($shipment) {
                $this->addShipmentExistsConditions($shipment);
            });

        if ($receivedOnly) {
            $query->where(function ($received) {
                $received
                    ->whereNotNull('customer_orders.diterima_at')
                    ->orWhereExists(function ($sq) {
                        $sq->selectRaw('1')
                            ->from('surat_jalan_customer_pengeluaran as report_received_pivot')
                            ->join(
                                'surat_jalan_customers as report_received_sj',
                                'report_received_sj.id',
                                '=',
                                'report_received_pivot.surat_jalan_customer_id'
                            )
                            ->whereColumn('report_received_pivot.pengeluaran_id', 'report_p.id')
                            ->whereNull('report_received_sj.deleted_at')
                            ->where('report_received_sj.is_terima', true);
                    })
                    ->orWhereExists(function ($sq) {
                        $sq->selectRaw('1')
                            ->from('pengeluaran_barangs as report_received_legacy_pb')
                            ->join(
                                'surat_jalan_customers as report_received_legacy_sj',
                                'report_received_legacy_sj.pengeluaran_barang_id',
                                '=',
                                'report_received_legacy_pb.id'
                            )
                            ->whereColumn('report_received_legacy_pb.pengeluaran_id', 'report_p.id')
                            ->whereNull('report_received_legacy_pb.deleted_at')
                            ->whereNull('report_received_legacy_sj.deleted_at')
                            ->whereNull('report_received_legacy_sj.customer_order_id')
                            ->where('report_received_legacy_sj.is_terima', true);
                    });
            });
        }

        return $query;
    }

    private function addShipmentExistsConditions($query): void
    {
        $query
            ->whereExists(function ($sq) {
                $sq->selectRaw('1')
                    ->from('surat_jalan_customer_pengeluaran as report_shipped_pivot')
                    ->join(
                        'surat_jalan_customers as report_shipped_sj',
                        'report_shipped_sj.id',
                        '=',
                        'report_shipped_pivot.surat_jalan_customer_id'
                    )
                    ->whereColumn('report_shipped_pivot.pengeluaran_id', 'report_p.id')
                    ->whereNull('report_shipped_sj.deleted_at');
            })
            ->orWhereExists(function ($sq) {
                $sq->selectRaw('1')
                    ->from('pengeluaran_barangs as report_shipped_legacy_pb')
                    ->join(
                        'surat_jalan_customers as report_shipped_legacy_sj',
                        'report_shipped_legacy_sj.pengeluaran_barang_id',
                        '=',
                        'report_shipped_legacy_pb.id'
                    )
                    ->whereColumn('report_shipped_legacy_pb.pengeluaran_id', 'report_p.id')
                    ->whereNull('report_shipped_legacy_pb.deleted_at')
                    ->whereNull('report_shipped_legacy_sj.deleted_at')
                    ->whereNull('report_shipped_legacy_sj.customer_order_id');
            });
    }
}
