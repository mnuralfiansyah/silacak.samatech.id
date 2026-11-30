<?php

namespace App\Services;

use App\Models\CustomerOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Status order sekolah (Menunggu Sorting, Sorting, Proses Kirim, Selesai) dan angka
 * ringkasannya untuk Dashboard. Laporan Order Sekolah memakai klasifikasi khusus
 * berdasarkan total qty sorting melalui CustomerOrderReportStatusService.
 * Satu order dihitung satu sekolah, berapa pun jumlah surat jalannya.
 *
 * Ringkasan bersama memisahkan order selesai yang klop dan belum klop; kartu pada
 * Laporan Order Sekolah menggabungkan keduanya. Pemeriksaan klop membandingkan qty
 * setiap barang dan ukuran dari surat jalan yang diterima dengan qty order. Qty
 * dihitung di level terkecil (baris varian bila ada, selain itu baris induknya)
 * supaya baris induk tidak terhitung dua kali.
 */
class RingkasanOrderSekolahService
{
    public const MENUNGGU_SORTING = 'menunggu_sorting';

    public const SORTING = 'sorting';

    public const PROSES_KIRIM = 'proses_kirim';

    public const SELESAI = 'selesai';

    public const SELESAI_KLOP = 'selesai_klop';

    public const SELESAI_BELUM_KLOP = 'selesai_belum_klop';

    /** Pilihan filter status, urut seperti di dropdown. */
    public const STATUS = [
        self::MENUNGGU_SORTING => 'Antrian Sorting',
        self::SORTING => 'Sorting',
        self::PROSES_KIRIM => 'Proses Kirim',
        self::SELESAI => 'Selesai',
        self::SELESAI_KLOP => 'Selesai - Qty Klop',
        self::SELESAI_BELUM_KLOP => 'Selesai - Qty Belum Sama',
    ];

    /** Jumlah order per putaran hitung, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 500;

    /** Id semua order selesai yang klop, disimpan supaya cukup dihitung sekali per request. */
    private ?array $semuaOrderKlop = null;

    /**
     * Tandai order sebagai diterima sekali saja, saat surat jalannya sudah diverifikasi
     * dan diterima. Surat jalan yang sudah dihapus diabaikan.
     */
    public function tandaiOrderDiterima(): void
    {
        CustomerOrder::whereNull('diterima_at')
            ->whereIn('id', function ($q) {
                $q->select('customer_order_id')
                    ->from('surat_jalan_customers')
                    ->whereNull('deleted_at')
                    ->where('is_verifikasi', 1)
                    ->where('is_terima', true);
            })->update([
                'diterima_at' => now(),
            ]);
    }

    /**
     * Saring order menurut status. Status yang tidak dikenal diabaikan.
     */
    public function saringStatus(Builder $query, string $status): Builder
    {
        $hasSortingItems = fn ($pengeluaranQuery) => $pengeluaranQuery
            ->whereHas('barangs', fn ($itemQuery) => $itemQuery->where('qty', '>', 0));

        match ($status) {
            self::MENUNGGU_SORTING => $query
                ->whereNull('diterima_at')
                ->whereDoesntHave('suratJalanCustomers')
                ->whereDoesntHave('pengeluarans', $hasSortingItems),
            self::SORTING => $query
                ->whereNull('diterima_at')
                ->whereDoesntHave('suratJalanCustomers')
                ->whereHas('pengeluarans', $hasSortingItems),
            self::PROSES_KIRIM => $query
                ->whereNull('diterima_at')
                ->whereHas('suratJalanCustomers'),
            self::SELESAI => $query->whereNotNull('diterima_at'),
            self::SELESAI_KLOP => $query
                ->whereNotNull('diterima_at')
                ->whereIn('customer_orders.id', $this->semuaOrderKlop()),
            self::SELESAI_BELUM_KLOP => $query
                ->whereNotNull('diterima_at')
                ->whereNotIn('customer_orders.id', $this->semuaOrderKlop()),
            default => null,
        };

        return $query;
    }

    /**
     * Jumlah order per status dari order yang lolos filter $orders (filter status
     * jangan dipasang). Selesai hanya yang klop; sisanya ada di selesai_belum_klop,
     * jadi menunggu_sorting + sorting + proses_kirim + selesai + selesai_belum_klop
     * selalu sama dengan jumlah_sekolah.
     *
     * @return array<string, int>
     */
    public function ringkasan(Builder $orders): array
    {
        $hitung = fn (string $status) => $this->saringStatus(clone $orders, $status)->count();
        $selesai = $this->saringStatus(clone $orders, self::SELESAI)->pluck('customer_orders.id');
        $klop = count($this->orderKlop($selesai));

        return [
            'jumlah_sekolah' => (clone $orders)->count(),
            self::MENUNGGU_SORTING => $hitung(self::MENUNGGU_SORTING),
            self::SORTING => $hitung(self::SORTING),
            self::PROSES_KIRIM => $hitung(self::PROSES_KIRIM),
            self::SELESAI => $klop,
            self::SELESAI_BELUM_KLOP => $selesai->count() - $klop,
        ];
    }

    /**
     * Order yang sudah selesai dan klop di antara $orderIds. Order yang belum selesai
     * tidak pernah klop.
     *
     * @return array<int, true> id order => true
     */
    public function orderKlop(iterable $orderIds): array
    {
        return collect($this->periksaQty($orderIds))
            ->filter(fn (array $hasil) => $hasil['klop'])
            ->map(fn () => true)
            ->all();
    }

    /**
     * Hasil pemeriksaan qty setiap order selesai di antara $orderIds: total qty order,
     * total qty surat jalan yang diterima, masih ada surat jalan yang belum diterima
     * atau tidak, dan klop atau tidak. Order yang belum selesai tidak ikut.
     *
     * @return array<int, array{order: int, diterima: int, masih_dikirim: bool, klop: bool}>
     */
    public function periksaQty(iterable $orderIds): array
    {
        $ids = collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $hasil = [];

        foreach ($ids->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $putaran = $putaran->values()->all();
            $selesai = DB::table('customer_orders')
                ->whereIn('id', $putaran)
                ->whereNull('deleted_at')
                ->whereNotNull('diterima_at')
                ->pluck('id')
                ->all();
            if ($selesai === []) {
                continue;
            }

            $qty = [];
            foreach ($this->qtyOrder($selesai) as $row) {
                $this->tambah($qty, $row, 'order');
            }
            foreach ($this->qtyDiterima($selesai) as $row) {
                $this->tambah($qty, $row, 'diterima');
            }
            $masihDikirim = $this->orderMasihDikirim($selesai);

            foreach ($selesai as $orderId) {
                $barang = $qty[$orderId] ?? [];
                $totalOrder = array_sum(array_column($barang, 'order'));
                $sama = collect($barang)->every(fn (array $angka) => $angka['order'] === $angka['diterima']);
                $hasil[(int) $orderId] = [
                    'order' => $totalOrder,
                    'diterima' => array_sum(array_column($barang, 'diterima')),
                    'masih_dikirim' => isset($masihDikirim[$orderId]),
                    'klop' => ! isset($masihDikirim[$orderId]) && $totalOrder > 0 && $sama,
                ];
            }
        }

        return $hasil;
    }

    /**
     * Barang dan ukuran yang qty diterimanya belum sama dengan qty order, per order.
     * Kekurangan dipecah menurut posisinya sekarang: masih di surat jalan yang belum
     * diterima (dikirim), sudah disortir tapi belum masuk surat jalan (disortir), atau
     * belum disortir sama sekali. Barang yang sudah sesuai tidak ikut.
     *
     * @return array<int, list<array{nama: string, order: int, diterima: int, kurang: int, lebih: int, dikirim: int, disortir: int, belum_disortir: int}>>
     */
    public function rincianBarang(iterable $orderIds): array
    {
        $ids = collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        if ($ids === []) {
            return [];
        }

        $qty = [];
        $tambah = function (Collection $rows, string $kolom) use (&$qty): void {
            foreach ($rows as $row) {
                $barang = $row->barang_id . '|' . $row->barang_varian_id;
                $qty[(int) $row->customer_order_id][$barang] ??= [
                    'barang_id' => $row->barang_id,
                    'barang_varian_id' => $row->barang_varian_id,
                    'order' => 0, 'diterima' => 0, 'dikirim' => 0, 'disortir' => 0,
                ];
                $qty[(int) $row->customer_order_id][$barang][$kolom] += (int) $row->qty;
            }
        };
        $tambah($this->qtyOrder($ids), 'order');
        $tambah($this->qtyDiterima($ids), 'diterima');
        $tambah($this->jumlahSortir($this->barisSortir($ids)
            ->where(fn ($query) => $this->diSuratJalan($query, hanyaDiterima: false))
            ->whereNot(fn ($query) => $this->diSuratJalan($query, hanyaDiterima: true))), 'dikirim');
        $tambah($this->jumlahSortir($this->barisSortir($ids)
            ->whereNot(fn ($query) => $this->diSuratJalan($query, hanyaDiterima: false))), 'disortir');

        $nama = $this->namaBarang(collect($qty)->flatten(1));
        $hasil = [];
        foreach ($qty as $orderId => $barang) {
            $hasil[$orderId] = collect($barang)
                ->filter(fn (array $angka) => $angka['order'] !== $angka['diterima'])
                ->map(function (array $angka) use ($nama) {
                    $kurang = max($angka['order'] - $angka['diterima'], 0);

                    return [
                        'nama' => $nama($angka),
                        'order' => $angka['order'],
                        'diterima' => $angka['diterima'],
                        'kurang' => $kurang,
                        'lebih' => max($angka['diterima'] - $angka['order'], 0),
                        'dikirim' => $angka['dikirim'],
                        'disortir' => $angka['disortir'],
                        'belum_disortir' => max($kurang - $angka['dikirim'] - $angka['disortir'], 0),
                    ];
                })
                ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        }

        return $hasil;
    }

    /**
     * Nama barang beserta variannya: "nama barang (varian)".
     */
    private function namaBarang(Collection $rows): \Closure
    {
        $barang = DB::table('barangs')
            ->whereIn('id', $rows->pluck('barang_id')->filter()->unique()->values()->all())
            ->pluck('nama_barang', 'id');
        $varian = DB::table('barang_varians')
            ->whereIn('id', $rows->pluck('barang_varian_id')->filter()->unique()->values()->all())
            ->pluck('nama_varian', 'id');

        return function (array $row) use ($barang, $varian): string {
            $nama = $barang->get($row['barang_id']) ?: ('Barang #' . $row['barang_id']);
            $namaVarian = $row['barang_varian_id'] ? $varian->get($row['barang_varian_id']) : null;

            return $namaVarian ? $nama . ' (' . $namaVarian . ')' : $nama;
        };
    }

    /**
     * Id semua order selesai yang klop, untuk filter status.
     *
     * @return array<int, int>
     */
    private function semuaOrderKlop(): array
    {
        return $this->semuaOrderKlop ??= array_keys($this->orderKlop(
            DB::table('customer_orders')->whereNull('deleted_at')->whereNotNull('diterima_at')->pluck('id')
        ));
    }

    /**
     * Tambahkan qty satu baris ke barang dan ukurannya di order itu.
     */
    private function tambah(array &$qty, object $row, string $kolom): void
    {
        $barang = $row->barang_id . '|' . $row->barang_varian_id;
        $qty[(int) $row->customer_order_id][$barang] ??= ['order' => 0, 'diterima' => 0];
        $qty[(int) $row->customer_order_id][$barang][$kolom] += (int) $row->qty;
    }

    /**
     * Qty order di level terkecil per order, barang, dan varian.
     */
    private function qtyOrder(array $orderIds): Collection
    {
        // DISTINCT membuat MySQL 5.7 menghitung induk beranak sekali, bukan memindai anak per baris.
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
            ->groupBy('cob.customer_order_id', 'cob.barang_id', 'cob.barang_varian_id')
            ->select('cob.customer_order_id', 'cob.barang_id', 'cob.barang_varian_id')
            ->selectRaw('COALESCE(SUM(cob.qty), 0) as qty')
            ->get();
    }

    /**
     * Qty di level terkecil per order, barang, dan varian dari sorting yang dipakai
     * surat jalan aktif yang sudah diverifikasi dan diterima.
     */
    private function qtyDiterima(array $orderIds): Collection
    {
        return $this->jumlahSortir(
            $this->barisSortir($orderIds)->where(fn ($query) => $this->diSuratJalan($query, hanyaDiterima: true))
        );
    }

    /**
     * Qty sorting di level terkecil per order, barang, dan varian, dari semua sorting
     * aktif order-order ini.
     */
    private function barisSortir(array $orderIds)
    {
        // DISTINCT membuat MySQL 5.7 menghitung induk beranak sekali, bukan memindai anak per baris.
        $indukBeranak = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return DB::table('pengeluaran_barangs as pb')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->leftJoinSub($indukBeranak, 'pb_induk_beranak', 'pb_induk_beranak.parent_id', '=', 'pb.id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('pb_induk_beranak.parent_id');
    }

    private function jumlahSortir($query): Collection
    {
        return $query
            ->groupBy('p.customer_order_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->select('p.customer_order_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->get();
    }

    /**
     * Syarat sorting (alias p) dipakai surat jalan aktif; bila $hanyaDiterima, surat
     * jalannya harus sudah diverifikasi dan diterima.
     */
    private function diSuratJalan($query, bool $hanyaDiterima): void
    {
        $query
            ->whereExists(function ($sub) use ($hanyaDiterima) {
                $sub->selectRaw('1')
                    ->from('surat_jalan_customer_pengeluaran as sjp')
                    ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
                    ->whereColumn('sjp.pengeluaran_id', 'p.id')
                    ->whereNull('sj.deleted_at')
                    ->when($hanyaDiterima, fn ($sj) => $sj->where('sj.is_verifikasi', 1)->where('sj.is_terima', true));
            })
            // Surat jalan lama (sebelum ada pivot) menunjuk satu baris pengeluaran, tanpa id order.
            ->orWhereExists(function ($sub) use ($hanyaDiterima) {
                $sub->selectRaw('1')
                    ->from('surat_jalan_customers as sj_lama')
                    ->join('pengeluaran_barangs as pb_lama', 'pb_lama.id', '=', 'sj_lama.pengeluaran_barang_id')
                    ->whereColumn('pb_lama.pengeluaran_id', 'p.id')
                    ->whereNull('pb_lama.deleted_at')
                    ->whereNull('sj_lama.deleted_at')
                    ->whereNull('sj_lama.customer_order_id')
                    ->when($hanyaDiterima, fn ($sj) => $sj->where('sj_lama.is_verifikasi', 1)->where('sj_lama.is_terima', true));
            });
    }

    /**
     * Order yang masih punya surat jalan aktif yang belum diverifikasi atau belum diterima,
     * baik lewat id order di surat jalan maupun lewat sorting miliknya.
     *
     * @return array<int, true>
     */
    private function orderMasihDikirim(array $orderIds): array
    {
        $belumDiterima = fn ($query, string $sj) => $query
            ->whereNull("{$sj}.deleted_at")
            ->where(fn ($status) => $status
                ->where("{$sj}.is_verifikasi", '<>', 1)
                ->orWhereNull("{$sj}.is_verifikasi")
                ->orWhere("{$sj}.is_terima", '<>', true)
                ->orWhereNull("{$sj}.is_terima"));

        $lewatOrder = $belumDiterima(DB::table('surat_jalan_customers as sj'), 'sj')
            ->whereIn('sj.customer_order_id', $orderIds)
            ->pluck('sj.customer_order_id');
        $lewatPivot = $belumDiterima(
            DB::table('surat_jalan_customer_pengeluaran as sjp')
                ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
                ->join('pengeluarans as p', 'p.id', '=', 'sjp.pengeluaran_id')
                ->whereNull('p.deleted_at'),
            'sj'
        )
            ->whereIn('p.customer_order_id', $orderIds)
            ->pluck('p.customer_order_id');
        $lewatSuratJalanLama = $belumDiterima(
            DB::table('surat_jalan_customers as sj')
                ->join('pengeluaran_barangs as pb', 'pb.id', '=', 'sj.pengeluaran_barang_id')
                ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
                ->whereNull('sj.customer_order_id')
                ->whereNull('pb.deleted_at')
                ->whereNull('p.deleted_at'),
            'sj'
        )
            ->whereIn('p.customer_order_id', $orderIds)
            ->pluck('p.customer_order_id');

        return $lewatOrder->concat($lewatPivot)->concat($lewatSuratJalanLama)
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }
}
