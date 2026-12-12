<?php

namespace App\Services;

use App\Models\CustomerOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rincian barang di cetak BAST (Berita Acara Serah Terima Barang): satu baris per
 * kategori barang yang dipesan sekolah, bernomor 1..n, dibagi dua kolom (kiri dulu,
 * lalu kanan) supaya muat satu lembar. Dipakai cetak BAST dari Surat Jalan dan dari
 * Order Sekolah, jadi isinya selalu sama.
 *
 * Aturan:
 * - qty diambil dari order di level terkecil (baris varian bila ada, selain itu baris
 *   induknya), jadi baris induk tidak terhitung dua kali;
 * - kategori yang tidak dipesan tidak muncul;
 * - nama kategori dibaca langsung dari tabel tanpa scope penyedia, dan tetap terbaca
 *   walau barang atau kategorinya sudah dihapus;
 * - urutan: pakaian, atribut, tas, sepatu, alat tulis (paket di LaporanSortingService).
 *
 * Khusus proyek srg barisnya tetap (BARIS_SRG): Rok, Baju, Celana, Tas Ransel, Goodie Bag,
 * Sepatu, lalu alat tulis per barang (Buku Tulis, Pensil 2B, Pulpen, Penggaris, Rautan).
 * Satuannya campur (pcs, pack), jadi baris jumlahnya tanpa "pcs". Barang srg di luar baris
 * itu tetap muncul, per kategori seperti proyek lain, di belakangnya. Hasil Pemeriksaan srg
 * hanya kolom Status (Baik / Rusak), tanpa kolom Jumlah dan Ukuran.
 */
class RincianBastService
{
    private const KODE_SRG = 'srg';

    /**
     * Baris BAST proyek srg, berurutan. Barang dicocokkan dulu lewat nama barangnya, lalu
     * lewat nama kategorinya (huruf kecil, spasi dirapikan).
     */
    private const BARIS_SRG = [
        ['nama' => 'Rok', 'kategori' => ['rok']],
        ['nama' => 'Baju', 'kategori' => ['baju']],
        ['nama' => 'Celana', 'kategori' => ['celana']],
        ['nama' => 'Tas Ransel', 'barang' => ['tas sekolah', 'tas ransel']],
        ['nama' => 'Goodie Bag', 'barang' => ['tas tottebag', 'tas totebag', 'goodie bag']],
        ['nama' => 'Sepatu', 'kategori' => ['sepatu']],
        ['nama' => 'Buku Tulis', 'barang' => ['buku tulis']],
        ['nama' => 'Pensil 2B', 'barang' => ['pensil 2b']],
        ['nama' => 'Pulpen', 'barang' => ['pulpen']],
        ['nama' => 'Penggaris', 'barang' => ['penggaris']],
        ['nama' => 'Rautan', 'barang' => ['rautan']],
    ];

    /** Urutan kategori di dalam paket; kategori yang tidak ada di sini menyusul urut abjad. */
    private const URUTAN_KATEGORI = [
        'baju seragam', 'baju nasional', 'celana seragam', 'celana nasional', 'rok',
        'batik', 'batik pria', 'batik wanita', 'rompi', 'baju olahraga', 'celana olahraga',
        'gamis', 'topi', 'peci', 'jilbab', 'dasi', 'sabuk', 'ikat pinggang', 'kaos kaki',
        'bet sekolah', 'tas sekolah', 'tas spunbond',
    ];

    private const VIEW = 'outbound.surat_jalan_customers.cetak_berita_acara';

    private const OPSI_PDF = [
        'isRemoteEnabled' => true,
        'isHtml5ParserEnabled' => true,
        'isPhpEnabled' => true,
    ];

    /**
     * @return array{
     *     baris: list<array{no: int, nama: string, qty: int, berukuran: bool}>,
     *     kiri: list<array{no: int, nama: string, qty: int, berukuran: bool}>,
     *     kanan: list<array{no: int, nama: string, qty: int, berukuran: bool}>,
     *     total: int,
     *     satuan_total: string,
     *     jumlah_baris: int,
     *     sebutan_baris: string,
     *     periksa_status: bool
     * }
     *
     * total = jumlah qty semua baris. Di srg satuannya campur (pcs, pack), jadi
     * satuan_total kosong (bukan "pcs") dan barisnya disebut "jenis barang".
     * periksa_status: kolom Hasil Pemeriksaan hanya Status (Baik / Rusak), bukan Jumlah dan Ukuran.
     */
    public function dariOrder(?CustomerOrder $order): array
    {
        $khususSrg = $order !== null && $this->proyekSrg($order);
        $baris = $order ? $this->barisRincian($order, $khususSrg) : [];
        $jumlahKiri = (int) ceil(count($baris) / 2);

        return [
            'baris' => $baris,
            'kiri' => array_slice($baris, 0, $jumlahKiri),
            'kanan' => array_slice($baris, $jumlahKiri),
            'total' => (int) array_sum(array_column($baris, 'qty')),
            'satuan_total' => $khususSrg ? '' : 'pcs',
            'jumlah_baris' => count($baris),
            'sebutan_baris' => $khususSrg ? 'jenis barang' : 'kategori',
            'periksa_status' => $khususSrg,
        ];
    }

    /**
     * Render BAST jadi PDF. Normalnya satu lembar tanpa kaki halaman. Bila tetap lebih
     * dari satu lembar, dirender ulang dengan margin bawah untuk kaki halaman
     * ("Halaman x dari y") dan kotak paraf kedua pihak.
     *
     * @return array{0: string, 1: int} isi PDF dan jumlah halamannya
     */
    public function renderPdf(array $viewData): array
    {
        $pdf = $this->pdf($viewData + ['bastLebihSatuHalaman' => false]);
        $halaman = $pdf->getDomPDF()->getCanvas()->get_page_count();

        if ($halaman > 1) {
            $pdf = $this->pdf(['bastLebihSatuHalaman' => true] + $viewData);
            $halaman = $pdf->getDomPDF()->getCanvas()->get_page_count();
        }

        return [$pdf->output(), $halaman];
    }

    /**
     * Barang berukuran (kolom Ukuran ikut diperiksa) bila punya varian, bila namanya memuat
     * "UK. ..." (BAJU SERAGAM MTS - UK. L, SEPATU - UK. 38, PECI UK. 7), atau bila salah
     * satu bagiannya yang dipisah " - " berupa ukuran (BAJU OLAHRAGA - 2XL - SMAN 1).
     */
    public static function berukuran(string $namaBarang, bool $punyaVarian = false): bool
    {
        if ($punyaVarian || preg_match('/\bUK\.?\s*\S/i', $namaBarang)) {
            return true;
        }

        foreach (preg_split('/\s+-\s+/', $namaBarang) as $bagian) {
            if (preg_match('/^(XXS|XS|S|M|L|XL|XXL|XXXL|[2-6]XL)$/i', trim($bagian))) {
                return true;
            }
        }

        return false;
    }

    private function pdf(array $viewData): \Barryvdh\DomPDF\PDF
    {
        $pdf = Pdf::loadView(self::VIEW, $viewData)
            ->setPaper('A4', 'portrait')
            ->setOptions(self::OPSI_PDF);
        $pdf->render();

        return $pdf;
    }

    private function proyekSrg(CustomerOrder $order): bool
    {
        return $order->proyek_id
            && DB::table('proyeks')->where('id', $order->proyek_id)->value('kode') === self::KODE_SRG;
    }

    /**
     * @return list<array{no: int, nama: string, qty: int, berukuran: bool}>
     */
    private function barisRincian(CustomerOrder $order, bool $khususSrg): array
    {
        $rows = $order->relationLoaded('barangs') ? $order->barangs : $order->barangs()->get();
        $punyaAnak = $rows->whereNotNull('parent_id')
            ->pluck('parent_id')
            ->map(fn ($id) => (int) $id)
            ->flip();
        $terkecil = $rows
            ->reject(fn ($row) => $punyaAnak->has((int) $row->id))
            ->filter(fn ($row) => (int) $row->qty > 0);
        if ($terkecil->isEmpty()) {
            return [];
        }

        $barang = DB::table('barangs')
            ->whereIn('id', $terkecil->pluck('barang_id')->filter()->unique()->values())
            ->get(['id', 'nama_barang', 'kategori_barang_id'])
            ->keyBy('id');
        $namaKategori = DB::table('kategori_barangs')
            ->whereIn('id', $barang->pluck('kategori_barang_id')->filter()->unique()->values())
            ->pluck('nama_kategori_barang', 'id');

        $kategoriBaris = function ($row) use ($barang, $namaKategori): string {
            $kategoriId = optional($barang->get($row->barang_id))->kategori_barang_id;
            $nama = trim((string) ($kategoriId ? $namaKategori->get($kategoriId) : ''));

            return $nama !== '' ? $nama : LaporanSortingService::TANPA_KATEGORI;
        };
        $namaBarang = fn ($row): string => (string) optional($barang->get($row->barang_id))->nama_barang;
        $berukuran = fn (Collection $items): bool => $items->contains(
            fn ($row) => self::berukuran($namaBarang($row), ! empty($row->barang_varian_id))
        );

        $baris = $khususSrg
            ? $this->barisSrg($terkecil, $namaBarang, $kategoriBaris, $berukuran)
            : $this->perKategori($terkecil, $kategoriBaris, $berukuran);

        return array_map(fn (array $b, int $i) => ['no' => $i + 1] + $b, $baris, array_keys($baris));
    }

    /**
     * Satu baris per kategori: urut paket (LaporanSortingService), lalu URUTAN_KATEGORI, lalu abjad.
     *
     * @return list<array{nama: string, qty: int, berukuran: bool}>
     */
    private function perKategori(Collection $rows, callable $kategoriBaris, callable $berukuran): array
    {
        $urutanPaket = array_flip(array_keys(LaporanSortingService::PAKET));
        $urutanKategori = array_flip(self::URUTAN_KATEGORI);
        $kunciUrut = fn (array $kategori): array => [
            $urutanPaket[LaporanSortingService::paketKategori($kategori['nama'])] ?? count($urutanPaket),
            $urutanKategori[mb_strtolower($kategori['nama'])] ?? count($urutanKategori),
            mb_strtolower($kategori['nama']),
        ];

        return $rows
            ->groupBy($kategoriBaris)
            ->map(fn (Collection $items, $kategori) => [
                'nama' => (string) $kategori,
                'qty' => (int) $items->sum('qty'),
                'berukuran' => $berukuran($items),
            ])
            ->values()
            ->sort(fn (array $a, array $b) => $kunciUrut($a) <=> $kunciUrut($b))
            ->values()
            ->all();
    }

    /**
     * Baris proyek srg menurut BARIS_SRG (yang tidak dipesan tidak muncul), lalu barang
     * lain yang tidak cocok dengan baris mana pun, per kategori seperti proyek lain.
     *
     * @return list<array{nama: string, qty: int, berukuran: bool}>
     */
    private function barisSrg(Collection $rows, callable $namaBarang, callable $kategoriBaris, callable $berukuran): array
    {
        $tetap = [];
        $lain = collect();
        foreach ($rows as $row) {
            $i = self::indeksBarisSrg($namaBarang($row), $kategoriBaris($row));
            if ($i === null) {
                $lain->push($row);
            } else {
                $tetap[$i][] = $row;
            }
        }
        ksort($tetap);

        $baris = [];
        foreach ($tetap as $i => $items) {
            $items = collect($items);
            $baris[] = [
                'nama' => self::BARIS_SRG[$i]['nama'],
                'qty' => (int) $items->sum('qty'),
                'berukuran' => $berukuran($items),
            ];
        }

        return array_merge($baris, $this->perKategori($lain, $kategoriBaris, $berukuran));
    }

    private static function indeksBarisSrg(string $namaBarang, string $kategori): ?int
    {
        $rapikan = fn (string $teks): string => mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $teks)));
        $namaBarang = $rapikan($namaBarang);
        $kategori = $rapikan($kategori);

        foreach (self::BARIS_SRG as $i => $baris) {
            if (in_array($namaBarang, $baris['barang'] ?? [], true)) {
                return $i;
            }
        }
        foreach (self::BARIS_SRG as $i => $baris) {
            if (in_array($kategori, $baris['kategori'] ?? [], true)) {
                return $i;
            }
        }

        return null;
    }
}
