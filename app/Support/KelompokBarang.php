<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kelompok barang di Laporan Sorting dan Laporan Progres, ditentukan dari kategori barang yang
 * dipesan di proyek itu, jadi setiap proyek hanya melihat kelompok barangnya sendiri.
 *
 * - Proyek seragam sekolah (ada kategori pakaian: baju, celana, rok, topi, dasi, ...): kelompok
 *   tetap seperti biasa, termasuk yang belum dipesan. Kategori yang tidak dikenal masuk kelompok
 *   cadangan (Seragam & Atribut di Laporan Sorting, Aksesoris di Laporan Progres).
 * - Proyek lain (misalnya meja dan kursi): hanya kelompok yang punya barang. Kategori yang dikenal
 *   (tas, sepatu, alat tulis) tetap masuk kelompoknya; kategori lain menjadi kelompok sendiri
 *   dengan nama kategorinya, termasuk "Tanpa Kategori".
 *
 * Kategori yang baru ditemui saat menghitung (misalnya hanya ada di sorting, tidak di order)
 * ditambahkan ke daftar saat dipakai.
 */
final class KelompokBarang
{
    public const TANPA_KATEGORI = 'Tanpa Kategori';

    /** Kata di nama kategori yang menandai pakaian sekolah dan atributnya. */
    private const KATA_PAKAIAN = [
        'seragam', 'pakaian', 'atribut', 'baju', 'kemeja', 'kaos', 'celana', 'rok', 'batik', 'rompi',
        'gamis', 'olahraga', 'training', 'jas', 'jaket', 'almamater', 'topi', 'peci', 'songkok',
        'jilbab', 'kerudung', 'hijab', 'dasi', 'sabuk', 'ikat pinggang', 'bet', 'badge',
    ];

    /** Ikon kelompok kategori sendiri, dari kata di namanya. */
    private const IKON_KATA = [
        'fas fa-chair' => ['meja', 'kursi', 'bangku', 'mebel', 'meubel', 'furnitur', 'lemari'],
        'fas fa-book' => ['buku', 'modul', 'kitab'],
        'fas fa-laptop' => ['laptop', 'komputer', 'chromebook', 'tablet', 'elektronik'],
        'fas fa-pencil-alt' => ['alat tulis', 'pensil', 'pulpen'],
        'fas fa-briefcase' => ['tas'],
        'fas fa-shoe-prints' => ['sepatu', 'sandal'],
    ];

    /** Jumlah order per kueri saat order diberikan sebagai daftar id. */
    private const ORDER_PER_PUTARAN = 500;

    private bool $seragam;

    /** @var array<string, array{judul: string, ikon: string, sendiri: bool}> */
    private array $daftar = [];

    /** @var array<string, string> nama kategori (huruf kecil) => kunci kelompok */
    private array $peta = [];

    /**
     * @param  array<string, array{judul: string, ikon: string}>  $tetap  kelompok tetap, urut seperti di laporan
     * @param  array<string, string>  $petaTetap  nama kategori (huruf kecil) => kunci kelompok tetap
     * @param  string  $cadangan  kunci kelompok tetap untuk kategori lain di proyek seragam
     * @param  iterable<?string>  $namaKategori  kategori barang yang dipesan; null atau kosong = tanpa kategori
     */
    public function __construct(
        private readonly array $tetap,
        private readonly array $petaTetap,
        private readonly string $cadangan,
        iterable $namaKategori,
    ) {
        $nama = [];
        foreach ($namaKategori as $kategori) {
            $nama[] = self::rapikan($kategori);
        }

        $this->seragam = collect($nama)->contains(fn (string $kategori) => self::pakaian($kategori));
        if ($this->seragam) {
            foreach ($tetap as $kunci => $data) {
                $this->daftar[$kunci] = $data + ['sendiri' => false];
            }
        }

        foreach ($nama as $kategori) {
            $this->kunci($kategori);
        }
    }

    /** Proyek seragam sekolah: kelompok tetap seperti biasa. */
    public function seragam(): bool
    {
        return $this->seragam;
    }

    /** Kunci kelompok untuk satu kategori. Kategori yang belum ada di daftar ditambahkan. */
    public function kunci(?string $kategori): string
    {
        $nama = self::rapikan($kategori);
        $kecil = mb_strtolower($nama);
        if (isset($this->peta[$kecil])) {
            return $this->peta[$kecil];
        }

        if (isset($this->petaTetap[$kecil]) || $this->seragam) {
            $kunci = $this->petaTetap[$kecil] ?? $this->cadangan;
            $this->daftar[$kunci] ??= $this->tetap[$kunci] + ['sendiri' => false];
        } else {
            $kunci = $this->kunciSendiri($nama, $kecil);
            $this->daftar[$kunci] ??= ['judul' => $nama, 'ikon' => self::ikon($kecil), 'sendiri' => true];
        }

        return $this->peta[$kecil] = $kunci;
    }

    /**
     * Kelompok urut tampil: kelompok tetap (urut tetap), lalu kategori sendiri urut abjad,
     * "Tanpa Kategori" paling akhir.
     *
     * @return array<string, array{judul: string, ikon: string, sendiri: bool}>
     */
    public function daftar(): array
    {
        $urutTetap = array_flip(array_keys($this->tetap));
        $daftar = $this->daftar;
        $urut = fn (string $kunci, array $data): array => [
            $data['sendiri'] ? ($data['judul'] === self::TANPA_KATEGORI ? 2 : 1) : 0,
            $urutTetap[$kunci] ?? 0,
        ];
        uksort($daftar, fn (string $a, string $b) => ($urut($a, $daftar[$a]) <=> $urut($b, $daftar[$b]))
            ?: strnatcasecmp($daftar[$a]['judul'], $daftar[$b]['judul']));

        return $daftar;
    }

    /** Nama kategori untuk pengelompokan: kosong menjadi "Tanpa Kategori". */
    public static function rapikan(?string $kategori): string
    {
        $nama = trim((string) $kategori);

        return $nama === '' ? self::TANPA_KATEGORI : $nama;
    }

    /** Kategori pakaian sekolah atau atributnya, dari kata di namanya. */
    public static function pakaian(string $kategori): bool
    {
        if ($kategori === self::TANPA_KATEGORI) {
            return false;
        }
        $kata = implode('|', array_map(fn (string $k) => preg_quote($k, '/'), self::KATA_PAKAIAN));

        return preg_match('/(?<![\p{L}\p{N}])(' . $kata . ')(?![\p{L}\p{N}])/iu', $kategori) === 1;
    }

    /**
     * Kategori barang (bisa null) yang dipesan di order-order ini. Order dan baris order yang
     * dihapus tidak ikut.
     *
     * @param  Builder|QueryBuilder|iterable<int>  $orderIds  kueri id order, atau daftar id order
     * @return Collection<int, ?string>
     */
    public static function kategoriOrder(Builder|QueryBuilder|iterable $orderIds): Collection
    {
        $kueri = fn ($ids) => DB::table('customer_order_barangs as cob')
            ->join('customer_orders as co', 'co.id', '=', 'cob.customer_order_id')
            ->leftJoin('barangs as b', 'b.id', '=', 'cob.barang_id')
            ->leftJoin('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
            ->whereIn('cob.customer_order_id', $ids)
            ->whereNull('cob.deleted_at')
            ->whereNull('co.deleted_at')
            ->distinct()
            ->pluck('k.nama_kategori_barang');

        if ($orderIds instanceof Builder || $orderIds instanceof QueryBuilder) {
            return $kueri($orderIds)->values();
        }

        $nama = collect();
        foreach (collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $nama = $nama->concat($kueri($putaran->values()->all()));
        }

        return $nama->unique()->values();
    }

    private static function ikon(string $kecil): string
    {
        if ($kecil === mb_strtolower(self::TANPA_KATEGORI)) {
            return 'fas fa-question-circle';
        }
        foreach (self::IKON_KATA as $ikon => $daftarKata) {
            foreach ($daftarKata as $kata) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kata, '/') . '(?![\p{L}\p{N}])/iu', $kecil)) {
                    return $ikon;
                }
            }
        }

        return 'fas fa-box';
    }

    /**
     * Kunci kelompok kategori sendiri: "k_" dan nama kategori tanpa spasi atau tanda baca, jadi
     * tetap sama di setiap halaman (dipakai di tautan filter). Nama berbeda yang kuncinya sama
     * diberi akhiran.
     */
    private function kunciSendiri(string $nama, string $kecil): string
    {
        $slug = Str::slug($nama, '_');
        $kunci = 'k_' . ($slug !== '' ? $slug : substr(md5($kecil), 0, 8));
        $lain = $this->daftar[$kunci] ?? null;
        if ($lain !== null && mb_strtolower($lain['judul']) !== $kecil) {
            $kunci .= '_' . substr(md5($kecil), 0, 6);
        }

        return $kunci;
    }
}
