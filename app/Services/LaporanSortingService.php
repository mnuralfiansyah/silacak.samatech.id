<?php

namespace App\Services;

use App\Support\KelompokBarang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan Sorting (submenu Kategori Barang dan Sekolah) dan panel Progres Sorting di
 * Dashboard. Semua angka sorting di tempat-tempat itu dihitung di sini, jadi selalu sama.
 *
 * Aturan hitung sama dengan Laporan Progres:
 * - qty di level terkecil (baris varian bila ada, selain itu baris induknya);
 * - sorting yang belum diverifikasi tetap dihitung, data yang dihapus tidak;
 * - sisa dihitung per barang dan ukuran, jadi kelebihan ukuran M tidak menutupi
 *   kekurangan ukuran L;
 * - "sudah disortir" = qty sorting yang sesuai order (order dikurangi sisa).
 *
 * Paket proyek seragam sekolah mengikuti BAST (Seragam Nasional beserta Atribut, Tas
 * Sekolah, Sepatu), ditambah Alat Tulis supaya tidak ada barang yang tercecer. Proyek lain
 * (misalnya meja dan kursi) hanya melihat kelompok kategorinya sendiri; aturannya di
 * App\Support\KelompokBarang.
 */
class LaporanSortingService
{
    /** Paket BAST proyek seragam sekolah, urut seperti di laporan. */
    public const PAKET = [
        'seragam' => 'Seragam & Atribut',
        'tas' => 'Tas',
        'sepatu' => 'Sepatu',
        'alat_tulis' => 'Alat Tulis',
    ];

    public const IKON = [
        'seragam' => 'fas fa-tshirt',
        'tas' => 'fas fa-briefcase',
        'sepatu' => 'fas fa-shoe-prints',
        'alat_tulis' => 'fas fa-pencil-alt',
    ];

    /** Di proyek seragam, kategori lain (pakaian dan atribut, termasuk kategori baru) masuk Seragam & Atribut. */
    private const PAKET_KATEGORI = [
        'tas' => 'tas',
        'tas sekolah' => 'tas',
        'tas spunbond' => 'tas',
        'sepatu' => 'sepatu',
        'alat tulis' => 'alat_tulis',
        'alat tulis sekolah' => 'alat_tulis',
    ];

    public const TANPA_KATEGORI = KelompokBarang::TANPA_KATEGORI;

    public const LENGKAP = 'lengkap';

    public const SEBAGIAN = 'sebagian';

    public const BELUM = 'belum';

    public const TIDAK = 'tidak';

    public const STATUS = [
        self::LENGKAP => 'Lengkap',
        self::SEBAGIAN => 'Sebagian',
        self::BELUM => 'Belum',
        self::TIDAK => 'Tidak memesan',
    ];

    /** Jumlah order per putaran hitung, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 500;

    /** Paket BAST satu kategori di proyek seragam (dipakai juga untuk urutan rincian BAST). */
    public static function paketKategori(?string $kategori): string
    {
        return self::PAKET_KATEGORI[mb_strtolower(trim((string) $kategori))] ?? 'seragam';
    }

    /**
     * Kelompok laporan untuk order-order ini, dari kategori barang yang dipesan. Berikan semua
     * order proyek (tanpa filter kota atau nama sekolah), supaya kelompoknya sama di setiap filter.
     */
    public function kelompok(Builder $orders): KelompokBarang
    {
        return self::kelompokDari(KelompokBarang::kategoriOrder((clone $orders)->select('customer_orders.id')));
    }

    /** @param  iterable<?string>  $namaKategori */
    public static function kelompokDari(iterable $namaKategori): KelompokBarang
    {
        $tetap = [];
        foreach (self::PAKET as $kunci => $judul) {
            $tetap[$kunci] = ['judul' => $judul, 'ikon' => self::IKON[$kunci]];
        }

        return new KelompokBarang($tetap, self::PAKET_KATEGORI, 'seragam', $namaKategori);
    }

    /**
     * Persen satu angka di belakang koma, seperti kartu status: 0% dan 100% hanya bila
     * tepat, supaya sisa yang sedikit tidak terbulatkan jadi 0% atau 100%.
     */
    public static function teksPersen(int $bagian, int $total): string
    {
        if ($bagian <= 0 || $total <= 0) {
            return '0';
        }
        if ($bagian >= $total) {
            return '100';
        }
        $nilai = $bagian / $total * 100;
        if ($nilai < 0.1) {
            return '<0,1';
        }
        if ($nilai > 99.9) {
            return '>99,9';
        }

        return number_format($nilai, 1, ',', '.');
    }

    /** Lebar batang progres dalam persen, paling besar 100. */
    public static function lebar(int $bagian, int $total): float
    {
        return $total > 0 ? min(max($bagian, 0) / $total * 100, 100) : 0;
    }

    /**
     * Satu baris per sekolah (order sekolah yang sama dijumlahkan), urut nama sekolah
     * dengan angka diurut sebagai angka. Setiap baris memuat angka dan status per paket
     * (kelompok), per kategori, dan total. Tanpa $kelompok, kelompok dihitung dari $orders.
     *
     * @return Collection<int, array{sekolah: string, kota: ?string, siswa: int, paket: array, kategori: array, total: array}>
     */
    public function perSekolah(Builder $orders, ?KelompokBarang $kelompok = null): Collection
    {
        $kelompok ??= $this->kelompok($orders);
        $orderIds = (clone $orders)->pluck('customer_orders.id')->map(fn ($id) => (int) $id)->unique()->values();
        $sekolah = [];
        $qty = [];

        foreach ($orderIds->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $putaran = $putaran->values()->all();
            $kunciOrder = [];
            foreach (DB::table('customer_orders as co')
                ->leftJoin('customers as c', 'c.id', '=', 'co.customer_id')
                ->leftJoin('kotas as k', 'k.id', '=', 'c.kota_id')
                ->whereIn('co.id', $putaran)
                ->whereNull('co.deleted_at')
                ->orderBy('co.id')
                ->get(['co.id', 'co.customer_id', 'co.nama_customer', 'co.jumlah_siswa', 'c.nama_customer as nama_sekolah', 'k.nama_kota']) as $order) {
                $kunci = $order->customer_id ? 'sekolah-' . $order->customer_id : 'order-' . $order->id;
                $kunciOrder[(int) $order->id] = $kunci;
                $sekolah[$kunci] ??= [
                    'sekolah' => $order->nama_sekolah ?: ($order->nama_customer ?: '-'),
                    'kota' => $order->nama_kota,
                    'siswa' => 0,
                ];
                $sekolah[$kunci]['siswa'] += (int) $order->jumlah_siswa;
            }

            foreach (['order' => $this->barisOrder($putaran), 'sorting' => $this->barisSorting($putaran)] as $kolom => $rows) {
                foreach ($rows as $row) {
                    $kunci = $kunciOrder[(int) $row->customer_order_id] ?? null;
                    if ($kunci === null) {
                        continue;
                    }
                    $barang = $row->barang_id . '|' . $row->barang_varian_id;
                    $qty[$kunci][$barang] ??= ['kategori' => $row->kategori ?? self::TANPA_KATEGORI, 'order' => 0, 'sorting' => 0];
                    $qty[$kunci][$barang][$kolom] += (int) $row->qty;
                }
            }
        }

        // Kategori yang hanya ada di sorting didaftarkan dulu, supaya semua baris punya kelompok yang sama.
        foreach ($qty as $barangSekolah) {
            foreach ($barangSekolah as $barang) {
                $kelompok->kunci($barang['kategori']);
            }
        }
        $kunciKelompok = array_keys($kelompok->daftar());

        $baris = [];
        foreach ($sekolah as $kunci => $data) {
            $paket = array_fill_keys($kunciKelompok, self::kosong());
            $kategori = [];
            $total = self::kosong();
            foreach ($qty[$kunci] ?? [] as $barang) {
                $sudah = min($barang['order'], $barang['sorting']);
                $angka = [
                    'order' => $barang['order'],
                    'sorting' => $barang['sorting'],
                    'sudah' => $sudah,
                    'sisa' => $barang['order'] - $sudah,
                    'lebih' => max($barang['sorting'] - $barang['order'], 0),
                ];
                $kunciPaket = $kelompok->kunci($barang['kategori']);
                $kategori[$barang['kategori']] ??= self::kosong() + ['paket' => $kunciPaket];
                foreach ($angka as $kolom => $nilai) {
                    $paket[$kunciPaket][$kolom] += $nilai;
                    $kategori[$barang['kategori']][$kolom] += $nilai;
                    $total[$kolom] += $nilai;
                }
            }
            foreach ($paket as $kunciPaket => $angka) {
                $paket[$kunciPaket]['status'] = self::status($angka);
            }
            foreach ($kategori as $nama => $angka) {
                $kategori[$nama]['status'] = self::status($angka);
            }
            $total['status'] = self::status($total);
            $baris[] = $data + ['paket' => $paket, 'kategori' => $kategori, 'total' => $total];
        }

        return collect($baris)
            ->sortBy(fn (array $row) => $this->kunciUrut($row['sekolah']), SORT_STRING)
            ->values();
    }

    /**
     * Ringkasan per paket beserta kategorinya. Kategori di dalam paket diurut dari yang
     * paling lengkap; jumlah sekolah per status dihitung per paket dan per kategori.
     * Berikan $kelompok yang sama dengan perSekolah(); tanpa itu, paketnya dari baris pertama.
     */
    public function perKategori(Collection $baris, ?KelompokBarang $kelompok = null): array
    {
        $kunciKelompok = $kelompok !== null
            ? array_keys($kelompok->daftar())
            : array_keys($baris->first()['paket'] ?? self::PAKET);
        $kosong = fn () => self::kosong() + ['sekolah' => self::nolPerStatus(), 'kategori' => []];
        $paket = [];
        foreach ($kunciKelompok as $kunciPaket) {
            $paket[$kunciPaket] = $kosong();
        }

        foreach ($baris as $row) {
            foreach ($kunciKelompok as $kunciPaket) {
                $angka = $row['paket'][$kunciPaket] ?? self::kosong() + ['status' => self::TIDAK];
                foreach (array_keys(self::kosong()) as $kolom) {
                    $paket[$kunciPaket][$kolom] += $angka[$kolom];
                }
                $paket[$kunciPaket]['sekolah'][$angka['status']]++;
            }
            foreach ($row['kategori'] as $nama => $angka) {
                $paket[$angka['paket']] ??= $kosong();
                $daftar = &$paket[$angka['paket']]['kategori'];
                $daftar[$nama] ??= self::kosong() + ['sekolah' => self::nolPerStatus()];
                foreach (array_keys(self::kosong()) as $kolom) {
                    $daftar[$nama][$kolom] += $angka[$kolom];
                }
                $daftar[$nama]['sekolah'][$angka['status']]++;
                unset($daftar);
            }
        }

        // Sekolah yang tidak memesan suatu kategori tidak punya baris kategori itu.
        $jumlahSekolah = $baris->count();
        foreach ($paket as $kunciPaket => $data) {
            foreach ($data['kategori'] as $nama => $angka) {
                $dihitung = array_sum($angka['sekolah']);
                $paket[$kunciPaket]['kategori'][$nama]['sekolah'][self::TIDAK] += $jumlahSekolah - $dihitung;
            }
            uksort($paket[$kunciPaket]['kategori'], function (string $a, string $b) use ($data) {
                $x = $data['kategori'][$a];
                $y = $data['kategori'][$b];
                $persenX = $x['order'] > 0 ? $x['sudah'] / $x['order'] : -1;
                $persenY = $y['order'] > 0 ? $y['sudah'] / $y['order'] : -1;

                return [$persenY, $y['order'], $a] <=> [$persenX, $x['order'], $b];
            });
        }

        return $paket;
    }

    /** Jumlah order, sudah disortir, dan sisa semua sekolah. */
    public function total(Collection $baris): array
    {
        return [
            'order' => (int) $baris->sum('total.order'),
            'sudah' => (int) $baris->sum('total.sudah'),
            'sisa' => (int) $baris->sum('total.sisa'),
        ];
    }

    /**
     * Pilihan barang untuk filter: semua kategori yang dipesan, per paket, urut abjad.
     *
     * @return array<string, list<string>> kunci paket => nama kategori
     */
    public function pilihanKategori(Builder $orders, ?KelompokBarang $kelompok = null): array
    {
        $kelompok ??= $this->kelompok($orders);
        $nama = KelompokBarang::kategoriOrder((clone $orders)->select('customer_orders.id'))
            ->map(fn ($kategori) => $kategori ?? self::TANPA_KATEGORI)
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $hasil = array_fill_keys(array_keys($kelompok->daftar()), []);
        foreach ($nama as $kategori) {
            $hasil[$kelompok->kunci($kategori)][] = $kategori;
        }

        return array_filter($hasil);
    }

    /**
     * Status satu sekolah untuk pilihan barang: '' (semua barang), 'paket:kunci', atau
     * 'kategori:Nama'. Sekolah yang tidak memesan barang itu berstatus TIDAK.
     */
    public static function statusBarang(array $row, string $barang): string
    {
        if (str_starts_with($barang, 'paket:')) {
            return $row['paket'][substr($barang, 6)]['status'] ?? self::TIDAK;
        }
        if (str_starts_with($barang, 'kategori:')) {
            return $row['kategori'][substr($barang, 9)]['status'] ?? self::TIDAK;
        }

        return $row['total']['status'];
    }

    public static function status(array $angka): string
    {
        if ($angka['order'] === 0) {
            return self::TIDAK;
        }
        if ($angka['sisa'] === 0) {
            return self::LENGKAP;
        }

        return $angka['sudah'] === 0 ? self::BELUM : self::SEBAGIAN;
    }

    private static function kosong(): array
    {
        return ['order' => 0, 'sorting' => 0, 'sudah' => 0, 'sisa' => 0, 'lebih' => 0];
    }

    private static function nolPerStatus(): array
    {
        return array_fill_keys(array_keys(self::STATUS), 0);
    }

    /** Abjad tanpa membedakan huruf besar-kecil, angka diurut sebagai angka (Negeri 2 sebelum Negeri 10). */
    private function kunciUrut(string $nama): string
    {
        return preg_replace_callback('/\d+/', fn (array $angka) => str_pad($angka[0], 10, '0', STR_PAD_LEFT), mb_strtolower($nama));
    }

    /** Qty order di level terkecil per order, barang, dan varian, beserta kategorinya. */
    private function barisOrder(array $orderIds): Collection
    {
        // DISTINCT membuat MySQL 5.7 menghitung induk beranak sekali, bukan memindai anak per baris.
        $indukBeranak = DB::table('customer_order_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return $this->denganKategori(
            DB::table('customer_order_barangs as baris')
                ->leftJoinSub($indukBeranak, 'induk_beranak', 'induk_beranak.parent_id', '=', 'baris.id')
                ->whereIn('baris.customer_order_id', $orderIds)
                ->whereNull('baris.deleted_at')
                ->whereNull('induk_beranak.parent_id'),
            'baris.customer_order_id'
        );
    }

    /** Qty sorting di level terkecil per order, barang, dan varian, termasuk yang belum diverifikasi. */
    private function barisSorting(array $orderIds): Collection
    {
        $indukBeranak = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();

        return $this->denganKategori(
            DB::table('pengeluaran_barangs as baris')
                ->join('pengeluarans as p', 'p.id', '=', 'baris.pengeluaran_id')
                ->leftJoinSub($indukBeranak, 'induk_beranak', 'induk_beranak.parent_id', '=', 'baris.id')
                ->whereIn('p.customer_order_id', $orderIds)
                ->whereNull('p.deleted_at')
                ->whereNull('baris.deleted_at')
                ->whereNull('induk_beranak.parent_id'),
            'p.customer_order_id'
        );
    }

    private function denganKategori(QueryBuilder $query, string $kolomOrder): Collection
    {
        return $query
            ->leftJoin('barangs as b', 'b.id', '=', 'baris.barang_id')
            ->leftJoin('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
            ->groupBy($kolomOrder, 'baris.barang_id', 'baris.barang_varian_id', 'k.nama_kategori_barang')
            ->select($kolomOrder . ' as customer_order_id', 'baris.barang_id', 'baris.barang_varian_id', 'k.nama_kategori_barang as kategori')
            ->selectRaw('COALESCE(SUM(baris.qty), 0) as qty')
            ->get();
    }
}
