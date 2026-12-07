<?php

namespace App\Exports;

use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use App\Support\ProyekAktif;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Rekap order sekolah untuk dicocokkan dengan rekap manual (sheet Ringkasan / rekap dinas):
 * satu baris per order, kolom L, P, jumlah siswa, jumlah Data Siswa, lalu qty tiap barang
 * (urutan sama dengan template import: ukuran baju, celana, rok, sepatu, lalu barang lain).
 */
class RekapBarangOrderSekolah
{
    public function __construct(
        private ImportOrderSekolah $import,
        private ?Closure $saringPenyedia = null,
    ) {
    }

    public function namaFile(): string
    {
        $kode = Str::slug((string) (ProyekAktif::proyek()?->kode ?? ''), '_');

        return 'rekap_barang_order_sekolah' . ($kode !== '' ? '_' . $kode : '') . '_' . now()->format('Ymd_His') . '.xlsx';
    }

    public function simpanSementara(): string
    {
        $book = $this->buat();
        $path = tempnam(sys_get_temp_dir(), 'rbo') . '.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return $path;
    }

    public function buat(): Spreadsheet
    {
        $orders = ($this->saringPenyedia ? ($this->saringPenyedia)(CustomerOrder::query()) : CustomerOrder::query())
            ->orderBy('nama_customer')->orderBy('id')
            ->get(['id', 'nomor', 'nama_customer', 'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa']);
        $ids = $orders->pluck('id')->all() ?: [0];

        $qty = [];
        foreach (DB::table('customer_order_barangs')->whereIn('customer_order_id', $ids)->whereNull('parent_id')->whereNull('deleted_at')
            ->groupBy('customer_order_id', 'barang_id')->select('customer_order_id', 'barang_id', DB::raw('SUM(qty) as qty'))->get() as $r) {
            $qty[(int) $r->customer_order_id][(int) $r->barang_id] = (int) $r->qty;
        }
        $dataSiswa = CustomerOrderSiswa::query()->whereIn('customer_order_id', $ids)
            ->groupBy('customer_order_id')->select('customer_order_id', DB::raw('COUNT(*) as n'))->pluck('n', 'customer_order_id');

        $kolom = $this->kolomBarang(collect($qty)->flatMap(fn ($b) => array_keys($b))->unique()->all());

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Rekap Barang');
        $judul = ['No', 'Nomor Order', 'Nama Sekolah', 'L', 'P', 'Jumlah Siswa', 'Data Siswa', ...array_column($kolom, 'judul')];
        foreach ($judul as $i => $teks) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . '1', $teks, DataType::TYPE_STRING);
        }

        $baris = 1;
        $total = array_fill(0, count($judul), 0);
        foreach ($orders as $n => $co) {
            $baris++;
            $isi = [$n + 1, $co->nomor, $co->nama_customer, (int) $co->jumlah_pria, (int) $co->jumlah_wanita, (int) $co->jumlah_siswa,
                (int) ($dataSiswa[$co->id] ?? 0)];
            foreach ($kolom as $k) {
                $isi[] = $qty[$co->id][$k['id']] ?? 0;
            }
            foreach ($isi as $i => $nilai) {
                $sel = Coordinate::stringFromColumnIndex($i + 1) . $baris;
                if (is_int($nilai)) {
                    // Eksplisit angka: value binder global PhpSpreadsheet bisa diganti export lain.
                    if ($nilai !== 0 || $i < 7) {
                        $sheet->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC);
                    }
                    if ($i >= 3) {
                        $total[$i] += $nilai;
                    }
                } else {
                    $sheet->setCellValueExplicit($sel, (string) $nilai, DataType::TYPE_STRING);
                }
            }
        }

        $baris++;
        $sheet->setCellValueExplicit('C' . $baris, 'TOTAL', DataType::TYPE_STRING);
        for ($i = 3; $i < count($judul); $i++) {
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . $baris, $total[$i], DataType::TYPE_NUMERIC);
        }

        $ujung = Coordinate::stringFromColumnIndex(count($judul));
        $sheet->getStyle("A1:{$ujung}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$ujung}1")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A1:{$ujung}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
        $sheet->getStyle("A{$baris}:{$ujung}{$baris}")->getFont()->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(42);
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(36);
        for ($i = 4; $i <= count($judul); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth($i <= 7 ? 8 : 10);
        }
        $sheet->freezePane('D2');
        $sheet->setAutoFilter("A1:{$ujung}" . ($baris - 1));

        return $book;
    }

    /**
     * Kolom barang: urutan template import (ukuran per jenis lalu barang lain), ditambah barang
     * lain yang ada di order tetapi tidak di master saat ini.
     *
     * @return list<array{id: int, judul: string}>
     */
    private function kolomBarang(array $adaDiOrder): array
    {
        $kolom = [];
        $master = $this->import->kolomBarang();
        foreach ($master['ukuran'] as $jenis => $u) {
            foreach ($u['ukuran'] as $ukuran => $id) {
                if ($id) {
                    $kolom[$id] = ['id' => $id, 'judul' => ucfirst($jenis) . ' ' . $ukuran];
                }
            }
        }
        foreach ($master['qty'] as $id => $q) {
            $kolom[$id] = ['id' => $id, 'judul' => $q['judul']];
        }

        $lain = array_diff($adaDiOrder, array_keys($kolom));
        if ($lain) {
            foreach (\App\Models\Barang::withoutGlobalScopes()->whereIn('id', $lain)->orderBy('nama_barang')->get(['id', 'nama_barang']) as $b) {
                $kolom[$b->id] = ['id' => (int) $b->id, 'judul' => $b->nama_barang];
            }
        }

        return array_values($kolom);
    }
}
