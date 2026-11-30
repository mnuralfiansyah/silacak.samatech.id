<?php

namespace App\Services;

use App\Models\CustomerOrder;
use App\Models\Pengeluaran;
use App\Models\SuratJalanCustomer;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Status sorting order customer untuk daftar surat jalan: berapa qty order,
 * berapa yang sudah disortir (pengeluaran), dan berapa yang sudah jadi surat jalan.
 *
 * Qty dihitung per barang dan ukuran di level terkecil (baris varian bila ada,
 * selain itu baris barang induknya), sama seperti pemeriksaan qty cetak gabungan.
 * Hanya sorting yang sudah diverifikasi yang dihitung, sama seperti hitungan
 * sisa order di form Sorting Barang.
 *
 * - belum   : belum ada barang yang disortir.
 * - sedang  : sudah ada yang disortir, tapi belum sama persis dengan order
 *             (masih kurang, melebihi order, atau ada barang yang tidak ada di order).
 * - selesai : setiap barang order sudah disortir sama persis dengan qty-nya.
 *
 * Kolom dan filter memakai hitungan yang sama (hitung()). Filter menghitung status
 * sekali per order untuk semua surat jalan yang lolos filter lain, lalu menyaring
 * lewat id order. Dengan begitu tidak ada subquery yang diulang untuk setiap baris
 * surat jalan, dan waktunya hanya naik sebanding dengan jumlah data.
 */
class StatusSortingService
{
    public const BELUM = 'belum';

    public const SEDANG = 'sedang';

    public const SELESAI = 'selesai';

    public const LABEL = [
        self::BELUM => 'Belum Klop / Belum Sortir',
        self::SEDANG => 'Belum Klop / Sedang Sortir',
        self::SELESAI => 'Barang Klop / Selesai Sortir',
    ];

    private const BADGE = [
        self::BELUM => 'badge-danger',
        self::SEDANG => 'bg-orange',
        self::SELESAI => 'badge-success',
    ];

    /** Jumlah order per putaran hitung, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 500;

    /**
     * Ringkasan status sorting per order untuk kolom Status Sorting.
     *
     * @return Collection<int, array<string, mixed>> kunci: id order
     */
    public function ringkasan(iterable $orderIds): Collection
    {
        return $this->hitungPerOrder($orderIds, true);
    }

    /**
     * Rincian untuk pop-up: angka utama, rincian per barang, dan riwayat sorting order.
     */
    public function detail(
        CustomerOrder $order,
        ?SuratJalanCustomer $dibukaDari = null,
        bool $tautanOrder = false,
        bool $tautanSorting = false
    ): array {
        $ids = [(int) $order->id];
        // Urutan baris seperti di order: barang induk, lalu variannya.
        $baris = $this->barisOrder($ids)
            ->sortBy(fn ($line) => sprintf('%012d-%012d', $line->parent_id ?? $line->id, $line->id))
            ->values();
        $sortir = $this->sortir($ids, true);
        $ringkasan = $this->hitung($baris, $sortir);
        $nama = $this->namaBarang($baris->concat($sortir));

        $idBaris = $baris->pluck('id')->map(fn ($id) => (int) $id)->flip();
        $sortirPerBaris = $sortir->groupBy(fn ($row) => (int) $row->customer_order_barang_id);

        $items = $baris->map(function ($line) use ($sortirPerBaris, $nama) {
            $rows = $sortirPerBaris->get((int) $line->id, collect());
            $qtyOrder = (int) ($line->qty ?? 0);
            $qtySortir = (int) $rows->sum('qty');

            return [
                'nama' => $nama($line),
                'order' => $qtyOrder,
                'sortir' => $qtySortir,
                'sj' => (int) $rows->sum('qty_sj'),
                'kurang' => max($qtyOrder - $qtySortir, 0),
                'lebih' => max($qtySortir - $qtyOrder, 0),
                'di_order' => true,
            ];
        });

        // Barang yang disortir tapi tidak ada di order ini: seluruh qty-nya dianggap lebih.
        $asing = $sortir
            ->reject(fn ($row) => $row->customer_order_barang_id !== null && $idBaris->has((int) $row->customer_order_barang_id))
            ->filter(fn ($row) => $row->qty > 0)
            ->groupBy(fn ($row) => $nama($row))
            ->map(fn (Collection $rows, string $label) => [
                'nama' => $label,
                'order' => 0,
                'sortir' => (int) $rows->sum('qty'),
                'sj' => (int) $rows->sum('qty_sj'),
                'kurang' => 0,
                'lebih' => (int) $rows->sum('qty'),
                'di_order' => false,
            ])
            ->values();

        $sortings = $this->riwayatSorting($order, $dibukaDari, $tautanSorting);

        return [
            'order' => [
                'nomor' => $order->nomor,
                'sekolah' => $order->nama_customer ?: optional($order->customer)->nama_customer,
                'url' => $tautanOrder ? route('customer_orders.show', $order->id) : null,
            ],
            'dibuka_dari' => $dibukaDari?->nomor_surat_jalan,
            'status' => $ringkasan['status'],
            'label' => $ringkasan['label'],
            'badge' => $ringkasan['badge'],
            'total' => [
                'order' => $ringkasan['order'],
                'sortir' => $ringkasan['sortir'],
                'sj' => $ringkasan['sj'],
                'kurang' => $ringkasan['kurang'],
                'lebih' => $ringkasan['lebih'],
                'barang' => $ringkasan['barang'],
                'barang_kurang' => $ringkasan['barang_kurang'],
                'jumlah_sj' => $sortings
                    ->where('is_verified', true)
                    ->flatMap(fn (array $sorting) => array_column($sorting['surat_jalans'], 'nomor'))
                    ->unique()
                    ->count(),
            ],
            'items' => $items->concat($asing)->values()->all(),
            'sortings' => $sortings->all(),
        ];
    }

    /**
     * Saring query surat jalan berdasarkan status sorting ordernya. Status dihitung
     * sekali per order dari surat jalan yang lolos filter lain, lalu query disaring
     * lewat id order, jadi paginasi tetap benar. Surat jalan tanpa order tidak pernah ikut.
     */
    public function saring($query, string $status, string $kolomOrder = 'surat_jalan_customers.customer_order_id'): void
    {
        if (! array_key_exists($status, self::LABEL)) {
            return;
        }

        $calon = (clone $query)->toBase()
            ->select($kolomOrder)
            ->whereNotNull($kolomOrder)
            ->distinct()
            ->pluck($kolomOrder);
        $orderIds = $this->hitungPerOrder($calon, false)
            ->filter(fn (array $ringkasan) => $ringkasan['status'] === $status)
            ->keys()
            ->all();

        $query->whereIn($kolomOrder, $orderIds);
    }

    /**
     * Ringkasan per order, dihitung per putaran supaya daftar id di kueri tetap pendek.
     * Qty yang sudah jadi surat jalan hanya dihitung bila diminta (tidak perlu untuk filter).
     */
    private function hitungPerOrder(iterable $orderIds, bool $denganSuratJalan): Collection
    {
        $hasil = collect();
        $ids = collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();

        foreach ($ids->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $putaran = $putaran->values()->all();
            $baris = $this->barisOrder($putaran)->groupBy('customer_order_id');
            $sortir = $this->sortir($putaran, $denganSuratJalan)->groupBy('customer_order_id');

            foreach ($putaran as $id) {
                $hasil->put($id, $this->hitung($baris->get($id, collect()), $sortir->get($id, collect())));
            }
        }

        return $hasil;
    }

    /**
     * Hitung status satu order dari baris order terkecil dan qty sorting per baris order.
     */
    private function hitung(Collection $baris, Collection $sortir): array
    {
        $qtyOrder = $baris->mapWithKeys(fn ($line) => [(int) $line->id => (int) ($line->qty ?? 0)]);
        $disortir = [];
        $asing = 0;
        $sj = 0;
        foreach ($sortir as $row) {
            $id = $row->customer_order_barang_id === null ? null : (int) $row->customer_order_barang_id;
            if ($id !== null && $qtyOrder->has($id)) {
                $disortir[$id] = ($disortir[$id] ?? 0) + $row->qty;
                $sj += $row->qty_sj;
            } elseif ($row->qty > 0) {
                $asing += $row->qty;
                $sj += $row->qty_sj;
            }
        }

        $kurang = 0;
        $lebih = $asing;
        $barangKurang = 0;
        foreach ($qtyOrder as $id => $qty) {
            $selisih = $qty - ($disortir[$id] ?? 0);
            if ($selisih > 0) {
                $kurang += $selisih;
                $barangKurang++;
            } else {
                $lebih -= $selisih;
            }
        }
        $totalSortir = array_sum($disortir) + $asing;

        if ($totalSortir <= 0) {
            $status = self::BELUM;
        } elseif ($qtyOrder->isNotEmpty() && $kurang === 0 && $lebih === 0) {
            $status = self::SELESAI;
        } else {
            $status = self::SEDANG;
        }

        return [
            'status' => $status,
            'label' => self::LABEL[$status],
            'badge' => self::BADGE[$status],
            'order' => (int) $qtyOrder->sum(),
            'sortir' => $totalSortir,
            'sj' => $sj,
            'kurang' => $kurang,
            'lebih' => $lebih,
            'barang' => $qtyOrder->count(),
            'barang_kurang' => $barangKurang,
        ];
    }

    /**
     * Baris order level terkecil: baris varian bila ada, selain itu baris barang induknya.
     */
    private function barisOrder(array $orderIds): Collection
    {
        return DB::table('customer_order_barangs as cob')
            ->whereIn('cob.customer_order_id', $orderIds)
            ->whereNull('cob.deleted_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('customer_order_barangs as cob_anak')
                    ->whereColumn('cob_anak.parent_id', 'cob.id')
                    ->whereNull('cob_anak.deleted_at');
            })
            ->get(['cob.id', 'cob.parent_id', 'cob.customer_order_id', 'cob.barang_id', 'cob.barang_varian_id', 'cob.qty']);
    }

    /**
     * Qty sorting terverifikasi di level terkecil per order dan baris order, beserta
     * qty yang sudah masuk surat jalan aktif (qty_sj, 0 bila tidak diminta).
     */
    private function sortir(array $orderIds, bool $denganSuratJalan): Collection
    {
        $rows = DB::table('pengeluaran_barangs as pb')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->where('p.is_verified', true)
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('pengeluaran_barangs as pb_anak')
                    ->whereColumn('pb_anak.parent_id', 'pb.id')
                    ->whereNull('pb_anak.deleted_at');
            })
            ->groupBy('p.customer_order_id', 'pb.pengeluaran_id', 'pb.customer_order_barang_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->select('p.customer_order_id', 'pb.pengeluaran_id', 'pb.customer_order_barang_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->get();

        $diSuratJalan = $denganSuratJalan
            ? $this->pengeluaranDiSuratJalan($rows->pluck('pengeluaran_id')->unique()->values()->all())
            : [];

        return $rows
            ->groupBy(fn ($row) => implode('|', [$row->customer_order_id, $row->customer_order_barang_id, $row->barang_id, $row->barang_varian_id]))
            ->map(function (Collection $kelompok) use ($diSuratJalan) {
                $row = $kelompok->first();

                return (object) [
                    'customer_order_id' => (int) $row->customer_order_id,
                    'customer_order_barang_id' => $row->customer_order_barang_id === null ? null : (int) $row->customer_order_barang_id,
                    'barang_id' => $row->barang_id,
                    'barang_varian_id' => $row->barang_varian_id,
                    'qty' => (int) $kelompok->sum('qty'),
                    'qty_sj' => (int) $kelompok->filter(fn ($item) => isset($diSuratJalan[(int) $item->pengeluaran_id]))->sum('qty'),
                ];
            })
            ->values();
    }

    /**
     * Id sorting yang sudah dipakai surat jalan aktif.
     *
     * @return array<int, true>
     */
    private function pengeluaranDiSuratJalan(array $pengeluaranIds): array
    {
        if ($pengeluaranIds === []) {
            return [];
        }

        $lewatPivot = DB::table('surat_jalan_customer_pengeluaran as sjp')
            ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
            ->whereNull('sj.deleted_at')
            ->whereIn('sjp.pengeluaran_id', $pengeluaranIds)
            ->distinct()
            ->pluck('sjp.pengeluaran_id');
        // Surat jalan lama (sebelum ada pivot) menunjuk satu baris pengeluaran, tanpa id order.
        $lewatSuratJalanLama = DB::table('surat_jalan_customers as sj')
            ->join('pengeluaran_barangs as pb', 'pb.id', '=', 'sj.pengeluaran_barang_id')
            ->whereNull('sj.deleted_at')
            ->whereNull('sj.customer_order_id')
            ->whereNull('pb.deleted_at')
            ->whereIn('pb.pengeluaran_id', $pengeluaranIds)
            ->distinct()
            ->pluck('pb.pengeluaran_id');

        return $lewatPivot->concat($lewatSuratJalanLama)->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /**
     * Semua sorting order ini (termasuk yang belum diverifikasi) beserta surat jalan yang memakainya.
     */
    private function riwayatSorting(CustomerOrder $order, ?SuratJalanCustomer $dibukaDari, bool $tautanSorting): Collection
    {
        $pengeluarans = Pengeluaran::query()
            ->where('customer_order_id', $order->id)
            ->with(['barangs:id,pengeluaran_id,parent_id,qty', 'suratJalanCustomers'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $barisSorting = $pengeluarans->flatMap(fn (Pengeluaran $pengeluaran) => $pengeluaran->barangs);
        $pengeluaranPerBaris = $barisSorting->pluck('pengeluaran_id', 'id');
        $suratJalanLama = $barisSorting->isEmpty()
            ? collect()
            : SuratJalanCustomer::query()
                ->whereNull('customer_order_id')
                ->whereIn('pengeluaran_barang_id', $barisSorting->pluck('id')->all())
                ->get()
                ->groupBy(fn (SuratJalanCustomer $sj) => (int) $pengeluaranPerBaris->get($sj->pengeluaran_barang_id));

        return $pengeluarans->map(function (Pengeluaran $pengeluaran) use ($suratJalanLama, $dibukaDari, $tautanSorting) {
            $punyaAnak = $pengeluaran->barangs->whereNotNull('parent_id')->pluck('parent_id')->map(fn ($id) => (int) $id)->unique();
            $suratJalans = $pengeluaran->suratJalanCustomers
                ->concat($suratJalanLama->get((int) $pengeluaran->id, collect()))
                ->unique('id')
                ->values();

            return [
                'nomor' => $pengeluaran->nomor,
                'tanggal_text' => optional($pengeluaran->tanggal)->format('d/m/Y'),
                'jumlah_koli' => (int) ($pengeluaran->jumlah_koli ?? 0),
                'qty' => (int) $pengeluaran->barangs->reject(fn ($item) => $punyaAnak->contains((int) $item->id))->sum('qty'),
                'is_verified' => (bool) $pengeluaran->is_verified,
                'url' => $tautanSorting ? route('pengeluaran_barangs.show', $pengeluaran->id) : null,
                'surat_jalans' => $suratJalans->map(fn (SuratJalanCustomer $sj) => [
                    'nomor' => $sj->nomor_surat_jalan,
                    'status_label' => $this->statusKirim($sj),
                    'ini' => $dibukaDari !== null && (int) $sj->id === (int) $dibukaDari->id,
                    'url' => route('surat_jalan_customers.show', $sj->id),
                ])->all(),
            ];
        })->values();
    }

    /**
     * Nama barang seperti di pemeriksaan qty cetak gabungan: "nama barang (varian)".
     */
    private function namaBarang(Collection $rows): Closure
    {
        $barang = DB::table('barangs')
            ->whereIn('id', $rows->pluck('barang_id')->filter()->unique()->values()->all())
            ->pluck('nama_barang', 'id');
        $varian = DB::table('barang_varians')
            ->whereIn('id', $rows->pluck('barang_varian_id')->filter()->unique()->values()->all())
            ->pluck('nama_varian', 'id');

        return function ($row) use ($barang, $varian): string {
            $nama = $barang->get($row->barang_id) ?: ('Barang #' . $row->barang_id);
            $namaVarian = $row->barang_varian_id ? $varian->get($row->barang_varian_id) : null;

            return $namaVarian ? $nama . ' (' . $namaVarian . ')' : $nama;
        };
    }

    private function statusKirim(SuratJalanCustomer $sj): string
    {
        if ($sj->is_terima) {
            return 'Selesai';
        }

        return $sj->status_pengiriman === 'verified' ? 'Proses Pengiriman' : 'Belum diverifikasi';
    }
}
