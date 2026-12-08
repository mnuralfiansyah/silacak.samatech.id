<?php

namespace App\Services;

use App\Support\KelompokBarang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan Progres per sekolah: berapa qty yang dipesan (order), yang sudah disortir
 * (Sorting Barang / pengeluaran), dan yang sudah dibuatkan surat jalan customer,
 * dipisah per kelompok barang Seragam, Aksesoris, Tas, dan Sepatu, ditambah Total. Proyek
 * selain seragam sekolah (misalnya meja dan kursi) hanya melihat kelompok kategorinya
 * sendiri; aturannya di App\Support\KelompokBarang.
 *
 * Status verifikasi diabaikan: order, sorting, dan surat jalan yang belum diverifikasi
 * tetap dihitung. Yang tidak ikut hanya data yang sudah dihapus.
 *
 * Qty dihitung di level terkecil (baris varian bila ada, selain itu baris barang
 * induknya) supaya baris induk tidak terhitung dua kali. Qty surat jalan adalah qty
 * sorting yang sorting-nya sudah dipakai surat jalan aktif.
 *
 * Warna setiap kelompok:
 * - putih  : order, sorting, dan surat jalan sudah sama untuk setiap barang dan
 *            ukurannya, termasuk kelompok yang tidak dipesan sama sekali.
 * - merah  : belum ada yang disortir maupun dibuatkan surat jalan.
 * - kuning : sisanya, yaitu sudah mulai disortir tapi masih ada selisih. Jumlah yang
 *            sama tapi ukurannya tertukar tetap kuning dan ditandai "tertukar".
 */
class LaporanProgresService
{
    public const SERAGAM = 'seragam';

    public const AKSESORIS = 'aksesoris';

    public const TAS = 'tas';

    public const SEPATU = 'sepatu';

    public const TOTAL = 'total';

    /** Kelompok kolom laporan proyek seragam sekolah, urut seperti di tabel. */
    public const KELOMPOK = [
        self::SERAGAM => 'Seragam',
        self::AKSESORIS => 'Aksesoris',
        self::TAS => 'Tas',
        self::SEPATU => 'Sepatu',
        self::TOTAL => 'Total',
    ];

    public const MERAH = 'merah';

    public const KUNING = 'kuning';

    public const PUTIH = 'putih';

    public const WARNA = [
        self::MERAH => 'Merah',
        self::KUNING => 'Kuning',
        self::PUTIH => 'Putih',
    ];

    /**
     * Kelompok barang menurut nama kategori di master Kategori Barang. Kategori lain
     * (dasi, topi, jilbab, sabuk, kaos kaki, peci, atau kategori baru) masuk Aksesoris.
     * Kategori pakaian dari IsiKategoriBarangSeeder (nasional, olahraga, batik, rompi)
     * termasuk Seragam.
     */
    private const KELOMPOK_KATEGORI = [
        'baju' => self::SERAGAM,
        'celana' => self::SERAGAM,
        'baju seragam' => self::SERAGAM,
        'celana seragam' => self::SERAGAM,
        'rok' => self::SERAGAM,
        'baju nasional' => self::SERAGAM,
        'celana nasional' => self::SERAGAM,
        'baju olahraga' => self::SERAGAM,
        'celana olahraga' => self::SERAGAM,
        'batik' => self::SERAGAM,
        'batik pria' => self::SERAGAM,
        'batik wanita' => self::SERAGAM,
        'rompi' => self::SERAGAM,
        'gamis' => self::SERAGAM,
        'tas' => self::TAS,
        'tas sekolah' => self::TAS,
        'tas spunbond' => self::TAS,
        'sepatu' => self::SEPATU,
    ];

    /** Jumlah order per putaran hitung, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 500;

    /**
     * Kelompok laporan dari kategori barang yang dipesan. Berikan semua order proyek (tanpa
     * filter kota atau nama sekolah), supaya kolomnya sama di setiap filter.
     *
     * @param  Builder|QueryBuilder|iterable<int>  $orderIds
     */
    public function kelompok(Builder|QueryBuilder|iterable $orderIds): KelompokBarang
    {
        $tetap = [];
        foreach (array_diff_key(self::KELOMPOK, [self::TOTAL => true]) as $kunci => $judul) {
            $tetap[$kunci] = ['judul' => $judul, 'ikon' => ''];
        }

        return new KelompokBarang($tetap, self::KELOMPOK_KATEGORI, self::AKSESORIS, KelompokBarang::kategoriOrder($orderIds));
    }

    /**
     * Kolom laporan: kelompok barang ditambah Total.
     *
     * @return array<string, string> kunci => judul
     */
    public function daftarKelompok(KelompokBarang $kelompok): array
    {
        return array_map(fn (array $data) => $data['judul'], $kelompok->daftar()) + [self::TOTAL => self::KELOMPOK[self::TOTAL]];
    }

    /**
     * Satu baris per sekolah, urut nama sekolah. Order sekolah yang sama dijumlahkan.
     * Tanpa $kelompok, kelompok dihitung dari order-order ini.
     *
     * @return Collection<int, array{sekolah: string, kota: ?string, kelompok: array<string, array<string, mixed>>}>
     */
    public function rekap(iterable $orderIds, ?KelompokBarang $kelompok = null): Collection
    {
        $kelompok ??= $this->kelompok($orderIds);
        $sekolah = [];
        $qty = [];
        $ids = collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();

        foreach ($ids->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $putaran = $putaran->values()->all();

            // Order dikelompokkan per sekolah; order tanpa sekolah berdiri sendiri.
            $kunci = [];
            foreach ($this->sekolahOrder($putaran) as $order) {
                $kunci[(int) $order->id] = $order->customer_id ? 'sekolah-' . $order->customer_id : 'order-' . $order->id;
                $sekolah[$kunci[(int) $order->id]] ??= [
                    'sekolah' => $order->nama_sekolah ?: ($order->nama_customer ?: '-'),
                    'kota' => $order->nama_kota,
                ];
            }

            foreach ($this->barisOrder($putaran) as $row) {
                $this->tambah($qty, $kunci[(int) $row->customer_order_id] ?? null, $row, 'order');
            }

            $diSuratJalan = $this->pengeluaranDiSuratJalan($putaran);
            foreach ($this->barisSorting($putaran) as $row) {
                $kunciSekolah = $kunci[(int) $row->customer_order_id] ?? null;
                $this->tambah($qty, $kunciSekolah, $row, 'sorting');
                if (isset($diSuratJalan[(int) $row->pengeluaran_id])) {
                    $this->tambah($qty, $kunciSekolah, $row, 'sj');
                }
            }
        }

        $kelompokBarang = $this->kelompokBarang(
            collect($qty)->flatten(1)->pluck('barang_id')->unique()->values()->all(),
            $kelompok
        );
        // Dibaca setelah semua barang dipetakan: kategori yang hanya ada di sorting ikut jadi kolom.
        $daftar = $this->daftarKelompok($kelompok);

        return collect($sekolah)
            ->map(fn (array $data, string $kunciSekolah) => $data + [
                'kelompok' => $this->ringkas($qty[$kunciSekolah] ?? [], $kelompokBarang, $daftar),
            ])
            ->sortBy(fn (array $row) => $this->kunciUrut($row['sekolah']), SORT_STRING)
            ->values();
    }

    /**
     * Filter warna dari query string (warna[kelompok]=merah|kuning|putih). Kelompok atau
     * warna yang tidak dikenal diabaikan.
     *
     * @param  array<string, string>|null  $daftar  kolom laporan (daftarKelompok); null = kelompok proyek seragam
     * @return array<string, string> kelompok => warna
     */
    public function bacaFilter(mixed $input, ?array $daftar = null): array
    {
        if (! is_array($input)) {
            return [];
        }

        return collect($input)
            ->only(array_keys($daftar ?? self::KELOMPOK))
            ->filter(fn ($warna) => is_string($warna) && array_key_exists($warna, self::WARNA))
            ->all();
    }

    /**
     * Sekolah yang warnanya cocok dengan semua filter.
     *
     * @param  array<string, string>  $filter  kelompok => warna
     */
    public function saring(Collection $baris, array $filter): Collection
    {
        return $baris
            ->filter(function (array $row) use ($filter) {
                foreach ($filter as $kelompok => $warna) {
                    if ($row['kelompok'][$kelompok]['warna'] !== $warna) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    /**
     * Jumlah sekolah per warna di setiap kelompok, untuk angka di tombol filter. Angka
     * satu kelompok dihitung dari sekolah yang lolos filter kelompok lain, jadi sama
     * dengan jumlah baris yang tampil bila tombol itu ditekan.
     *
     * @param  array<string, string>  $filter  kelompok => warna
     * @param  array<string, string>|null  $daftar  kolom laporan (daftarKelompok); null = kelompok proyek seragam
     * @return array<string, array<string, int>> kelompok => ['semua' => n, 'merah' => n, ...]
     */
    public function jumlahPerWarna(Collection $baris, array $filter, ?array $daftar = null): array
    {
        $hasil = [];
        foreach (array_keys($daftar ?? self::KELOMPOK) as $kelompok) {
            $calon = $this->saring($baris, array_diff_key($filter, [$kelompok => true]));
            $hasil[$kelompok] = ['semua' => $calon->count()];
            foreach (array_keys(self::WARNA) as $warna) {
                $hasil[$kelompok][$warna] = $calon->where('kelompok.' . $kelompok . '.warna', $warna)->count();
            }
        }

        return $hasil;
    }

    /**
     * Angka dan warna tiap kelompok untuk satu sekolah, dari qty per barang dan ukurannya.
     */
    private function ringkas(array $qtyBarang, array $kelompokBarang, array $daftar): array
    {
        $hasil = array_map(fn () => ['order' => 0, 'sorting' => 0, 'sj' => 0, 'klop' => true], $daftar);

        foreach ($qtyBarang as $barang) {
            $klop = $barang['order'] === $barang['sorting'] && $barang['sorting'] === $barang['sj'];
            foreach ([$kelompokBarang[$barang['barang_id']], self::TOTAL] as $kelompok) {
                $hasil[$kelompok]['order'] += $barang['order'];
                $hasil[$kelompok]['sorting'] += $barang['sorting'];
                $hasil[$kelompok]['sj'] += $barang['sj'];
                $hasil[$kelompok]['klop'] = $hasil[$kelompok]['klop'] && $klop;
            }
        }

        return array_map(fn (array $angka) => [
            'order' => $angka['order'],
            'sorting' => $angka['sorting'],
            'sj' => $angka['sj'],
            'warna' => $this->warna($angka['sorting'], $angka['sj'], $angka['klop']),
            // Jumlahnya sudah sama, tapi ada barang atau ukuran yang tidak sesuai order.
            'tertukar' => ! $angka['klop'] && $angka['order'] === $angka['sorting'] && $angka['sorting'] === $angka['sj'],
        ], $hasil);
    }

    /**
     * $barangKlop: order, sorting, dan surat jalan setiap barang dan ukurannya sudah sama.
     */
    private function warna(int $sorting, int $sj, bool $barangKlop): string
    {
        if ($barangKlop) {
            return self::PUTIH;
        }

        return $sorting === 0 && $sj === 0 ? self::MERAH : self::KUNING;
    }

    /**
     * Kunci urut nama sekolah: abjad biasa tanpa membedakan huruf besar-kecil, tapi
     * angka diurut sebagai angka (Negeri 2 sebelum Negeri 10).
     */
    private function kunciUrut(string $nama): string
    {
        return preg_replace_callback('/\d+/', fn (array $angka) => str_pad($angka[0], 10, '0', STR_PAD_LEFT), mb_strtolower($nama));
    }

    /**
     * Tambahkan qty satu baris ke barang dan ukurannya di sekolah itu.
     */
    private function tambah(array &$qty, ?string $kunciSekolah, object $row, string $kolom): void
    {
        if ($kunciSekolah === null) {
            return;
        }

        $barang = $row->barang_id . '|' . $row->barang_varian_id;
        $qty[$kunciSekolah][$barang] ??= ['barang_id' => (int) $row->barang_id, 'order' => 0, 'sorting' => 0, 'sj' => 0];
        $qty[$kunciSekolah][$barang][$kolom] += (int) $row->qty;
    }

    /**
     * Sekolah dan kabupaten/kota setiap order yang masih aktif.
     */
    private function sekolahOrder(array $orderIds): Collection
    {
        return DB::table('customer_orders as co')
            ->leftJoin('customers as c', 'c.id', '=', 'co.customer_id')
            ->leftJoin('kotas as k', 'k.id', '=', 'c.kota_id')
            ->whereIn('co.id', $orderIds)
            ->whereNull('co.deleted_at')
            ->get(['co.id', 'co.customer_id', 'co.nama_customer', 'c.nama_customer as nama_sekolah', 'k.nama_kota']);
    }

    /**
     * Qty order di level terkecil per order, barang, dan varian.
     */
    private function barisOrder(array $orderIds): Collection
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
     * Qty sorting di level terkecil per order, sorting, barang, dan varian, termasuk
     * sorting yang belum diverifikasi.
     */
    private function barisSorting(array $orderIds): Collection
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
            ->whereNull('pb_induk_beranak.parent_id')
            ->groupBy('p.customer_order_id', 'pb.pengeluaran_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->select('p.customer_order_id', 'pb.pengeluaran_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->get();
    }

    /**
     * Id sorting milik order-order ini yang sudah dipakai surat jalan aktif, apa pun
     * status verifikasi surat jalannya.
     *
     * @return array<int, true>
     */
    private function pengeluaranDiSuratJalan(array $orderIds): array
    {
        $lewatPivot = DB::table('surat_jalan_customer_pengeluaran as sjp')
            ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
            ->join('pengeluarans as p', 'p.id', '=', 'sjp.pengeluaran_id')
            ->whereNull('sj.deleted_at')
            ->whereIn('p.customer_order_id', $orderIds)
            ->distinct()
            ->pluck('sjp.pengeluaran_id');
        // Surat jalan lama (sebelum ada pivot) menunjuk satu baris pengeluaran, tanpa id order.
        $lewatSuratJalanLama = DB::table('surat_jalan_customers as sj')
            ->join('pengeluaran_barangs as pb', 'pb.id', '=', 'sj.pengeluaran_barang_id')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->whereNull('sj.deleted_at')
            ->whereNull('sj.customer_order_id')
            ->whereNull('pb.deleted_at')
            ->whereIn('p.customer_order_id', $orderIds)
            ->distinct()
            ->pluck('pb.pengeluaran_id');

        return $lewatPivot->concat($lewatSuratJalanLama)->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /**
     * Kelompok laporan untuk setiap barang, dari nama kategorinya. Barang yang tidak ditemukan
     * dianggap tanpa kategori.
     *
     * @return array<int, string> id barang => kelompok
     */
    private function kelompokBarang(array $barangIds, KelompokBarang $kelompok): array
    {
        if ($barangIds === []) {
            return [];
        }

        $kategori = DB::table('barangs as b')
            ->leftJoin('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
            ->whereIn('b.id', $barangIds)
            ->pluck('k.nama_kategori_barang', 'b.id');

        $hasil = [];
        foreach ($barangIds as $id) {
            $hasil[$id] = $kelompok->kunci($kategori->get($id));
        }

        return $hasil;
    }
}
