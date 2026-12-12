<?php

namespace App\Exports;

use App\Services\RincianOrderSekolahService;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Hyperlink;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use ZipArchive;

/**
 * File Excel rincian barang order sekolah dari RincianOrderSekolahService.
 *
 * Satu sekolah: satu sheet berisi identitas, tabel barang (atau tabel kategori barang per
 * kelompok), dan total. Download semua:
 * sheet Ringkasan (satu baris per sekolah, nama sekolah bisa diklik), lalu satu sheet
 * per sekolah. Ditulis bertahap dengan OpenSpout supaya ratusan sheet tetap cepat.
 * Angka disimpan sebagai angka; total memakai rumus SUM.
 */
final class RincianOrderSekolahXlsx
{
    /** Baris judul tabel barang di sheet sekolah; baris di atasnya identitas sekolah. */
    public const BARIS_JUDUL_SEKOLAH = 7;

    /** Baris judul tabel di sheet Ringkasan. */
    public const BARIS_JUDUL_RINGKASAN = 4;

    public const SHEET_RINGKASAN = 'Ringkasan';

    /** Kolom angka (kunci total/barang) dan judulnya, urut seperti di tabel. */
    private const ANGKA = ['order' => 'Order', 'disortir' => 'Disortir', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima', 'kurang' => 'Kurang'];

    /** Proyek rakitan (kubar): kolom Selesai sesudah Diterima. */
    private const ANGKA_RAKITAN = ['order' => 'Order', 'disortir' => 'Disortir', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima', 'selesai' => 'Selesai', 'kurang' => 'Kurang'];

    private const KOLOM_KATEGORI = ['Kategori Barang', 'Qty Order', 'Disortir', 'Dikirim', 'Belum Diterima', 'Diterima (%)'];

    /** Latar dan warna teks baris kelompok, sama dengan tabel di halaman Detail. */
    private const WARNA_KELOMPOK = [
        'seragam' => ['EEF4FB', '0B3D79'],
        'tas' => ['E8F6F8', '0B5560'],
        'sepatu' => ['F1EDFF', '3D2496'],
        'alat_tulis' => ['EEF1F5', '334155'],
    ];

    private const WARNA_KELOMPOK_LAIN = ['EEF1F5', '334155'];

    /** @var array<string, Style> */
    private array $gaya;

    /**
     * @param  string  $dicetak  waktu cetak, misalnya "09/12/2026 10:15"
     */
    public function __construct(private string $dicetak, private string $namaAplikasi = 'SILACAK')
    {
        $dasar = new Style(fontSize: 10, fontName: 'Arial');
        $garis = fn (string $warna = 'BFBFBF') => new Border(
            new BorderPart(BorderName::TOP, $warna, BorderWidth::THIN),
            new BorderPart(BorderName::RIGHT, $warna, BorderWidth::THIN),
            new BorderPart(BorderName::BOTTOM, $warna, BorderWidth::THIN),
            new BorderPart(BorderName::LEFT, $warna, BorderWidth::THIN),
        );
        $sel = $dasar->withBorder($garis());
        $kepala = $sel->withFontBold(true)->withBackgroundColor('DDE6F3')
            ->withBorder($garis()->withBorderPart(new BorderPart(BorderName::BOTTOM, '7F9CC9', BorderWidth::MEDIUM)));
        $total = $sel->withFontBold(true)->withBackgroundColor('EEF2F8')
            ->withBorder($garis()->withBorderPart(new BorderPart(BorderName::TOP, '7F9CC9', BorderWidth::MEDIUM)));
        $kanan = fn (Style $gaya) => $gaya->withCellAlignment(CellAlignment::RIGHT);

        $this->gaya = [
            'dasar' => $dasar,
            'judul' => $dasar->withFontBold(true)->withFontSize(14),
            'label' => $dasar->withFontColor('595959'),
            'tebal' => $dasar->withFontBold(true),
            'angka_kiri' => $dasar->withCellAlignment(CellAlignment::LEFT),
            'tautan' => $dasar->withFontColor('0563C1')->withFontUnderline(true),
            'kepala' => $kepala,
            'kepala_angka' => $kanan($kepala),
            'sel' => $sel,
            'sel_tautan' => $sel->withFontColor('0563C1')->withFontUnderline(true),
            'sel_kurang' => $sel->withFontBold(true)->withFontColor('C00000'),
            'ket_kirim' => $sel->withBackgroundColor('DDEBF7'),
            'ket_kurang' => $sel->withBackgroundColor('FFF2CC'),
            'ket_lebih' => $sel->withBackgroundColor('FCE4D6'),
            'total' => $total,
            'total_kurang' => $total->withFontColor('C00000'),
            'persen' => $sel->withFormat('0.0%'),
            'total_persen' => $total->withFormat('0.0%'),
            'sel_kosong' => $kanan($sel->withFontColor('808080')),
        ];
    }

    /**
     * Satu sekolah per kelompok dan kategori barang, satu sheet.
     *
     * @param  array  $kategori  dari RincianOrderSekolahService::perKategori()
     */
    public function kategori(array $data, array $kategori, string $path): void
    {
        $writer = $this->buka($path, 'Kategori barang ' . $data['sekolah']);
        $nama = $this->bersihkanNamaSheet(RincianOrderSekolahService::singkatSekolah($data['sekolah']));
        $writer->getCurrentSheet()->setName($nama === '' ? 'Kategori' : $nama);
        $this->tulisKategori($writer, $data, $kategori);
        $this->tutup($writer, $path);
    }

    /**
     * Satu sekolah, satu sheet.
     */
    public function satuSekolah(array $data, string $path): void
    {
        $writer = $this->buka($path, 'Rincian barang ' . $data['sekolah']);
        $nama = $this->bersihkanNamaSheet(RincianOrderSekolahService::singkatSekolah($data['sekolah']));
        $writer->getCurrentSheet()->setName($nama === '' ? 'Rincian' : $nama);
        $this->tulisSekolah($writer, $data, false);
        $this->tutup($writer, $path);
    }

    /**
     * Sheet Ringkasan, lalu satu sheet per sekolah dengan urutan $rincian.
     *
     * @param  array<int, array>  $rincian
     * @param  string  $keteranganFilter  misalnya "Filter: semua kab/kota, semua status"
     * @param  bool  $rakitan  proyek rakitan (kubar): sheet Ringkasan memakai kolom Selesai
     */
    public function semua(array $rincian, string $keteranganFilter, string $path, bool $rakitan = false): void
    {
        $writer = $this->buka($path, 'Laporan Order Sekolah');
        $namaSheet = $this->namaSheetSekolah($rincian);

        $writer->getCurrentSheet()->setName(self::SHEET_RINGKASAN);
        $this->tulisRingkasan($writer, $rincian, $namaSheet, $keteranganFilter, $rakitan);

        foreach ($rincian as $id => $data) {
            $writer->addNewSheetAndMakeItCurrent()->setName($namaSheet[$id]);
            $this->tulisSekolah($writer, $data, true);
        }

        $this->tutup($writer, $path);
    }

    /**
     * Nama sheet tiap sekolah: nomor urut + nama sekolah disingkat, maksimal 31 huruf
     * (batas Excel). Nomor urut menjaga urutan dan mencegah nama kembar.
     *
     * @param  array<int, array>  $rincian
     * @return array<int, string>
     */
    public function namaSheetSekolah(array $rincian): array
    {
        $lebarNomor = max(3, strlen((string) count($rincian)));
        $nama = [];
        $urut = 0;
        foreach ($rincian as $id => $data) {
            $nomor = str_pad((string) ++$urut, $lebarNomor, '0', STR_PAD_LEFT);
            $nama[$id] = $this->bersihkanNamaSheet($nomor . ' ' . RincianOrderSekolahService::singkatSekolah($data['sekolah']));
        }

        return $nama;
    }

    private function buka(string $path, string $judul): Writer
    {
        $options = new Options(
            FALLBACK_STYLE: $this->gaya['dasar'],
            pageMargin: new PageMargin(top: 0.5, right: 0.4, bottom: 0.5, left: 0.4),
            // A4 tegak, muat satu halaman lebar; tinggi mengikuti isi.
            pageSetup: new PageSetup(PageOrientation::PORTRAIT, PaperSize::A4, fitToHeight: 0, fitToWidth: 1),
            properties: new Properties(
                title: $judul,
                application: $this->namaAplikasi,
                creator: $this->namaAplikasi,
                lastModifiedBy: $this->namaAplikasi,
            ),
            // Kompresi ringan: ±20 ms lebih cepat untuk 100+ sheet, file hanya ±10% lebih besar.
            compressionLevel: 1,
        );

        $writer = new Writer($options);
        $writer->openToFile($path);

        return $writer;
    }

    /**
     * Tutup file, lalu rapikan urutan XML tiap sheet.
     *
     * OpenSpout (sampai v5.15.4) menulis <hyperlinks> sesudah <pageMargins> dan <pageSetup>,
     * padahal skema worksheet mewajibkan sebelumnya. LibreOffice dan reader OpenSpout tidak
     * mempermasalahkannya, tapi Microsoft Excel menganggap filenya rusak ("We found a problem
     * with some content"). Karena itu blok hyperlinks dipindah ke depan pengaturan halaman.
     */
    private function tutup(Writer $writer, string $path): void
    {
        $writer->close();

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak bisa dibuka untuk dirapikan: ' . $path);
        }
        $dirapikan = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string) $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nama)) {
                $xml = (string) $zip->getFromIndex($i);
                $rapi = self::hyperlinkSebelumPengaturanHalaman($xml);
                if ($rapi !== $xml) {
                    $dirapikan[$nama] = $rapi;
                }
            }
        }
        foreach ($dirapikan as $nama => $xml) {
            $zip->addFromString($nama, $xml, ZipArchive::FL_OVERWRITE);
        }
        $zip->close();
    }

    /**
     * Pindahkan <hyperlinks>...</hyperlinks> ke depan elemen pengaturan halaman pertama
     * (printOptions, pageMargins, pageSetup, headerFooter) bila letaknya sesudahnya.
     * Isi sel selalu di-escape, jadi tag ini hanya mungkin berupa elemen sungguhan.
     */
    private static function hyperlinkSebelumPengaturanHalaman(string $xml): string
    {
        $awal = strpos($xml, '<hyperlinks>');
        $akhir = $awal === false ? false : strpos($xml, '</hyperlinks>', $awal);
        if ($akhir === false
            || ! preg_match('#<(?:printOptions|pageMargins|pageSetup|headerFooter)[\s/>]#', $xml, $m, PREG_OFFSET_CAPTURE)
            || $m[0][1] > $awal) {
            return $xml;
        }
        $sisip = $m[0][1];
        $akhir += strlen('</hyperlinks>');

        return substr($xml, 0, $sisip)
            . substr($xml, $awal, $akhir - $awal)
            . substr($xml, $sisip, $awal - $sisip)
            . substr($xml, $akhir);
    }

    private function tulisSekolah(Writer $writer, array $d, bool $tautanRingkasan): void
    {
        // Proyek rakitan (kubar): kolom Selesai sesudah Diterima. Kolom Keterangan selalu terakhir.
        $angka = isset($d['total']['selesai']) ? self::ANGKA_RAKITAN : self::ANGKA;
        $kolomKeterangan = 3 + count($angka);

        $sheet = $writer->getCurrentSheet();
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(32, 2);
        $sheet->setColumnWidth(16, 3);
        $sheet->setColumnWidth(10, ...range(4, $kolomKeterangan));
        $sheet->setColumnWidth(36, $kolomKeterangan + 1);

        $judul = self::BARIS_JUDUL_SEKOLAH;
        $jumlah = count($d['barang']);
        $awal = $judul + 1;
        $akhir = $judul + max($jumlah, 1);
        $sheet->setSheetView(new SheetView(freezeRow: $awal));
        if ($jumlah > 0) {
            $sheet->setAutoFilter(new AutoFilter(0, $judul, $kolomKeterangan, $akhir));
        }

        $g = $this->gaya;
        $baris1 = [0 => $this->teks('RINCIAN BARANG ORDER SEKOLAH', $g['judul'])];
        if ($tautanRingkasan) {
            $baris1[$kolomKeterangan] = new StringCell('← ' . self::SHEET_RINGKASAN, $g['tautan'], null, Hyperlink::toSheet(self::SHEET_RINGKASAN));
        }
        $writer->addRow(new Row($baris1));
        $this->tulisIdentitas($writer, $d, 2, 6, 8);
        $writer->addRow(new Row([]));
        $writer->addRow($this->barisKepala(
            ['No', 'Barang', 'Kategori', ...array_values($angka), 'Keterangan'],
            [0, ...range(3, $kolomKeterangan - 1)]
        ));

        $no = 0;
        foreach ($d['barang'] as $b) {
            $sel = [
                new NumericCell(++$no, $g['sel']),
                $this->teks($b['nama'], $g['sel']),
                $this->teks((string) $b['kategori'], $g['sel']),
            ];
            foreach (array_keys($angka) as $kolom) {
                $sel[] = new NumericCell($b[$kolom], $kolom === 'kurang' && $b['kurang'] > 0 ? $g['sel_kurang'] : $g['sel']);
            }
            $sel[] = $this->teks(RincianOrderSekolahService::teksKeterangan($b), $this->gayaKeterangan($b));
            $writer->addRow(new Row($sel));
        }
        if ($jumlah === 0) {
            $writer->addRow(new Row([1 => $this->teks('Belum ada barang di order ini', $g['label'])]));
        }

        $sel = [
            0 => $this->teks('', $g['total']),
            1 => $this->teks('TOTAL (' . $jumlah . ' barang)', $g['total']),
            2 => $this->teks('', $g['total']),
        ];
        foreach (array_keys($angka) as $i => $kolom) {
            $gaya = $kolom === 'kurang' && $d['total']['kurang'] > 0 ? $g['total_kurang'] : $g['total'];
            $sel[3 + $i] = $this->jumlah(3 + $i, $awal, $akhir, $jumlah > 0, $gaya);
        }
        $sel[$kolomKeterangan] = $this->teks('', $g['total']);
        $writer->addRow(new Row($sel));
    }

    /**
     * Identitas sekolah empat baris: label di kolom A, nilainya di $kolomNilai; label kedua
     * di $kolomLabel2, nilainya di $kolomNilai2 (indeks kolom mulai 0).
     */
    private function tulisIdentitas(Writer $writer, array $d, int $kolomNilai, int $kolomLabel2, int $kolomNilai2): void
    {
        $g = $this->gaya;
        $identitas = [
            ['Sekolah', $this->teks($d['sekolah'], $g['tebal']), 'Tanggal order', $d['tanggal']],
            ['Kab/Kota', $this->teks((string) $d['kota']), 'No. order', $d['nomor']],
            ['Kecamatan', $this->teks((string) $d['kecamatan']), 'Status', $d['status_label']],
            ['Jumlah siswa', new NumericCell($d['jumlah_siswa'], $g['angka_kiri']), 'Dicetak', $this->dicetak],
        ];
        foreach ($identitas as [$label, $nilai, $label2, $nilai2]) {
            $writer->addRow(new Row([
                0 => $this->teks($label, $g['label']),
                $kolomNilai => $nilai,
                $kolomLabel2 => $this->teks($label2, $g['label']),
                $kolomNilai2 => $this->teks((string) $nilai2),
            ]));
        }
    }

    /**
     * Sheet kategori barang: baris kelompok (Seragam & Atribut, Tas, ...) diikuti baris
     * kategorinya (menjorok), lalu total. Diterima (%) = qty diterima yang sesuai order.
     */
    private function tulisKategori(Writer $writer, array $d, array $kategori): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setColumnWidth(36, 1);
        $sheet->setColumnWidth(15, 2, 3, 4, 5, 6);
        $sheet->setSheetView(new SheetView(freezeRow: self::BARIS_JUDUL_SEKOLAH + 1));

        $g = $this->gaya;
        $writer->addRow(new Row([$this->teks('RINCIAN KATEGORI BARANG ORDER SEKOLAH', $g['judul'])]));
        $this->tulisIdentitas($writer, $d, 1, 3, 4);
        $writer->addRow(new Row([]));
        $writer->addRow($this->barisKepala(self::KOLOM_KATEGORI, [1, 2, 3, 4, 5]));

        $baris = function (string $nama, array $angka, Style $gayaNama, Style $gayaAngka, Style $gayaKurang, Style $gayaPersen): Row {
            return new Row([
                $this->teks($nama, $gayaNama),
                new NumericCell($angka['order'], $gayaAngka),
                new NumericCell($angka['disortir'], $gayaAngka),
                new NumericCell($angka['dikirim'], $gayaAngka),
                new NumericCell($angka['belum_diterima'], $angka['belum_diterima'] > 0 ? $gayaKurang : $gayaAngka),
                $angka['order'] > 0
                    ? new NumericCell(self::pecahanDiterima($angka), $gayaPersen)
                    : $this->teks('-', $this->gaya['sel_kosong']),
            ]);
        };

        foreach ($kategori['kelompok'] as $k) {
            [$latar, $warnaTeks] = self::WARNA_KELOMPOK[$k['kunci']] ?? self::WARNA_KELOMPOK_LAIN;
            $tebal = $g['sel']->withFontBold(true)->withBackgroundColor($latar);
            $writer->addRow($baris($k['judul'], $k, $tebal->withFontColor($warnaTeks), $tebal, $tebal->withFontColor('C00000'), $tebal->withFormat('0.0%')));
            foreach ($k['kategori'] as $kat) {
                // OpenSpout belum punya indentasi sel: kategori menjorok dengan spasi.
                $writer->addRow($baris('    ' . $kat['nama'], $kat, $g['sel'], $g['sel'], $g['sel_kurang'], $g['persen']));
            }
        }
        if ($kategori['kelompok'] === []) {
            $writer->addRow(new Row([$this->teks('Belum ada barang di order ini', $g['label'])]));
        }

        $writer->addRow($baris('TOTAL', $kategori['total'], $g['total'], $g['total'], $g['total_kurang'], $g['total_persen']));
    }

    /**
     * Bagian qty order yang sudah diterima, dibulatkan ke bawah per 0,1% supaya sisa
     * sedikit tidak tampil sebagai 100,0%.
     */
    private static function pecahanDiterima(array $angka): float
    {
        return floor($angka['diterima_sesuai'] / $angka['order'] * 1000) / 1000;
    }

    /**
     * @param  array<int, array>  $rincian
     * @param  array<int, string>  $namaSheet
     * @param  bool  $rakitan  proyek rakitan (kubar): kolom Selesai sesudah Diterima
     */
    private function tulisRingkasan(Writer $writer, array $rincian, array $namaSheet, string $keteranganFilter, bool $rakitan = false): void
    {
        $angka = $rakitan ? self::ANGKA_RAKITAN : self::ANGKA;
        // Kolom Status selalu terakhir; sebelum kolom angka ada No, Kab/Kota, Kecamatan, Sekolah, Siswa.
        $kolomStatus = 5 + count($angka);

        $sheet = $writer->getCurrentSheet();
        $sheet->setColumnWidth(6, 1);
        $sheet->setColumnWidth(22, 2);
        $sheet->setColumnWidth(20, 3);
        $sheet->setColumnWidth(40, 4);
        $sheet->setColumnWidth(8, 5);
        $sheet->setColumnWidth(10, ...range(6, $kolomStatus));
        $sheet->setColumnWidth(26, $kolomStatus + 1);

        $judul = self::BARIS_JUDUL_RINGKASAN;
        $jumlah = count($rincian);
        $awal = $judul + 1;
        $akhir = $judul + max($jumlah, 1);
        $sheet->setSheetView(new SheetView(freezeRow: $awal, tabSelected: true));
        if ($jumlah > 0) {
            $sheet->setAutoFilter(new AutoFilter(0, $judul, $kolomStatus, $akhir));
        }

        $g = $this->gaya;
        $writer->addRow(new Row([$this->teks('RINGKASAN ORDER SEKOLAH', $g['judul'])]));
        $writer->addRow(new Row([$this->teks($keteranganFilter . ' · ' . $jumlah . ' sekolah · dicetak ' . $this->dicetak, $g['label'])]));
        $writer->addRow(new Row([]));
        $writer->addRow($this->barisKepala(
            ['No', 'Kab/Kota', 'Kecamatan', 'Sekolah', 'Siswa', ...array_values($angka), 'Status'],
            [0, ...range(4, $kolomStatus - 1)]
        ));

        $no = 0;
        foreach ($rincian as $id => $d) {
            $t = $d['total'];
            $sel = [
                new NumericCell(++$no, $g['sel']),
                $this->teks((string) $d['kota'], $g['sel']),
                $this->teks((string) $d['kecamatan'], $g['sel']),
                new StringCell($d['sekolah'], $g['sel_tautan'], null, Hyperlink::toSheet($namaSheet[$id])->withTooltip('Buka sheet ' . $namaSheet[$id])),
                new NumericCell($d['jumlah_siswa'], $g['sel']),
            ];
            foreach (array_keys($angka) as $kolom) {
                $sel[] = new NumericCell($t[$kolom] ?? 0, $kolom === 'kurang' && $t['kurang'] > 0 ? $g['sel_kurang'] : $g['sel']);
            }
            $sel[] = $this->teks($d['status_label'], $g['sel']);
            $writer->addRow(new Row($sel));
        }
        if ($jumlah === 0) {
            $writer->addRow(new Row([3 => $this->teks('Tidak ada sekolah yang cocok dengan filter', $g['label'])]));
        }

        $totalKurang = array_sum(array_map(fn (array $d) => $d['total']['kurang'], $rincian));
        $sel = [
            0 => $this->teks('', $g['total']),
            1 => $this->teks('TOTAL', $g['total']),
            2 => $this->teks('', $g['total']),
            3 => $this->teks($jumlah . ' sekolah', $g['total']),
        ];
        // Siswa dan semua kolom angka dijumlah; kolom Kurang (tepat sebelum Status) merah bila ada.
        for ($kolom = 4; $kolom < $kolomStatus; $kolom++) {
            $sel[$kolom] = $this->jumlah($kolom, $awal, $akhir, $jumlah > 0, $kolom === $kolomStatus - 1 && $totalKurang > 0 ? $g['total_kurang'] : $g['total']);
        }
        $sel[$kolomStatus] = $this->teks('', $g['total']);
        $writer->addRow(new Row($sel));
    }

    /**
     * @param  list<string>  $judul
     * @param  list<int>  $kolomAngka
     */
    private function barisKepala(array $judul, array $kolomAngka): Row
    {
        $sel = [];
        foreach ($judul as $i => $teks) {
            $sel[$i] = $this->teks($teks, in_array($i, $kolomAngka, true) && $i > 0 ? $this->gaya['kepala_angka'] : $this->gaya['kepala']);
        }

        return new Row($sel);
    }

    /** Rumus SUM satu kolom dari baris $awal sampai $akhir; 0 bila tabelnya kosong. */
    private function jumlah(int $kolom, int $awal, int $akhir, bool $adaIsi, Style $gaya): Cell
    {
        if (! $adaIsi) {
            return new NumericCell(0, $gaya);
        }
        $huruf = chr(ord('A') + $kolom);

        return new FormulaCell("=SUM({$huruf}{$awal}:{$huruf}{$akhir})", null, $gaya);
    }

    private function gayaKeterangan(array $barang): Style
    {
        $jenis = array_column($barang['keterangan'], 'jenis');

        return match (true) {
            $jenis === [] => $this->gaya['sel'],
            in_array('lebih', $jenis, true) => $this->gaya['ket_lebih'],
            $jenis === ['kirim'] => $this->gaya['ket_kirim'],
            default => $this->gaya['ket_kurang'],
        };
    }

    /** Sel teks; teks yang diawali "=" tetap teks, bukan rumus. */
    private function teks(string $nilai, ?Style $gaya = null): StringCell
    {
        return new StringCell($nilai, $gaya);
    }

    /**
     * Nama sheet yang sah di Excel: tanpa \ / ? * : [ ], maksimal 31 huruf, tidak
     * diawali atau diakhiri tanda petik.
     */
    private function bersihkanNamaSheet(string $nama): string
    {
        $nama = preg_replace('/\s+/u', ' ', str_replace(['\\', '/', '?', '*', ':', '[', ']'], ' ', $nama));

        return trim(mb_substr(trim((string) $nama, " '"), 0, 31), " '");
    }
}
