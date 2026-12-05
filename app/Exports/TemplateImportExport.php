<?php

namespace App\Exports;

use App\Imports\Master\ImportMaster;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Semua sel ditulis sebagai teks (StringValueBinder) supaya contoh "0812..." dan kode "63.71" tidak
 * berubah jadi angka.
 *
 * Template import master data, dibuat dari definisi kolom kelas import-nya sehingga selalu sama
 * dengan yang dibaca saat import:
 *  - sheet "Data <nama>": baris judul (kuning = wajib, biru = opsional, keterangan di komentar sel),
 *    kolom nomor/kode berformat teks, dan pilihan dropdown untuk kolom yang punya referensi;
 *  - sheet "Petunjuk": cara mengisi dan daftar kolom;
 *  - sheet "Referensi <x>": daftar pilihan milik user yang login (misalnya ekspedisi untuk kurir).
 * Sheet Petunjuk dan Referensi dilewati saat import.
 */
class TemplateImportExport implements WithMultipleSheets
{
    use Exportable;

    /** Baris yang diberi format teks dan dropdown. */
    public const BARIS_TERAKHIR = 1000;

    public function __construct(private ImportMaster $import)
    {
    }

    public static function judulSheetData(ImportMaster $import): string
    {
        return mb_substr('Data ' . $import->nama(), 0, 31);
    }

    public static function judulSheetReferensi(string $kunci): string
    {
        return mb_substr(ImportMaster::AWALAN_SHEET_REFERENSI . ucwords(str_replace('_', ' ', $kunci)), 0, 31);
    }

    public function sheets(): array
    {
        $import = $this->import;
        $referensi = $import->referensi();

        $sheets = [$this->sheetData($import, $referensi), $this->sheetPetunjuk($import)];
        foreach ($referensi as $kunci => $isi) {
            $sheets[] = $this->sheetReferensi(self::judulSheetReferensi($kunci), $isi['judul'], $isi['nilai']);
        }

        return $sheets;
    }

    private function sheetData(ImportMaster $import, array $referensi): object
    {
        return new class($import, $referensi) extends StringValueBinder implements FromArray, WithTitle, WithEvents, WithCustomValueBinder
        {
            public function __construct(private ImportMaster $import, private array $referensi)
            {
            }

            public function array(): array
            {
                return [$this->import->judulTemplate()];
            }

            public function title(): string
            {
                return TemplateImportExport::judulSheetData($this->import);
            }

            public function registerEvents(): array
            {
                return [AfterSheet::class => function (AfterSheet $event) {
                    $sheet = $event->sheet->getDelegate();
                    $akhir = TemplateImportExport::BARIS_TERAKHIR;
                    $nomor = 0;

                    foreach ($this->import->kolom() as $k) {
                        $huruf = Coordinate::stringFromColumnIndex(++$nomor);
                        $sel = $huruf . '1';
                        $wajib = ! empty($k['wajib']);

                        $sheet->getStyle($sel)->getFont()->setBold(true);
                        $sheet->getStyle($sel)->getFill()->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB($wajib ? 'FFE699' : 'DDEBF7');
                        $sheet->getColumnDimension($huruf)->setWidth(min(45, max(14, mb_strlen($k['judul']) + 4)));

                        $komentar = ($wajib ? 'WAJIB diisi.' : 'Opsional.')
                            . (filled($k['keterangan'] ?? '') ? "\n" . $k['keterangan'] : '')
                            . (filled($k['contoh'] ?? '') ? "\nContoh: " . $k['contoh'] : '');
                        $sheet->getComment($sel)->setWidth('260pt')->setHeight('90pt')
                            ->getText()->createTextRun($komentar);

                        if (! empty($k['teks'])) {
                            $sheet->getStyle("{$huruf}2:{$huruf}{$akhir}")->getNumberFormat()
                                ->setFormatCode(NumberFormat::FORMAT_TEXT);
                        }

                        $ref = $k['referensi'] ?? null;
                        if ($ref && ! empty($this->referensi[$ref]['nilai'])) {
                            $this->dropdown($sheet, $huruf, $ref, count($this->referensi[$ref]['nilai']), $k['judul']);
                        }
                    }

                    $sheet->freezePane('A2');
                }];
            }

            private function dropdown(Worksheet $sheet, string $huruf, string $ref, int $jumlah, string $judul): void
            {
                $sumber = TemplateImportExport::judulSheetReferensi($ref);
                $validasi = new DataValidation();
                $validasi->setType(DataValidation::TYPE_LIST)
                    ->setErrorStyle(DataValidation::STYLE_WARNING)
                    ->setAllowBlank(true)
                    ->setShowDropDown(true)
                    ->setShowErrorMessage(true)
                    ->setErrorTitle($judul)
                    ->setError('Nilai ini tidak ada di sheet ' . $sumber . '. Tetap pakai?')
                    ->setFormula1(sprintf("'%s'!\$A\$2:\$A\$%d", $sumber, $jumlah + 1));
                $sheet->setDataValidation($huruf . '2:' . $huruf . TemplateImportExport::BARIS_TERAKHIR, $validasi);
            }
        };
    }

    private function sheetPetunjuk(ImportMaster $import): object
    {
        return new class($import) extends StringValueBinder implements FromArray, WithTitle, WithEvents, WithCustomValueBinder
        {
            private int $barisJudulKolom = 0;

            public function __construct(private ImportMaster $import)
            {
            }

            public function title(): string
            {
                return ImportMaster::SHEET_PETUNJUK;
            }

            public function array(): array
            {
                $sheetData = TemplateImportExport::judulSheetData($this->import);
                $baris = [
                    ['PETUNJUK IMPORT ' . mb_strtoupper($this->import->nama())],
                    [],
                    ['1. Isi data di sheet "' . $sheetData . '" mulai baris 2. Jangan ubah judul kolom di baris 1.'],
                    ['2. Judul kuning = wajib diisi, judul biru = boleh dikosongkan. Arahkan mouse ke judul untuk melihat keterangannya.'],
                    ['3. Urutan kolom boleh diubah dan kolom opsional yang tidak dipakai boleh dihapus.'],
                    ['4. Data yang sudah ada akan diperbarui; sel kosong tidak menghapus data yang sudah tersimpan.'],
                    ['5. Baris yang datanya salah dilewati dan dilaporkan setelah import; baris lain tetap tersimpan.'],
                ];
                foreach ($this->import->catatan() as $i => $catatan) {
                    $baris[] = [(6 + $i) . '. ' . $catatan];
                }

                $baris[] = [];
                $baris[] = ['Kolom', 'Wajib', 'Keterangan', 'Contoh'];
                $this->barisJudulKolom = count($baris);

                foreach ($this->import->kolom() as $k) {
                    $baris[] = [
                        $k['judul'],
                        ! empty($k['wajib']) ? 'Ya' : 'Tidak',
                        $k['keterangan'] ?? '',
                        (string) ($k['contoh'] ?? ''),
                    ];
                }

                return $baris;
            }

            public function registerEvents(): array
            {
                return [AfterSheet::class => function (AfterSheet $event) {
                    $sheet = $event->sheet->getDelegate();
                    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
                    $sheet->getStyle("A{$this->barisJudulKolom}:D{$this->barisJudulKolom}")->getFont()->setBold(true);
                    $sheet->getStyle("A{$this->barisJudulKolom}:D{$this->barisJudulKolom}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
                    $sheet->getColumnDimension('A')->setWidth(28);
                    $sheet->getColumnDimension('B')->setWidth(8);
                    $sheet->getColumnDimension('C')->setWidth(80);
                    $sheet->getColumnDimension('D')->setWidth(30);
                    $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                }];
            }
        };
    }

    /** @param list<string> $nilai */
    private function sheetReferensi(string $judulSheet, string $judulKolom, array $nilai): object
    {
        return new class($judulSheet, $judulKolom, $nilai) extends StringValueBinder implements FromArray, WithTitle, WithEvents, WithCustomValueBinder
        {
            public function __construct(private string $judulSheet, private string $judulKolom, private array $nilai)
            {
            }

            public function title(): string
            {
                return $this->judulSheet;
            }

            public function array(): array
            {
                return [[$this->judulKolom], ...array_map(fn ($v) => [(string) $v], $this->nilai)];
            }

            public function registerEvents(): array
            {
                return [AfterSheet::class => function (AfterSheet $event) {
                    $sheet = $event->sheet->getDelegate();
                    $sheet->getStyle('A1')->getFont()->setBold(true);
                    $sheet->getColumnDimension('A')->setWidth(40);
                }];
            }
        };
    }
}
