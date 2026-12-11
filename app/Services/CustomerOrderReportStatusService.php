<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Status khusus laporan order sekolah, berdasarkan qty sorting dan surat jalan aktif. */
class CustomerOrderReportStatusService
{
    private const ORDER_PER_PUTARAN = 500;

    public const LABEL = [
        RingkasanOrderSekolahService::MENUNGGU_SORTING => 'Antrian Sorting',
        RingkasanOrderSekolahService::SORTING => 'Sorting & Gudang Transit',
        RingkasanOrderSekolahService::PROSES_KIRIM => 'Distribusi & Checklist',
        RingkasanOrderSekolahService::SELESAI => 'Selesai',
    ];

    public function __construct(
        private RingkasanOrderSekolahService $ringkasanOrder,
        private StatusOrderRakitanService $statusRakitan
    ) {
    }

    /** Label tahap: alur standar (LABEL) atau alur rakitan (StatusOrderRakitanService::LABEL). */
    public static function label(bool $rakitan): array
    {
        return $rakitan ? StatusOrderRakitanService::LABEL : self::LABEL;
    }

    /** Label tahap untuk proyek yang sedang dibuka. */
    public static function labelProyekAktif(): array
    {
        return self::label(\App\Support\ProyekAktif::rakitan());
    }

    /**
     * Kartu, filter, baris, dan rangkuman kota memakai klasifikasi yang sama.
     * Qty dibandingkan sebagai total order, bukan per barang atau varian.
     *
     * Sorting & Gudang Transit hanya untuk order yang sortingnya sudah 100%: total qty
     * sorting sama persis dengan total qty order. Order yang baru sebagian disortir
     * (atau qty sortingnya tidak sama dengan order) tetap di Antrian Sorting, apa pun
     * keadaan surat jalan dan penerimaannya.
     *
     * Order milik proyek bertipe rakitan (kubar) memakai aturan StatusOrderRakitanService
     * dengan kunci status yang sama; aturan di bawah hanya untuk proyek standar (srg).
     * Order rakitan yang Selesai selalu dihitung Selesai (tidak ada pemeriksaan klop).
     *
     * @return array{status: array<int, string>, ids: array<string, list<int>>, ringkasan: array<string, int>, siswaPerStatus: array<string, int>}
     */
    public function klasifikasi(Builder $orders): array
    {
        $baris = (clone $orders)->get(['customer_orders.id', 'customer_orders.proyek_id', 'customer_orders.jumlah_qty', 'customer_orders.jumlah_siswa', 'customer_orders.diterima_at']);
        $proyekRakitan = \App\Models\Proyek::idRakitan();
        $selesaiRakitan = [];
        $statusPerOrder = [];
        $ids = array_fill_keys(array_keys(self::LABEL), []);
        $ids[RingkasanOrderSekolahService::SELESAI_KLOP] = [];
        $ids[RingkasanOrderSekolahService::SELESAI_BELUM_KLOP] = [];
        $siswaPerStatus = array_fill_keys(array_keys(self::LABEL), 0);
        $siswaPerStatus['jumlah_sekolah'] = 0;

        foreach ($baris->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $orderIds = $putaran->pluck('id')->map(fn ($id) => (int) $id)->all();
            $qtyOrder = $this->qtyOrder($orderIds);
            $qtySortir = $this->qtySortir($orderIds);
            $qtyDikirim = $this->qtySortir($orderIds, hanyaSuratJalan: true);
            $adaSuratJalan = DB::table('surat_jalan_customers')
                ->whereIn('customer_order_id', $orderIds)
                ->whereNull('deleted_at')
                ->distinct()
                ->pluck('customer_order_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->all();
            $statusRakitan = $proyekRakitan === [] ? [] : $this->statusRakitan->statusPerOrder(
                $putaran->filter(fn ($order) => in_array((int) $order->proyek_id, $proyekRakitan, true))->pluck('id')
            );

            foreach ($putaran as $order) {
                $id = (int) $order->id;
                $jumlahOrder = (int) ($qtyOrder[$id] ?? 0);
                $jumlahSortir = (int) ($qtySortir[$id] ?? 0);
                $jumlahDikirim = (int) ($qtyDikirim[$id] ?? 0);
                $sortingKlop = $jumlahOrder > 0 && $jumlahOrder === $jumlahSortir;
                // Jumlah qty di tabel berasal dari jumlah_qty; tetap periksa qty detail
                // jika angka header order belum tersinkron.
                $pengirimanLengkap = $jumlahDikirim >= max($jumlahOrder, (int) $order->jumlah_qty);

                if (isset($statusRakitan[$id])) {
                    $status = $statusRakitan[$id];
                    if ($status === RingkasanOrderSekolahService::SELESAI) {
                        $selesaiRakitan[] = $id;
                    }
                } elseif ($sortingKlop && $pengirimanLengkap && $order->diterima_at !== null) {
                    $status = RingkasanOrderSekolahService::SELESAI;
                } elseif ($sortingKlop && $pengirimanLengkap && isset($adaSuratJalan[$id])) {
                    $status = RingkasanOrderSekolahService::PROSES_KIRIM;
                } elseif ($sortingKlop) {
                    $status = RingkasanOrderSekolahService::SORTING;
                } else {
                    $status = RingkasanOrderSekolahService::MENUNGGU_SORTING;
                }

                $statusPerOrder[$id] = $status;
                $ids[$status][] = $id;
                $siswa = (int) ($order->jumlah_siswa ?? 0);
                $siswaPerStatus['jumlah_sekolah'] += $siswa;
                $siswaPerStatus[$status] += $siswa;
            }
        }

        // Subfilter selesai memakai pemeriksaan penerimaan yang sudah ada.
        $selesaiStandar = $selesaiRakitan === []
            ? $ids[RingkasanOrderSekolahService::SELESAI]
            : array_values(array_diff($ids[RingkasanOrderSekolahService::SELESAI], $selesaiRakitan));
        foreach ($this->ringkasanOrder->periksaQty($selesaiStandar) as $id => $hasil) {
            $substatus = $hasil['klop']
                ? RingkasanOrderSekolahService::SELESAI_KLOP
                : RingkasanOrderSekolahService::SELESAI_BELUM_KLOP;
            $ids[$substatus][] = (int) $id;
        }
        // Berita acara rakitan yang sudah divalidasi menjamin kelengkapan barang.
        foreach ($selesaiRakitan as $id) {
            $ids[RingkasanOrderSekolahService::SELESAI_KLOP][] = $id;
        }

        return [
            'status' => $statusPerOrder,
            'ids' => $ids,
            'ringkasan' => [
                'jumlah_sekolah' => $baris->count(),
                RingkasanOrderSekolahService::MENUNGGU_SORTING => count($ids[RingkasanOrderSekolahService::MENUNGGU_SORTING]),
                RingkasanOrderSekolahService::SORTING => count($ids[RingkasanOrderSekolahService::SORTING]),
                RingkasanOrderSekolahService::PROSES_KIRIM => count($ids[RingkasanOrderSekolahService::PROSES_KIRIM]),
                RingkasanOrderSekolahService::SELESAI => count($ids[RingkasanOrderSekolahService::SELESAI_KLOP]),
                RingkasanOrderSekolahService::SELESAI_BELUM_KLOP => count($ids[RingkasanOrderSekolahService::SELESAI_BELUM_KLOP]),
            ],
            'siswaPerStatus' => $siswaPerStatus,
        ];
    }

    /** Qty order pada baris paling akhir agar induk dan variannya tidak terhitung ganda. */
    private function qtyOrder(array $orderIds): array
    {
        $indukBeranak = DB::table('customer_order_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return DB::table('customer_order_barangs as cob')
            ->leftJoinSub($indukBeranak, 'cob_induk_beranak', 'cob_induk_beranak.parent_id', '=', 'cob.id')
            ->whereIn('cob.customer_order_id', $orderIds)
            ->whereNull('cob.deleted_at')
            ->whereNull('cob_induk_beranak.parent_id')
            ->groupBy('cob.customer_order_id')
            ->select('cob.customer_order_id')
            ->selectRaw('COALESCE(SUM(cob.qty), 0) as qty')
            ->pluck('qty', 'customer_order_id')
            ->all();
    }

    /** Sorting aktif termasuk yang belum diverifikasi; opsional hanya yang sudah masuk SJ. */
    private function qtySortir(array $orderIds, bool $hanyaSuratJalan = false): array
    {
        $indukBeranak = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        $query = DB::table('pengeluaran_barangs as pb')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->leftJoinSub($indukBeranak, 'pb_induk_beranak', 'pb_induk_beranak.parent_id', '=', 'pb.id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('pb_induk_beranak.parent_id');

        if ($hanyaSuratJalan) {
            $query->where(function ($terkirim) {
                $terkirim->whereExists(function ($sj) {
                    $sj->selectRaw('1')
                        ->from('surat_jalan_customer_pengeluaran as pivot')
                        ->join('surat_jalan_customers as sj', 'sj.id', '=', 'pivot.surat_jalan_customer_id')
                        ->whereColumn('pivot.pengeluaran_id', 'p.id')
                        ->whereNull('sj.deleted_at');
                })->orWhereExists(function ($sj) {
                    $sj->selectRaw('1')
                        ->from('pengeluaran_barangs as legacy_pb')
                        ->join('surat_jalan_customers as sj', 'sj.pengeluaran_barang_id', '=', 'legacy_pb.id')
                        ->whereColumn('legacy_pb.pengeluaran_id', 'p.id')
                        ->whereNull('legacy_pb.deleted_at')
                        ->whereNull('sj.deleted_at')
                        ->whereNull('sj.customer_order_id');
                });
            });
        }

        return $query
            ->groupBy('p.customer_order_id')
            ->select('p.customer_order_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->pluck('qty', 'customer_order_id')
            ->all();
    }
}
