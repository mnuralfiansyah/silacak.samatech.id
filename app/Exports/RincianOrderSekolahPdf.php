<?php

namespace App\Exports;

/**
 * PDF rincian barang order sekolah dari RincianOrderSekolahService, digambar langsung
 * dengan FPDF (tanpa HTML) supaya ratusan halaman tetap selesai dalam hitungan
 * milidetik.
 *
 * Satu sekolah satu halaman A4 tegak: kop surat, identitas, kotak ringkasan, dan tabel
 * barang (atau tabel kategori barang per kelompok). Tabel yang tidak
 * muat berlanjut ke halaman berikutnya dengan judul kolom diulang. Download semua: halaman ringkasan di depan (nama sekolah bisa diklik), lalu
 * halaman per sekolah, dengan bookmark per kab/kota dan sekolah.
 */
final class RincianOrderSekolahPdf extends \FPDF
{
    private const KIRI = 12;

    private const ATAS = 10;

    /** Batas bawah isi; di bawahnya footer. */
    private const BATAS_BAWAH = 283;

    private const LEBAR = 186;

    private const TINGGI_BARIS = 4.3;

    private const TINGGI_BARIS_MIN = 3.6;

    private const TINGGI_KOP_MAKS = 28;

    /** Judul, lebar (mm), dan perataan kolom tabel barang. */
    private const KOLOM_SEKOLAH = [
        ['No', 8, 'L'], ['Barang', 46, 'L'], ['Kategori', 22, 'L'], ['Order', 14, 'R'], ['Disortir', 14, 'R'],
        ['Dikirim', 14, 'R'], ['Diterima', 14, 'R'], ['Kurang', 13, 'R'], ['Keterangan', 41, 'L'],
    ];

    /** Proyek rakitan (kubar): kolom Selesai sesudah Diterima; Barang dan Keterangan dipersempit. */
    private const KOLOM_SEKOLAH_RAKITAN = [
        ['No', 8, 'L'], ['Barang', 40, 'L'], ['Kategori', 22, 'L'], ['Order', 14, 'R'], ['Disortir', 14, 'R'],
        ['Dikirim', 14, 'R'], ['Diterima', 14, 'R'], ['Selesai', 14, 'R'], ['Kurang', 13, 'R'], ['Keterangan', 33, 'L'],
    ];

    /** Kab/kota tidak jadi kolom: sekolah dikelompokkan di bawah baris judul kab/kota. */
    private const KOLOM_RINGKASAN = [
        ['No', 8, 'L'], ['Kecamatan', 30, 'L'], ['Sekolah', 56, 'L'], ['Siswa', 11, 'R'], ['Order', 12, 'R'],
        ['Disortir', 12, 'R'], ['Dikirim', 12, 'R'], ['Diterima', 12, 'R'], ['Kurang', 11, 'R'], ['Status', 22, 'L'],
    ];

    /** Proyek rakitan (kubar): kolom Selesai sesudah Diterima; Kecamatan dan Sekolah dipersempit. */
    private const KOLOM_RINGKASAN_RAKITAN = [
        ['No', 8, 'L'], ['Kecamatan', 26, 'L'], ['Sekolah', 48, 'L'], ['Siswa', 11, 'R'], ['Order', 12, 'R'],
        ['Disortir', 12, 'R'], ['Dikirim', 12, 'R'], ['Diterima', 12, 'R'], ['Selesai', 12, 'R'], ['Kurang', 11, 'R'],
        ['Status', 22, 'L'],
    ];

    /** Kolom tabel kategori barang (tanpa kolom progres; itu hanya di halaman web). */
    private const KOLOM_KATEGORI = [
        ['Kategori Barang', 82, 'L'], ['Qty Order', 26, 'R'], ['Disortir', 26, 'R'], ['Dikirim', 26, 'R'],
        ['Belum Diterima', 26, 'R'],
    ];

    private string $footer;

    /** @var array<int, array{t: string, l: int, y: float, p: int, parent?: int, prev?: int, next?: int, first?: int, last?: int}> */
    private array $daftarBookmark = [];

    private int $akarBookmark = 0;

    /** @var array<string, float> lebar teks per font dan ukuran */
    private array $lebarTeks = [];

    /**
     * @param  string  $dicetak  waktu cetak, misalnya "09/12/2026 10:15"
     * @param  string|null  $kop  path gambar kop surat (PNG/JPG), null tanpa kop
     */
    public function __construct(string $dicetak, string $oleh, string $namaAplikasi, private ?string $kop = null)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->SetMargins(self::KIRI, self::ATAS, self::KIRI);
        $this->SetAutoPageBreak(false);
        $this->AliasNbPages();
        $this->SetCreator($namaAplikasi, true);
        $this->SetAuthor($oleh, true);
        $this->footer = 'Dicetak ' . $dicetak . ' oleh ' . $oleh . ' · ' . $namaAplikasi;
    }

    /**
     * PDF satu sekolah, sebagai string.
     */
    public function satuSekolah(array $data): string
    {
        $this->SetTitle('Rincian barang ' . $data['sekolah'], true);
        $this->halamanSekolah($data);

        return $this->Output('S');
    }

    /**
     * PDF satu sekolah per kelompok dan kategori barang, sebagai string.
     *
     * @param  array  $kategori  dari RincianOrderSekolahService::perKategori()
     */
    public function kategori(array $data, array $kategori): string
    {
        $this->SetTitle('Kategori barang ' . $data['sekolah'], true);
        $this->AddPage();
        $judul = 'RINCIAN KATEGORI BARANG ORDER SEKOLAH';
        $this->judul($judul, 'Order, sorting, pengiriman, dan penerimaan per kategori barang');
        $this->identitas($data);
        $this->kotakRingkasan($data['total'], 'BELUM DITERIMA');

        $tinggi = 5.6;
        $this->kepalaTabel(self::KOLOM_KATEGORI, 6, 8.5);
        $baris = [];
        foreach ($kategori['kelompok'] as $k) {
            $baris[] = [$k['judul'], $k, true];
            foreach ($k['kategori'] as $kat) {
                $baris[] = [$kat['nama'], $kat, false];
            }
        }
        foreach ($baris as [$nama, $angka, $kelompok]) {
            if ($this->GetY() + $tinggi > self::BATAS_BAWAH) {
                $this->AddPage();
                $this->judulLanjutan($judul, $data['sekolah']);
                $this->kepalaTabel(self::KOLOM_KATEGORI, 6, 8.5);
            }
            $this->barisKategori($nama, $angka, $kelompok, $tinggi);
        }
        if ($baris === []) {
            $this->SetFont('Helvetica', '', 8.5);
            $this->SetTextColor(110);
            $this->Cell(self::LEBAR, self::TINGGI_BARIS + 1, 'Belum ada barang di order ini', 'B', 1, 'C');
            $this->SetTextColor(0);
        }

        // Total dan catatannya tidak dipisah halaman.
        if ($this->GetY() + 6 + 10 > self::BATAS_BAWAH) {
            $this->AddPage();
            $this->judulLanjutan($judul, $data['sekolah']);
        }
        $t = $kategori['total'];
        $this->barisTotal([
            'TOTAL ' . $t['jumlah_barang'] . ' barang', $this->angka($t['order']), $this->angka($t['disortir']),
            $this->angka($t['dikirim']), $this->angka($t['belum_diterima']),
        ], self::KOLOM_KATEGORI, 6, 8.5);
        $this->Ln(2.5);
        $this->catatanKategori();

        return $this->Output('S');
    }

    /**
     * Ringkasan lalu satu halaman per sekolah, urut sesuai $rincian, sebagai string.
     *
     * @param  array<int, array>  $rincian
     * @param  bool  $rakitan  proyek rakitan (kubar): ringkasan memakai kolom Selesai
     */
    public function semua(array $rincian, string $keteranganFilter, bool $rakitan = false): string
    {
        $this->SetTitle('Laporan Order Sekolah', true);
        $tautan = [];
        foreach (array_keys($rincian) as $id) {
            $tautan[$id] = $this->AddLink();
        }

        $this->halamanRingkasan($rincian, $keteranganFilter, $tautan, $rakitan);

        $kota = false;
        foreach ($rincian as $id => $d) {
            $this->halamanSekolah($d, function () use ($d, $id, $tautan, &$kota) {
                $namaKota = trim((string) $d['kota']) ?: 'Tanpa kab/kota';
                if ($namaKota !== $kota) {
                    $this->bookmark($namaKota, 0);
                    $kota = $namaKota;
                }
                $this->bookmark($d['sekolah'], 1);
                $this->SetLink($tautan[$id]);
            });
        }

        return $this->Output('S');
    }

    public function Footer(): void
    {
        $y = self::BATAS_BAWAH + 4;
        $this->SetDrawColor(150);
        $this->SetLineWidth(0.1);
        $this->Line(self::KIRI, $y, self::KIRI + self::LEBAR, $y);
        $this->SetXY(self::KIRI, $y + 0.8);
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(80);
        $this->Cell(self::LEBAR - 40, 4, $this->t($this->footer));
        $this->Cell(40, 4, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
        $this->SetTextColor(0);
    }

    /**
     * Halaman sekolah. $saatMulai dipanggil sesudah halaman pertamanya dibuat
     * (untuk bookmark dan tautan dari ringkasan).
     */
    private function halamanSekolah(array $d, ?\Closure $saatMulai = null): void
    {
        $this->AddPage();
        if ($saatMulai) {
            $saatMulai();
        }

        $this->judul('RINCIAN BARANG ORDER SEKOLAH', 'Order, sorting, pengiriman, dan penerimaan per barang');
        $this->identitas($d);
        // Proyek rakitan (kubar): kotak dan kolom Selesai sesudah Diterima.
        $selesai = isset($d['total']['selesai']);
        $kolom = $selesai ? self::KOLOM_SEKOLAH_RAKITAN : self::KOLOM_SEKOLAH;
        $this->kotakRingkasan($d['total'], selesai: $selesai);

        $barang = $d['barang'];
        $tinggiKepala = 5.5;
        $tinggiTotal = 5.5;
        // Rapatkan baris bila perlu supaya satu sekolah tetap muat satu halaman.
        $tersedia = self::BATAS_BAWAH - $this->GetY() - $tinggiKepala - $tinggiTotal;
        $tinggi = count($barang) > 0
            ? max(self::TINGGI_BARIS_MIN, min(self::TINGGI_BARIS, $tersedia / count($barang)))
            : self::TINGGI_BARIS;

        $this->kepalaTabel($kolom, $tinggiKepala, 8);
        $this->SetFont('Helvetica', '', 8);
        foreach ($barang as $i => $b) {
            if ($this->GetY() + $tinggi > self::BATAS_BAWAH) {
                $this->AddPage();
                $this->judulLanjutan('RINCIAN BARANG ORDER SEKOLAH', $d['sekolah']);
                $this->kepalaTabel($kolom, $tinggiKepala, 8);
                $this->SetFont('Helvetica', '', 8);
            }
            $this->barisData([
                (string) ($i + 1), $b['nama'], (string) $b['kategori'], $this->angka($b['order']), $this->angka($b['disortir']),
                $this->angka($b['dikirim']), $this->angka($b['diterima']), ...($selesai ? [$this->angka($b['selesai'])] : []), null,
                \App\Services\RincianOrderSekolahService::teksKeterangan($b),
            ], $kolom, $tinggi, $b['keterangan'] !== [], $b['kurang']);
        }

        if ($barang === []) {
            $this->SetTextColor(110);
            $this->Cell(self::LEBAR, self::TINGGI_BARIS + 1, 'Belum ada barang di order ini', 'B', 1, 'C');
            $this->SetTextColor(0);
        }

        if ($this->GetY() + $tinggiTotal > self::BATAS_BAWAH) {
            $this->AddPage();
            $this->judulLanjutan('RINCIAN BARANG ORDER SEKOLAH', $d['sekolah']);
        }
        $t = $d['total'];
        $this->barisTotal([
            '', 'TOTAL ' . count($barang) . ' barang', '', $this->angka($t['order']), $this->angka($t['disortir']),
            $this->angka($t['dikirim']), $this->angka($t['diterima']), ...($selesai ? [$this->angka($t['selesai'])] : []),
            $this->angka($t['kurang']), '',
        ], $kolom, $tinggiTotal, 8);
    }

    /**
     * @param  array<int, array>  $rincian
     * @param  array<int, int>  $tautan
     * @param  bool  $rakitan  proyek rakitan (kubar): kolom Selesai sesudah Diterima
     */
    private function halamanRingkasan(array $rincian, string $keteranganFilter, array $tautan, bool $rakitan = false): void
    {
        $this->AddPage();
        $this->bookmark('Ringkasan', 0);
        $this->judul('RINGKASAN ORDER SEKOLAH', $keteranganFilter . ' · ' . count($rincian) . ' sekolah');

        $tinggi = 4.2;
        $namaKota = fn (array $d) => trim((string) $d['kota']) ?: 'Tanpa kab/kota';
        $perKota = array_count_values(array_map($namaKota, $rincian));
        $kolom = $rakitan ? self::KOLOM_RINGKASAN_RAKITAN : self::KOLOM_RINGKASAN;
        $this->kepalaTabel($kolom, 5.5, 7.5);
        $this->SetFont('Helvetica', '', 7.5);
        $no = 0;
        $kota = null;
        $total = ['siswa' => 0, 'order' => 0, 'disortir' => 0, 'dikirim' => 0, 'diterima' => 0, 'kurang' => 0, 'selesai' => 0];
        foreach ($rincian as $id => $d) {
            $kotaBaru = $namaKota($d) !== $kota;
            // Judul kab/kota tidak boleh sendirian di bawah halaman.
            if ($this->GetY() + $tinggi * ($kotaBaru ? 2 : 1) > self::BATAS_BAWAH) {
                $this->AddPage();
                $this->judulLanjutan('RINGKASAN ORDER SEKOLAH', null);
                $this->kepalaTabel($kolom, 5.5, 7.5);
                $this->SetFont('Helvetica', '', 7.5);
            }
            if ($kotaBaru) {
                $kota = $namaKota($d);
                $this->SetFont('', 'B');
                $this->SetFillColor(236);
                $this->selPas(self::LEBAR, $tinggi, $kota . ' · ' . $perKota[$kota] . ' sekolah', '', 'L', true);
                $this->SetFont('', '');
                $this->Ln($tinggi);
            }
            $t = $d['total'];
            $this->barisData([
                (string) ++$no, (string) $d['kecamatan'], $d['sekolah'], $this->angka($d['jumlah_siswa']),
                $this->angka($t['order']), $this->angka($t['disortir']), $this->angka($t['dikirim']), $this->angka($t['diterima']),
                ...($rakitan ? [$this->angka($t['selesai'] ?? 0)] : []), null, $d['status_label'],
            ], $kolom, $tinggi, false, $t['kurang'], [2 => $tautan[$id]]);
            $total['siswa'] += $d['jumlah_siswa'];
            foreach (['order', 'disortir', 'dikirim', 'diterima', 'kurang'] as $angka) {
                $total[$angka] += $t[$angka];
            }
            $total['selesai'] += $t['selesai'] ?? 0;
        }

        if ($rincian === []) {
            $this->SetTextColor(110);
            $this->Cell(self::LEBAR, self::TINGGI_BARIS + 1, 'Tidak ada sekolah yang cocok dengan filter', 'B', 1, 'C');
            $this->SetTextColor(0);
        }

        if ($this->GetY() + 5.5 > self::BATAS_BAWAH) {
            $this->AddPage();
            $this->judulLanjutan('RINGKASAN ORDER SEKOLAH', null);
        }
        $this->barisTotal([
            '', 'TOTAL', count($rincian) . ' sekolah', $this->angka($total['siswa']), $this->angka($total['order']),
            $this->angka($total['disortir']), $this->angka($total['dikirim']), $this->angka($total['diterima']),
            ...($rakitan ? [$this->angka($total['selesai'])] : []), $this->angka($total['kurang']), '',
        ], $kolom, 5.5, 7.5);
    }

    /** Kop surat (bila ada), judul, dan subjudul di tengah. */
    private function judul(string $judul, string $sub): void
    {
        $y = self::ATAS;
        if ($this->kop !== null) {
            $y = $this->gambarKop($y);
        }
        $this->SetXY(self::KIRI, $y);
        $this->SetFont('Helvetica', 'B', 13);
        $this->Cell(self::LEBAR, 6, $this->t($judul), 0, 1, 'C');
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(70);
        $this->selPas(self::LEBAR, 4, $sub, '', 'C');
        $this->SetTextColor(0);
        $this->Ln(6);
    }

    private function judulLanjutan(string $judul, ?string $sekolah): void
    {
        $this->SetXY(self::KIRI, self::ATAS);
        $this->SetFont('Helvetica', 'B', 9);
        $this->selPas(self::LEBAR, 5, $judul . ($sekolah ? ' - ' . $sekolah : '') . ' (lanjutan)', '', 'L');
        $this->Ln(7);
    }

    /** Gambar kop selebar halaman (tinggi dibatasi); kembalikan posisi y sesudahnya. */
    private function gambarKop(float $y): float
    {
        try {
            $ukuran = getimagesize($this->kop);
            $lebar = self::LEBAR;
            $tinggi = $lebar * $ukuran[1] / max($ukuran[0], 1);
            if ($tinggi > self::TINGGI_KOP_MAKS) {
                $tinggi = self::TINGGI_KOP_MAKS;
                $lebar = $tinggi * $ukuran[0] / max($ukuran[1], 1);
            }
            $jenis = $ukuran[2] === IMAGETYPE_JPEG ? 'JPG' : 'PNG';
            if (! isset($this->images[$this->kop])) {
                $this->images[$this->kop] = $this->infoKop($jenis) + ['i' => count($this->images) + 1];
            }
            $this->Image($this->kop, self::KIRI + (self::LEBAR - $lebar) / 2, $y, $lebar, $tinggi, $jenis);

            return $y + $tinggi + 3;
        } catch (\Throwable) {
            // Gambar kop rusak atau formatnya tidak didukung FPDF: cetak tanpa kop.
            $this->kop = null;

            return $y;
        }
    }

    /**
     * Gambar kop yang sudah diolah FPDF, disimpan di cache file per isi gambar. PNG
     * transparan yang besar butuh ±100 ms untuk dipisahkan kanal alfanya; dengan cache
     * itu hanya terjadi sekali per kop, bukan setiap export.
     */
    private function infoKop(string $jenis): array
    {
        $kunci = 'kop-pdf:' . sha1($this->kop . '|' . filemtime($this->kop) . '|' . filesize($this->kop));

        return \Illuminate\Support\Facades\Cache::store('file')->rememberForever(
            $kunci,
            fn () => $jenis === 'JPG' ? $this->_parsejpg($this->kop) : $this->_parsepng($this->kop)
        );
    }

    private function identitas(array $d): void
    {
        $sj = $d['surat_jalan'];
        $teksSuratJalan = match (true) {
            $sj['jumlah'] === 0 => 'Belum ada',
            $sj['diterima'] === $sj['jumlah'] => $sj['jumlah'] . ' (semua diterima)',
            default => $sj['jumlah'] . ' (' . $sj['diterima'] . ' diterima, ' . ($sj['jumlah'] - $sj['diterima']) . ' dalam pengiriman)',
        };
        $baris = [
            [['Sekolah', $d['sekolah'], true], ['No. order', $d['nomor'], false]],
            [['Kab/Kota', (string) $d['kota'], false], ['Tanggal order', $d['tanggal'], false]],
            [['Kecamatan', (string) $d['kecamatan'], false], ['Status', $d['status_label'], false]],
            [['Jumlah siswa', $this->angka($d['jumlah_siswa']), false], ['Surat jalan', $teksSuratJalan, false]],
        ];
        $kolom = self::LEBAR / 2;
        foreach ($baris as $isi) {
            $this->SetX(self::KIRI);
            foreach ($isi as [$label, $nilai, $tebal]) {
                $this->SetFont('Helvetica', '', 9);
                $this->SetTextColor(70);
                $this->Cell(24, 4.6, $this->t($label));
                $this->SetTextColor(0);
                $this->SetFont('Helvetica', $tebal ? 'B' : '', 9);
                $this->selPas($kolom - 26, 4.6, ': ' . ($nilai === '' ? '-' : $nilai), '', 'L');
                $this->SetX($this->GetX() + 2);
            }
            $this->Ln(4.6);
        }
        $this->Ln(2);
    }

    /** Kotak angka di atas tabel; $selesai menambah kotak SELESAI (proyek rakitan) sebelum kotak terakhir. */
    private function kotakRingkasan(array $total, string $labelKurang = 'KURANG', bool $selesai = false): void
    {
        $kotak = [['ORDER', $total['order']], ['DISORTIR', $total['disortir']], ['DIKIRIM', $total['dikirim']], ['DITERIMA', $total['diterima']]];
        if ($selesai) {
            $kotak[] = ['SELESAI', $total['selesai']];
        }
        $kotak[] = [$labelKurang, $total['kurang']];
        $jarak = 3;
        $lebar = (self::LEBAR - $jarak * (count($kotak) - 1)) / count($kotak);
        $y = $this->GetY();
        foreach ($kotak as $i => [$label, $nilai]) {
            $x = self::KIRI + $i * ($lebar + $jarak);
            $akhir = $i === count($kotak) - 1;
            $this->SetDrawColor($akhir ? 20 : 150);
            $this->SetLineWidth($akhir ? 0.45 : 0.2);
            $this->Rect($x, $y, $lebar, 11);
            $this->SetXY($x + 2, $y + 1);
            $this->SetFont('Helvetica', '', 7);
            $this->SetTextColor(70);
            $this->Cell($lebar - 4, 3.5, $label);
            $this->SetXY($x + 2, $y + 4.6);
            $this->SetFont('Helvetica', 'B', 12);
            $this->SetTextColor(0);
            $this->Cell($lebar - 4, 5.5, $this->angka($nilai));
        }
        $this->SetLineWidth(0.1);
        $this->SetXY(self::KIRI, $y + 11 + 3);
    }

    /** @param  list<array{0: string, 1: float, 2: string}>  $kolom */
    private function kepalaTabel(array $kolom, float $tinggi, float $ukuran): void
    {
        $this->SetX(self::KIRI);
        $this->SetFont('Helvetica', 'B', $ukuran);
        $this->SetFillColor(228);
        $this->SetDrawColor(85);
        $this->SetLineWidth(0.25);
        foreach ($kolom as [$judul, $lebar, $rata]) {
            $this->Cell($lebar, $tinggi, $this->t($judul), 'TB', 0, $rata, true);
        }
        $this->Ln($tinggi);
        $this->SetLineWidth(0.1);
    }

    /**
     * @param  list<string>  $sel
     * @param  list<array{0: string, 1: float, 2: string}>  $kolom
     */
    private function barisTotal(array $sel, array $kolom, float $tinggi, float $ukuran): void
    {
        $this->SetX(self::KIRI);
        $this->SetFont('Helvetica', 'B', $ukuran);
        $this->SetFillColor(240);
        $this->SetDrawColor(85);
        $this->SetLineWidth(0.25);
        foreach ($kolom as $k => [, $lebar, $rata]) {
            $this->selPas($lebar, $tinggi, $sel[$k], 'TB', $rata, true);
        }
        $this->Ln($tinggi);
        $this->SetLineWidth(0.1);
    }

    /**
     * Satu baris tabel data. Arsiran (baris yang belum lengkap) dan garis bawah
     * digambar sekali untuk seluruh baris, bukan per sel, supaya ribuan baris tetap
     * cepat. Sel bernilai null adalah kolom Kurang: "-" abu-abu bila nol, tebal bila ada.
     *
     * @param  list<?string>  $sel
     * @param  list<array{0: string, 1: float, 2: string}>  $kolom
     * @param  array<int, int>  $tautan  indeks kolom => tautan internal
     */
    private function barisData(array $sel, array $kolom, float $tinggi, bool $arsir, int $kurang, array $tautan = []): void
    {
        $x = self::KIRI;
        $y = $this->GetY();
        if ($arsir) {
            $this->SetFillColor(255, 244, 214);
            $this->Rect($x, $y, self::LEBAR, $tinggi, 'F');
        }
        foreach ($kolom as $k => [, $lebar, $rata]) {
            $teks = $sel[$k];
            if ($teks === null) {
                if ($kurang > 0) {
                    $this->SetFont('', 'B');
                    $this->Cell($lebar, $tinggi, $this->angka($kurang), 0, 0, 'R');
                    $this->SetFont('', '');
                } else {
                    $this->SetTextColor(140);
                    $this->Cell($lebar, $tinggi, '-', 0, 0, 'R');
                    $this->SetTextColor(0);
                }
            } elseif ($teks === '') {
                $this->SetX($this->GetX() + $lebar);
            } elseif (isset($tautan[$k])) {
                $this->SetTextColor(11, 74, 139);
                $this->selPas($lebar, $tinggi, $teks, '', $rata, false, $tautan[$k]);
                $this->SetTextColor(0);
            } else {
                $this->selPas($lebar, $tinggi, $teks, '', $rata);
            }
        }
        $this->SetDrawColor(185);
        $this->Line($x, $y + $tinggi, $x + self::LEBAR, $y + $tinggi);
        $this->Ln($tinggi);
    }

    /**
     * Satu baris tabel kategori, hitam putih seperti tabel PDF lain. Baris kelompok tebal
     * berlatar abu-abu muda (seperti baris kab/kota di ringkasan); baris kategori menjorok
     * di bawahnya.
     */
    private function barisKategori(string $nama, array $angka, bool $kelompok, float $tinggi): void
    {
        $x = self::KIRI;
        $y = $this->GetY();
        $this->SetFont('Helvetica', $kelompok ? 'B' : '', 8.5);
        $lebarNama = self::KOLOM_KATEGORI[0][1];
        if ($kelompok) {
            $this->SetFillColor(236);
            $this->Rect($x, $y, self::LEBAR, $tinggi, 'F');
            $this->selPas($lebarNama, $tinggi, $nama);
        } else {
            $this->SetX($x + 5);
            $this->selPas($lebarNama - 5, $tinggi, $nama);
        }

        foreach (['order', 'disortir', 'dikirim'] as $i => $kolom) {
            $this->Cell(self::KOLOM_KATEGORI[$i + 1][1], $tinggi, $this->angka($angka[$kolom]), 0, 0, 'R');
        }
        // Seperti kolom Kurang di PDF barang: tebal bila ada, abu-abu bila nol.
        $lebarBelum = self::KOLOM_KATEGORI[4][1];
        if ($angka['belum_diterima'] > 0) {
            $this->SetFont('', 'B');
            $this->Cell($lebarBelum, $tinggi, $this->angka($angka['belum_diterima']), 0, 0, 'R');
            $this->SetFont('', $kelompok ? 'B' : '');
        } else {
            $this->SetTextColor(140);
            $this->Cell($lebarBelum, $tinggi, '0', 0, 0, 'R');
            $this->SetTextColor(0);
        }

        $this->SetDrawColor($kelompok ? 165 : 210);
        $this->SetLineWidth(0.1);
        $this->Line($x, $y + $tinggi, $x + self::LEBAR, $y + $tinggi);
        $this->SetXY($x, $y + $tinggi);
    }

    /** Arti Belum Diterima, di bawah tabel kategori. */
    private function catatanKategori(): void
    {
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(70);
        $this->MultiCell(self::LEBAR, 3.8, $this->t('Belum diterima = qty order yang belum diterima sekolah, dihitung per barang, '
            . 'jadi ukuran yang dikirim lebih tidak menutupi ukuran lain yang kurang.'));
        $this->SetTextColor(0);
    }

    /**
     * Sel satu baris; teks yang terlalu panjang diperkecil sampai 6 pt, lalu dipotong
     * dengan elipsis.
     */
    private function selPas(float $lebar, float $tinggi, string $teks, string $garis = '', string $rata = 'L', bool $isi = false, $tautan = ''): void
    {
        $teks = $this->t($teks);
        $muat = $lebar - 2 * $this->cMargin;
        if ($this->lebarTeks($teks) <= $muat) {
            $this->Cell($lebar, $tinggi, $teks, $garis, 0, $rata, $isi, $tautan);

            return;
        }

        $ukuran = $this->FontSizePt;
        while ($this->FontSizePt > 6 && $this->lebarTeks($teks) > $muat) {
            $this->SetFontSize($this->FontSizePt - 0.5);
        }
        if ($this->lebarTeks($teks) > $muat) {
            while ($teks !== '' && $this->GetStringWidth($teks . "\x85") > $muat) {
                $teks = substr($teks, 0, -1);
            }
            $teks .= "\x85";
        }
        $this->Cell($lebar, $tinggi, $teks, $garis, 0, $rata, $isi, $tautan);
        $this->SetFontSize($ukuran);
    }

    /** Lebar teks dengan font sekarang; nama barang yang sama berulang di banyak sekolah. */
    private function lebarTeks(string $teks): float
    {
        return $this->lebarTeks[$this->FontFamily . $this->FontStyle . $this->FontSizePt . '|' . $teks] ??= $this->GetStringWidth($teks);
    }

    private function angka(int $nilai): string
    {
        return number_format($nilai, 0, ',', '.');
    }

    /** Teks UTF-8 ke Windows-1252, encoding font bawaan FPDF. Teks ASCII tidak perlu diubah. */
    private function t(string $teks): string
    {
        return preg_match('/[\x80-\xFF]/', $teks) ? mb_convert_encoding($teks, 'Windows-1252', 'UTF-8') : $teks;
    }

    /** Bookmark (outline) PDF di posisi atas halaman sekarang. */
    private function bookmark(string $judul, int $tingkat): void
    {
        $this->daftarBookmark[] = ['t' => $judul, 'l' => $tingkat, 'y' => $this->h * $this->k, 'p' => $this->PageNo()];
    }

    protected function _putresources()
    {
        parent::_putresources();
        $this->_putbookmark();
    }

    protected function _putcatalog()
    {
        parent::_putcatalog();
        if ($this->daftarBookmark !== []) {
            $this->_put('/Outlines ' . $this->akarBookmark . ' 0 R');
            $this->_put('/PageMode /UseOutlines');
        }
    }

    /** Pohon bookmark (skrip Bookmark dari fpdf.org, disesuaikan). */
    private function _putbookmark(): void
    {
        $jumlah = count($this->daftarBookmark);
        if ($jumlah === 0) {
            return;
        }
        $terakhir = [];
        $tingkat = 0;
        foreach ($this->daftarBookmark as $i => $b) {
            if ($b['l'] > 0) {
                $induk = $terakhir[$b['l'] - 1];
                $this->daftarBookmark[$i]['parent'] = $induk;
                $this->daftarBookmark[$induk]['last'] = $i;
                if ($b['l'] > $tingkat) {
                    $this->daftarBookmark[$induk]['first'] = $i;
                }
            } else {
                $this->daftarBookmark[$i]['parent'] = $jumlah;
            }
            if ($b['l'] <= $tingkat && $i > 0) {
                $sebelum = $terakhir[$b['l']];
                $this->daftarBookmark[$sebelum]['next'] = $i;
                $this->daftarBookmark[$i]['prev'] = $sebelum;
            }
            $terakhir[$b['l']] = $i;
            $tingkat = $b['l'];
        }

        $n = $this->n + 1;
        foreach ($this->daftarBookmark as $b) {
            $this->_newobj();
            $this->_put('<</Title ' . $this->_textstring($b['t']));
            $this->_put('/Parent ' . ($n + $b['parent']) . ' 0 R');
            foreach (['prev' => 'Prev', 'next' => 'Next', 'first' => 'First', 'last' => 'Last'] as $kunci => $nama) {
                if (isset($b[$kunci])) {
                    $this->_put('/' . $nama . ' ' . ($n + $b[$kunci]) . ' 0 R');
                }
            }
            $this->_put(sprintf('/Dest [%d 0 R /XYZ 0 %.2F null]', $this->PageInfo[$b['p']]['n'], $b['y']));
            $this->_put('/Count 0>>');
            $this->_put('endobj');
        }
        $this->_newobj();
        $this->akarBookmark = $this->n;
        $this->_put('<</Type /Outlines /First ' . $n . ' 0 R');
        $this->_put('/Last ' . ($n + $terakhir[0]) . ' 0 R>>');
        $this->_put('endobj');
    }
}
