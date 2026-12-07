<?php

namespace App\Exports;

use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Models\CustomerOrder;
use App\Support\ProyekAktif;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Template Excel Import Order Sekolah: satu sheet "Data Siswa", satu baris per siswa, seperti
 * daftar siswa yang biasa dikirim sekolah. Kolomnya dibuat dari master barang proyek (dan
 * penyedia) user yang login, jadi selalu cocok dengan yang dibaca ImportOrderSekolah:
 *  - kuning: wajib (Nama Sekolah, Nama Siswa, L/P);
 *  - oranye: ukuran (Ukuran Baju, Ukuran Celana, ...), pilih dari dropdown;
 *  - hijau : jumlah barang lain per siswa (tas, alat tulis, ...), biasanya 1.
 * Sheet Petunjuk dan Referensi hanya bacaan, tidak dibaca saat import.
 *
 * Format dan dropdown dipasang per rentang kolom (bukan per sel) supaya file tetap kecil.
 */
class TemplateOrderSekolah
{
    public const BARIS = 50000;

    public const SHEET_REF_SEKOLAH = 'Referensi Sekolah';

    public const SHEET_REF_BARANG = 'Referensi Barang';

    private const WARNA = [
        'wajib' => 'FFE699',
        'opsional' => 'DDEBF7',
        'ukuran' => 'F8CBAD',
        'qty' => 'C6EFCE',
    ];

    private const ABU = 'D9D9D9';

    /**
     * @param  bool  $perSekolah  format per sekolah (tanpa data siswa): satu baris per sekolah,
     *                            kolom Siswa L/P lalu qty tiap barang ("Baju 7", "TAS SEKOLAH", ...)
     */
    public function __construct(private ImportOrderSekolah $import, private bool $perSekolah = false)
    {
    }

    public function namaFile(): string
    {
        $kode = Str::slug((string) (ProyekAktif::proyek()?->kode ?? ''), '_');

        return 'template_import_order_sekolah' . ($this->perSekolah ? '_per_sekolah' : '_per_siswa')
            . ($kode !== '' ? '_' . $kode : '') . '.xlsx';
    }

    /** Tulis template ke file sementara dan kembalikan path-nya. */
    public function simpanSementara(): string
    {
        $book = $this->buat();
        $path = tempnam(sys_get_temp_dir(), 'tos') . '.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return $path;
    }

    public function buat(): Spreadsheet
    {
        $sekolah = $this->import->sekolah();

        $book = new Spreadsheet();
        $book->getProperties()->setTitle('Template Import Order Sekolah')->setCreator((string) config('app.name', 'Silacak'));

        if ($this->perSekolah) {
            $this->sheetOrderSekolah($book->getActiveSheet()->setTitle(ImportOrderSekolah::SHEET_ORDER), $sekolah->count());
            $this->sheetPetunjukPerSekolah($book->createSheet()->setTitle(ImportOrderSekolah::SHEET_PETUNJUK), $sekolah);
            $this->sheetReferensiSekolah($book->createSheet()->setTitle(self::SHEET_REF_SEKOLAH), $sekolah);
            $this->sheetReferensiBarangPerSekolah($book->createSheet()->setTitle(self::SHEET_REF_BARANG));
        } else {
            $this->sheetData($book->getActiveSheet()->setTitle(ImportOrderSekolah::SHEET_DATA), $sekolah->count());
            $this->sheetPetunjuk($book->createSheet()->setTitle(ImportOrderSekolah::SHEET_PETUNJUK), $sekolah);
            $this->sheetReferensiSekolah($book->createSheet()->setTitle(self::SHEET_REF_SEKOLAH), $sekolah);
            $this->sheetReferensiBarang($book->createSheet()->setTitle(self::SHEET_REF_BARANG));
        }

        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function sheetData(Worksheet $sheet, int $jumlahSekolah): void
    {
        $akhir = self::BARIS;
        $ukuran = $this->import->kolomBarang()['ukuran'];
        $judul = $this->import->judulTemplate();
        $jenisUkuran = array_keys($ukuran);
        $awalQty = null;

        foreach ($judul as $i => [$teks, $jenis, $keterangan]) {
            $huruf = Coordinate::stringFromColumnIndex($i + 1);
            $awalan = ['wajib' => 'WAJIB. ', 'opsional' => 'Opsional. ', 'ukuran' => '', 'qty' => ''][$jenis];
            $this->judulKolom($sheet, $huruf, $teks, self::WARNA[$jenis], $awalan . $keterangan);

            if ($jenis === 'ukuran') {
                $pilihan = array_keys($ukuran[array_shift($jenisUkuran)]['ukuran']);
                $this->dropdownTetap($sheet, "{$huruf}2:{$huruf}{$akhir}", $pilihan, $teks);
                $sheet->getColumnDimension($huruf)->setWidth(10);
            } elseif ($jenis === 'qty') {
                $awalQty ??= $huruf;
                $sheet->getColumnDimension($huruf)->setWidth(min(18, max(10, mb_strlen($teks) + 2)));
            }
        }
        $ujung = Coordinate::stringFromColumnIndex(count($judul));

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(38);
        $sheet->getColumnDimension('C')->setWidth(32);
        $sheet->getColumnDimension('D')->setWidth(6);
        $this->dropdownDaftar($sheet, "B2:B{$akhir}", self::SHEET_REF_SEKOLAH, $jumlahSekolah, 'Nama Sekolah');
        $this->dropdownTetap($sheet, "D2:D{$akhir}", ['L', 'P'], 'L/P');
        if ($awalQty !== null) {
            $this->validasiJumlah($sheet, "{$awalQty}2:{$ujung}{$akhir}");
        }

        $sheet->getRowDimension(1)->setRowHeight(45);
        $sheet->getStyle("A1:{$ujung}1")->getAlignment()->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A1:{$ujung}1")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->setAutoFilter("A1:{$ujung}1");
        $sheet->freezePane('E2');
    }

    private function sheetPetunjuk(Worksheet $sheet, Collection $sekolah): void
    {
        $proyek = ProyekAktif::proyek();
        $kolom = $this->import->kolomBarang();
        $ukuran = array_map(fn ($u) => $u['judul'], $kolom['ukuran']);
        $qty = array_column($kolom['qty'], 'judul');

        $nomor = 0;
        $tulis = function (string ...$isi) use ($sheet, &$nomor): int {
            $nomor++;
            foreach ($isi as $k => $teks) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($k + 1) . $nomor, $teks, DataType::TYPE_STRING);
            }

            return $nomor;
        };
        $bagian = function (string $judul) use ($sheet, $tulis, &$nomor): void {
            $nomor++;
            $sheet->getStyle('A' . $tulis($judul))->getFont()->setBold(true);
        };
        $warna = function (string $teks, string $arti, string $jenis) use ($sheet, $tulis): void {
            $sheet->getStyle('A' . $tulis($teks, $arti))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA[$jenis]);
        };

        $sheet->getStyle('A' . $tulis('PETUNJUK IMPORT ORDER SEKOLAH'))->getFont()->setBold(true)->setSize(13);
        $tulis('Proyek: ' . ($proyek ? trim(($proyek->kode ?? '') . ' - ' . ($proyek->nama_perusahaan ?: $proyek->nama_aplikasi ?: '')) : '-')
            . '   |   Dibuat: ' . now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->format('d-m-Y H:i')
            . '   |   ' . $sekolah->count() . ' sekolah, ' . $this->import->barang()->count() . ' barang');

        $bagian('CARA MENGISI');
        $tulis('1. Sheet "' . ImportOrderSekolah::SHEET_DATA . '": satu baris = satu siswa, mulai baris 2. Siswa dari banyak sekolah boleh dalam satu file.');
        $tulis('2. Nama Sekolah: pilih dari dropdown (daftar di sheet Referensi Sekolah). Nama Siswa dan L/P wajib diisi.');
        $tulis('3. Kolom oranye (' . (implode(', ', $ukuran) ?: '-') . '): pilih ukuran siswa itu. Kosongkan bila siswa tidak memesan barang itu.');
        $tulis('4. Kolom hijau (' . (Str::limit(implode(', ', $qty), 150) ?: '-') . '): jumlah untuk siswa itu, biasanya 1. Kosong = tidak memesan.');
        $tulis('5. Unggah di menu Order Sekolah > Import Excel. Sistem menampilkan pratinjau dulu; belum ada yang tersimpan sebelum Anda menekan Simpan.');

        $bagian('HASILNYA');
        $tulis('- Satu order per sekolah. Qty barang = jumlah siswa per ukuran + jumlah barang lain. Contoh: 5 siswa Ukuran Baju 7 = 5 x BAJU UK. 7.');
        $tulis('- Jumlah siswa L/P order dihitung dari kolom L/P. Nomor order dibuat otomatis, tanggal = hari import.');
        $tulis('- Daftar siswa beserta ukurannya disimpan sebagai Data Siswa order (tampil di halaman order dan cetakan surat jalan).');

        $bagian('ATURAN');
        $tulis('- Semua atau tidak sama sekali: satu kesalahan saja membuat seluruh import dibatalkan. Perbaiki file sesuai daftar kesalahan, lalu unggah ulang.');
        $tulis('- Sekolah yang sudah punya order ditolak (lihat kolom "Order yang sudah ada" di sheet Referensi Sekolah).');
        $tulis('- Judul kolom jangan diubah. Kolom barang yang tidak dipesan sama sekali boleh dihapus. Kolom Kelas, NISN, dan Kode Sekolah boleh ditambahkan.');
        $tulis('- Master barang berubah (barang atau ukuran baru)? Download ulang template supaya kolomnya ikut.');
        $tulis('- Peringatan (tetap bisa disimpan): siswa tanpa ukuran padahal teman sekolahnya memesan, nama siswa ganda, jumlah siswa beda dengan master sekolah.');
        $tulis('- Baris kosong dan baris TOTAL dilewati.');

        $bagian('WARNA JUDUL KOLOM');
        $warna('Kuning', 'Wajib diisi', 'wajib');
        $warna('Oranye', 'Ukuran: pilih dari dropdown, kosong = tidak memesan', 'ukuran');
        $warna('Hijau', 'Jumlah barang per siswa, kosong = tidak memesan', 'qty');

        $bagian('CONTOH PENGISIAN (contoh saja: isi data asli di sheet ' . ImportOrderSekolah::SHEET_DATA . ')');
        $this->tulisContoh($sheet, $nomor + 1, $sekolah->first()?->nama_customer ?? 'SD NEGERI CONTOH 1');

        $sheet->getColumnDimension('A')->setWidth(14);
    }

    /** Tiga baris contoh: siswa L, siswa P, dan siswa yang hanya memesan sebagian barang. */
    private function tulisContoh(Worksheet $sheet, int $baris, string $namaSekolah): void
    {
        $judul = $this->import->judulTemplate();
        $ukuran = array_values($this->import->kolomBarang()['ukuran']);
        $contoh = [
            ['nama' => 'AHMAD RIZKY', 'jk' => 'L', 'geser' => 0, 'sebagian' => false],
            ['nama' => 'SITI AISYAH', 'jk' => 'P', 'geser' => 1, 'sebagian' => false],
            ['nama' => 'BUDI SANTOSO', 'jk' => 'L', 'geser' => -1, 'sebagian' => true],
        ];

        foreach ($judul as $k => [$teks, $jenis]) {
            $sel = Coordinate::stringFromColumnIndex($k + 1) . $baris;
            $sheet->setCellValueExplicit($sel, $teks, DataType::TYPE_STRING);
            $sheet->getStyle($sel)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA[$jenis]);
            $sheet->getStyle($sel)->getFont()->setBold(true);
        }

        foreach ($contoh as $n => $c) {
            $keUkuran = 0;
            $keQty = 0;
            foreach ($judul as $k => [, $jenis]) {
                $ke = match ($jenis) {
                    'ukuran' => $keUkuran++,
                    'qty' => $keQty++,
                    default => 0,
                };
                // "sebagian": hanya ukuran pertama dan barang pertama yang dipesan.
                $lewat = $c['sebagian'] && $ke > 0;
                $nilai = match (true) {
                    $k === 0 => (string) ($n + 1),
                    $k === 1 => $namaSekolah,
                    $k === 2 => $c['nama'],
                    $k === 3 => $c['jk'],
                    $jenis === 'ukuran' => $lewat ? null : $this->contohUkuran($ukuran[$ke], $c),
                    $jenis === 'qty' => $lewat ? null : '1',
                    default => null,
                };
                if ($nilai !== null) {
                    $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($k + 1) . ($baris + $n + 1), $nilai, DataType::TYPE_STRING);
                }
            }
        }
        $sheet->getStyle('A' . $baris . ':' . Coordinate::stringFromColumnIndex(count($judul)) . ($baris + count($contoh)))
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function contohUkuran(array $u, array $c): ?string
    {
        if ($u['gender'] !== null && $u['gender'] !== $c['jk']) {
            return null;
        }
        $daftar = array_keys($u['ukuran']);

        return $daftar ? (string) $daftar[max(0, min(count($daftar) - 1, intdiv(count($daftar), 2) + $c['geser']))] : null;
    }

    /** Format per sekolah: No, Nama Sekolah, Siswa L, Siswa P, lalu satu kolom qty per barang. */
    private function sheetOrderSekolah(Worksheet $sheet, int $jumlahSekolah): void
    {
        $akhir = self::BARIS;
        $barang = $this->import->barang()->keyBy('id');
        $tetap = [
            ['No', 'opsional', 'Opsional. Nomor urut, tidak disimpan.', 6],
            ['Nama Sekolah', 'wajib', 'WAJIB. Pilih dari daftar (sheet Referensi Sekolah). Satu sekolah satu baris.', 38],
            ['Siswa L', 'opsional', 'Jumlah siswa laki-laki. Disarankan diisi (tampil di order dan dokumen). Kosong = 0.', 9],
            ['Siswa P', 'opsional', 'Jumlah siswa perempuan. Disarankan diisi. Kosong = 0.', 9],
            ['Jumlah Siswa', 'opsional', 'Total siswa. Isi bila rincian L/P tidak ada (misalnya order meja kursi). Bila Siswa L/P diisi, boleh dikosongkan.', 9],
        ];
        $k = 0;
        foreach ($tetap as [$judul, $jenis, $keterangan, $lebar]) {
            $huruf = Coordinate::stringFromColumnIndex(++$k);
            $this->judulKolom($sheet, $huruf, $judul, self::WARNA[$jenis], $keterangan);
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }
        foreach ($this->import->kolomBarangPerSekolah() as $kol) {
            if (! $kol['id']) {
                continue; // ukuran ganda di master: tidak bisa diimport sampai master dirapikan
            }
            $b = $barang[$kol['id']];
            $huruf = Coordinate::stringFromColumnIndex(++$k);
            $this->judulKolom($sheet, $huruf, $kol['judul'], self::WARNA[$kol['jenis'] ? 'ukuran' : 'qty'],
                'Qty ' . $b->nama_barang . ' untuk sekolah ini. Kosong = 0. Satuan: ' . ($b->satuan ?: '-') . '.');
            $sheet->getColumnDimension($huruf)->setWidth(max(9, min(16, mb_strlen($kol['judul']) + 2)));
        }

        $ujung = Coordinate::stringFromColumnIndex($k);
        $this->dropdownDaftar($sheet, "B2:B{$akhir}", self::SHEET_REF_SEKOLAH, $jumlahSekolah, 'Nama Sekolah');
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_WHOLE)->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL)->setFormula1('0')
            ->setAllowBlank(true)->setShowErrorMessage(true)->setErrorStyle(DataValidation::STYLE_STOP)
            ->setErrorTitle('Jumlah tidak valid')->setError('Isi angka bulat 0 atau lebih.');
        $sheet->setDataValidation("C2:{$ujung}{$akhir}", $v);

        $sheet->getRowDimension(1)->setRowHeight(36);
        $sheet->getStyle("A1:{$ujung}1")->getAlignment()->setWrapText(true)
            ->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A1:{$ujung}1")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->setAutoFilter("A1:{$ujung}1");
        $sheet->freezePane('C2');
    }

    private function sheetPetunjukPerSekolah(Worksheet $sheet, Collection $sekolah): void
    {
        $proyek = ProyekAktif::proyek();
        $baris = [
            'PETUNJUK IMPORT ORDER SEKOLAH (PER SEKOLAH, TANPA DATA SISWA)',
            'Proyek: ' . ($proyek ? trim(($proyek->kode ?? '') . ' - ' . ($proyek->nama_perusahaan ?: $proyek->nama_aplikasi ?: '')) : '-')
                . '   |   Dibuat: ' . now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->format('d-m-Y H:i')
                . '   |   ' . $sekolah->count() . ' sekolah, ' . $this->import->barang()->count() . ' barang',
            '',
            'CARA MENGISI',
            '1. Sheet "' . ImportOrderSekolah::SHEET_ORDER . '": satu baris = satu sekolah, mulai baris 2.',
            '2. Nama Sekolah: pilih dari dropdown. Siswa L dan Siswa P: jumlah siswa laki-laki dan perempuan. Tidak ada rinciannya (misalnya order meja kursi)? Isi Jumlah Siswa saja.',
            '3. Kolom barang: qty untuk sekolah itu. Kolom ukuran ditulis "Baju 7", "Celana 4", "Sepatu 32", sama dengan Rekap Barang dan sheet Ringkasan. Kosong = 0.',
            '4. Unggah di menu Order Sekolah > Import Excel. Sistem menampilkan pratinjau dulu; belum ada yang tersimpan sebelum Anda menekan Simpan.',
            '',
            'HASILNYA',
            '- Satu order per sekolah dengan qty barang persis seperti di file. Tidak ada Data Siswa (daftar nama dan ukuran per siswa).',
            '- Butuh daftar siswa beserta ukurannya (misalnya untuk dokumen Data Siswa)? Pakai template per siswa.',
            '',
            'ATURAN',
            '- Semua atau tidak sama sekali: satu kesalahan saja membuat seluruh import dibatalkan.',
            '- Satu sekolah satu baris. Sekolah yang sudah punya order ditolak.',
            '- Judul kolom jangan diubah. Kolom barang yang tidak dipesan boleh dihapus. Kolom Nomor Order, Data Siswa, Total, Jenjang, Alamat, Kecamatan, dan Zona dilewati,',
            '  jadi file Rekap Barang dari aplikasi juga bisa dipakai sebagai dasar.',
            '- Peringatan (tetap bisa disimpan): jumlah siswa kosong, jumlah siswa beda dengan master sekolah, qty baju/celana/rok/sepatu lebih banyak dari jumlah siswa.',
            '- Baris kosong dan baris TOTAL dilewati.',
        ];
        foreach ($baris as $i => $teks) {
            if ($teks !== '') {
                $sheet->setCellValueExplicit('A' . ($i + 1), $teks, DataType::TYPE_STRING);
            }
            if ($teks !== '' && $teks === mb_strtoupper($teks)) {
                $sheet->getStyle('A' . ($i + 1))->getFont()->setBold(true);
            }
        }
        $sheet->getStyle('A1')->getFont()->setSize(13);
    }

    private function sheetReferensiBarangPerSekolah(Worksheet $sheet): void
    {
        $barang = $this->import->barang()->keyBy('id');
        $data = [];
        foreach ($this->import->kolomBarangPerSekolah() as $kol) {
            $b = $kol['id'] ? $barang[$kol['id']] : null;
            $data[] = [$kol['judul'], $b?->nama_barang ?? '(lebih dari satu barang, rapikan master)', $b?->kode_barang, $b?->satuan, $b?->kategori];
        }

        $this->tulisTabel($sheet, ['Kolom di ' . ImportOrderSekolah::SHEET_ORDER, 'Barang', 'Kode Barang', 'Satuan', 'Kategori'],
            $data, [18, 36, 16, 10, 22]);
    }

    private function sheetReferensiSekolah(Worksheet $sheet, Collection $sekolah): void
    {
        $orderAda = $sekolah->isEmpty() ? collect() : CustomerOrder::query()->withoutGlobalScope('penyedia_scope')
            ->whereIn('customer_id', $sekolah->pluck('id'))->orderBy('id')->get(['customer_id', 'nomor'])
            ->groupBy('customer_id')->map(fn ($o) => $o->pluck('nomor')->implode(', '));

        $this->tulisTabel($sheet, ['Nama Sekolah', 'Kode Sekolah', 'NPSN', 'Kecamatan', 'Zona', 'Jumlah Siswa', 'Order yang sudah ada'],
            $sekolah->map(fn ($s) => [$s->nama_customer, $s->kode_customer, $s->npsn, $s->kecamatan?->nama_kecamatan, $s->kode_zona,
                $s->jumlah_siswa, $orderAda[$s->id] ?? null])->all(),
            [44, 14, 12, 24, 10, 13, 34]);
    }

    private function sheetReferensiBarang(Worksheet $sheet): void
    {
        $kolom = $this->import->kolomBarang();
        $barang = $this->import->barang()->keyBy('id');
        $data = [];
        foreach ($kolom['ukuran'] as $u) {
            foreach ($u['ukuran'] as $nilai => $id) {
                $b = $id ? $barang[$id] : null;
                $data[] = [$u['judul'], (string) $nilai, $b?->nama_barang ?? '(lebih dari satu barang, rapikan master)', $b?->kode_barang, $b?->satuan, $b?->kategori];
            }
        }
        foreach ($kolom['qty'] as $id => $q) {
            $b = $barang[$id];
            $data[] = [$q['judul'], 'jumlah per siswa', $b->nama_barang, $b->kode_barang, $b->satuan, $b->kategori];
        }

        $this->tulisTabel($sheet, ['Kolom di ' . ImportOrderSekolah::SHEET_DATA, 'Isi', 'Barang yang dipesan', 'Kode Barang', 'Satuan', 'Kategori'],
            $data, [22, 16, 36, 16, 10, 22]);
    }

    // ------------------------------------------------------------------ bantuan

    private function judulKolom(Worksheet $sheet, string $huruf, string $judul, string $warna, string $komentar): void
    {
        $sel = $huruf . '1';
        $sheet->setCellValueExplicit($sel, $judul, DataType::TYPE_STRING);
        $sheet->getStyle($sel)->getFont()->setBold(true);
        $sheet->getStyle($sel)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna);
        $sheet->getColumnDimension($huruf)->setWidth(min(40, max(10, mb_strlen($judul) + 3)));
        $sheet->getComment($sel)->setWidth('260pt')->setHeight('90pt')->getText()->createTextRun($komentar);
    }

    private function validasiJumlah(Worksheet $sheet, string $rentang): void
    {
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_WHOLE)
            ->setOperator(DataValidation::OPERATOR_BETWEEN)
            ->setFormula1('0')
            ->setFormula2((string) ImportOrderSekolah::MAKS_QTY_SISWA)
            ->setAllowBlank(true)
            ->setShowErrorMessage(true)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setErrorTitle('Jumlah tidak valid')
            ->setError('Isi angka bulat 0 sampai ' . ImportOrderSekolah::MAKS_QTY_SISWA . ' (biasanya 1).');
        $sheet->setDataValidation($rentang, $v);
    }

    private function dropdownDaftar(Worksheet $sheet, string $rentang, string $sumber, int $jumlah, string $judul): void
    {
        if ($jumlah < 1) {
            return;
        }
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_WARNING)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle($judul)
            ->setError('Nilai ini tidak ada di sheet ' . $sumber . '. Tetap pakai?')
            ->setFormula1(sprintf("'%s'!\$A\$2:\$A\$%d", $sumber, $jumlah + 1));
        $sheet->setDataValidation($rentang, $v);
    }

    /** @param list<string> $pilihan */
    private function dropdownTetap(Worksheet $sheet, string $rentang, array $pilihan, string $judul): void
    {
        $daftar = implode(',', $pilihan);
        if ($pilihan === [] || strlen($daftar) > 250) {
            return; // batas Excel untuk daftar langsung 255 karakter
        }
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_WARNING)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle($judul)
            ->setError('Pilih: ' . Str::limit(implode(', ', $pilihan), 200) . '.')
            ->setFormula1('"' . $daftar . '"');
        $sheet->setDataValidation($rentang, $v);
    }

    /** @param list<list<mixed>> $data */
    private function tulisTabel(Worksheet $sheet, array $judul, array $data, array $lebar): void
    {
        foreach ($judul as $k => $teks) {
            $huruf = Coordinate::stringFromColumnIndex($k + 1);
            $sheet->setCellValueExplicit($huruf . '1', $teks, DataType::TYPE_STRING);
            $sheet->getColumnDimension($huruf)->setWidth($lebar[$k] ?? 16);
        }
        $ujung = Coordinate::stringFromColumnIndex(count($judul)) . '1';
        $sheet->getStyle('A1:' . $ujung)->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $ujung)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ABU);

        foreach ($data as $i => $isi) {
            foreach (array_values($isi) as $k => $nilai) {
                if ($nilai === null || $nilai === '') {
                    continue;
                }
                $sel = Coordinate::stringFromColumnIndex($k + 1) . ($i + 2);
                if (is_int($nilai) || is_float($nilai)) {
                    $sheet->setCellValue($sel, $nilai);
                } else {
                    $sheet->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
                }
            }
        }
        $sheet->freezePane('A2');
    }
}
