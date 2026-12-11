<?php

namespace App\Services;

use App\Models\CustomerOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Status order sekolah untuk proyek bertipe rakitan (Proyek::TIPE_RAKITAN, sekarang kubar):
 * meja dan kursi dikirim lalu dirakit di sekolah. Order proyek standar (srg) tidak pernah
 * lewat sini; aturannya tetap di CustomerOrderReportStatusService.
 *
 * Tahap dicek dari yang paling akhir:
 * - Selesai: berita acara yang diunggah sekolah sudah divalidasi admin. Kelengkapan barang
 *   dijamin oleh isi berita acara, jadi surat jalan tidak diperiksa lagi.
 * - Tiba di Sekolah: qty setiap barang sudah ada di surat jalan yang diverifikasi dan sudah
 *   diterima (diselesaikan kurir).
 * - Pengiriman: qty setiap barang sudah ada di surat jalan yang diverifikasi.
 * - Antrian: selain itu, termasuk order yang baru sebagian masuk surat jalan terverifikasi.
 *
 * Kunci statusnya sama dengan proyek standar (menunggu_sorting, sorting, proses_kirim,
 * selesai) supaya filter, kartu, dan URL laporan tetap satu; yang beda hanya aturan dan
 * labelnya. Qty dibandingkan per barang dan varian di level terkecil (baris varian bila ada,
 * selain itu baris induknya). Kelebihan satu barang tidak menutup kekurangan barang lain.
 */
class StatusOrderRakitanService
{
    public const LABEL = [
        RingkasanOrderSekolahService::MENUNGGU_SORTING => 'Antrian',
        RingkasanOrderSekolahService::SORTING => 'Pengiriman',
        RingkasanOrderSekolahService::PROSES_KIRIM => 'Tiba di Sekolah',
        RingkasanOrderSekolahService::SELESAI => 'Selesai',
    ];

    /** Ikon Font Awesome setiap tahap. */
    public const IKON = [
        RingkasanOrderSekolahService::MENUNGGU_SORTING => 'fa-clock',
        RingkasanOrderSekolahService::SORTING => 'fa-truck',
        RingkasanOrderSekolahService::PROSES_KIRIM => 'fa-school',
        RingkasanOrderSekolahService::SELESAI => 'fa-check-circle',
    ];

    /** Jumlah order per putaran hitung, supaya daftar id di kueri tidak terlalu panjang. */
    private const ORDER_PER_PUTARAN = 500;

    /**
     * Status setiap order. Order yang tidak ada atau sudah dihapus dilewati.
     *
     * @param  iterable<int>  $orderIds
     * @return array<int, string> id order => kunci status
     */
    public function statusPerOrder(iterable $orderIds): array
    {
        $hasil = [];
        foreach ($this->hitung($orderIds) as $id => $angka) {
            $hasil[$id] = match (true) {
                $angka['berita_acara'] => RingkasanOrderSekolahService::SELESAI,
                $angka['diterima_lengkap'] => RingkasanOrderSekolahService::PROSES_KIRIM,
                $angka['dikirim_lengkap'] => RingkasanOrderSekolahService::SORTING,
                default => RingkasanOrderSekolahService::MENUNGGU_SORTING,
            };
        }

        return $hasil;
    }

    /**
     * Angka panel Progres Pengiriman: qty order, qty yang sudah ada di surat jalan terverifikasi
     * (per barang paling banyak sebesar qty ordernya), sisa, dan jumlah sekolah yang
     * pengirimannya sudah 100%.
     *
     * @return array{order: int, sudah: int, sisa: int, sekolah: array{lengkap: int, semua: int}}
     */
    public function progresPengiriman(Builder $orders): array
    {
        $hasil = ['order' => 0, 'sudah' => 0, 'sisa' => 0, 'sekolah' => ['lengkap' => 0, 'semua' => 0]];

        foreach ($this->hitung((clone $orders)->pluck('customer_orders.id')) as $angka) {
            $hasil['order'] += $angka['order'];
            $hasil['sudah'] += $angka['dikirim'];
            $hasil['sekolah']['semua']++;
            if ($angka['dikirim_lengkap']) {
                $hasil['sekolah']['lengkap']++;
            }
        }
        $hasil['sisa'] = $hasil['order'] - $hasil['sudah'];

        return $hasil;
    }

    /**
     * Isi status order rakitan di daftar sekaligus, supaya badge di setiap baris tidak
     * menghitung sendiri. Order proyek standar di daftar dibiarkan.
     *
     * @param  iterable<CustomerOrder>  $orders
     */
    public function isiStatus(iterable $orders): void
    {
        $rakitan = collect($orders)->filter(fn (CustomerOrder $order) => $order->isRakitan());
        if ($rakitan->isEmpty()) {
            return;
        }

        $status = $this->statusPerOrder($rakitan->pluck('id'));
        foreach ($rakitan as $order) {
            $order->pakaiStatusRakitan($status[(int) $order->id] ?? RingkasanOrderSekolahService::MENUNGGU_SORTING);
        }
    }

    /**
     * Angka setiap order: total qty order, qty di surat jalan terverifikasi dan yang sudah
     * diterima (keduanya per barang dibatasi qty order), serta status berita acaranya.
     *
     * @param  iterable<int>  $orderIds
     * @return array<int, array{order: int, dikirim: int, diterima: int, dikirim_lengkap: bool, diterima_lengkap: bool, berita_acara: bool}>
     */
    private function hitung(iterable $orderIds): array
    {
        $ids = collect($orderIds)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $hasil = [];

        foreach ($ids->chunk(self::ORDER_PER_PUTARAN) as $putaran) {
            $putaran = $putaran->values()->all();
            $orders = DB::table('customer_orders')
                ->whereIn('id', $putaran)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'bukti_terima_uploaded_at', 'bukti_terima_validated_at']);
            if ($orders->isEmpty()) {
                continue;
            }

            $qty = [];
            foreach ($this->qtyOrder($putaran) as $row) {
                $this->tambah($qty, $row, 'order');
            }
            foreach ($this->qtyDiSuratJalan($putaran, hanyaDiterima: false) as $row) {
                $this->tambah($qty, $row, 'dikirim');
            }
            foreach ($this->qtyDiSuratJalan($putaran, hanyaDiterima: true) as $row) {
                $this->tambah($qty, $row, 'diterima');
            }

            foreach ($orders as $order) {
                $id = (int) $order->id;
                $angka = ['order' => 0, 'dikirim' => 0, 'diterima' => 0];
                foreach ($qty[$id] ?? [] as $barang) {
                    if ($barang['order'] <= 0) {
                        continue; // barang yang tidak dipesan tidak menambah progres
                    }
                    // Dibatasi 0..qty order: qty sorting minus (data koreksi) tidak mengurangi progres.
                    $angka['order'] += $barang['order'];
                    $angka['dikirim'] += max(0, min($barang['order'], $barang['dikirim']));
                    $angka['diterima'] += max(0, min($barang['order'], $barang['diterima']));
                }

                $hasil[$id] = $angka + [
                    'dikirim_lengkap' => $angka['order'] > 0 && $angka['dikirim'] === $angka['order'],
                    'diterima_lengkap' => $angka['order'] > 0 && $angka['diterima'] === $angka['order'],
                    'berita_acara' => $order->bukti_terima_uploaded_at !== null && $order->bukti_terima_validated_at !== null,
                ];
            }
        }

        return $hasil;
    }

    private function tambah(array &$qty, object $row, string $kolom): void
    {
        $barang = $row->barang_id . '|' . $row->barang_varian_id;
        $qty[(int) $row->customer_order_id][$barang] ??= ['order' => 0, 'dikirim' => 0, 'diterima' => 0];
        $qty[(int) $row->customer_order_id][$barang][$kolom] += (int) $row->qty;
    }

    /** Qty order di level terkecil per order, barang, dan varian. */
    private function qtyOrder(array $orderIds): Collection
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
     * Qty sorting di level terkecil per order, barang, dan varian yang sudah masuk surat jalan
     * aktif yang diverifikasi; bila $hanyaDiterima, surat jalannya juga harus sudah diterima.
     * Surat jalan lama (sebelum ada pivot) menunjuk satu baris pengeluaran tanpa id order.
     */
    private function qtyDiSuratJalan(array $orderIds, bool $hanyaDiterima): Collection
    {
        $indukBeranak = DB::table('pengeluaran_barangs')
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();
        $syarat = fn ($query, string $sj) => $query
            ->whereNull("{$sj}.deleted_at")
            ->where("{$sj}.is_verifikasi", 1)
            ->when($hanyaDiterima, fn ($diterima) => $diterima->where("{$sj}.is_terima", true));

        return DB::table('pengeluaran_barangs as pb')
            ->join('pengeluarans as p', 'p.id', '=', 'pb.pengeluaran_id')
            ->leftJoinSub($indukBeranak, 'pb_induk_beranak', 'pb_induk_beranak.parent_id', '=', 'pb.id')
            ->whereIn('p.customer_order_id', $orderIds)
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNull('pb_induk_beranak.parent_id')
            ->where(fn ($query) => $query
                ->whereExists(fn ($sub) => $syarat(
                    $sub->selectRaw('1')
                        ->from('surat_jalan_customer_pengeluaran as sjp')
                        ->join('surat_jalan_customers as sj', 'sj.id', '=', 'sjp.surat_jalan_customer_id')
                        ->whereColumn('sjp.pengeluaran_id', 'p.id'),
                    'sj'
                ))
                ->orWhereExists(fn ($sub) => $syarat(
                    $sub->selectRaw('1')
                        ->from('surat_jalan_customers as sj_lama')
                        ->join('pengeluaran_barangs as pb_lama', 'pb_lama.id', '=', 'sj_lama.pengeluaran_barang_id')
                        ->whereColumn('pb_lama.pengeluaran_id', 'p.id')
                        ->whereNull('pb_lama.deleted_at')
                        ->whereNull('sj_lama.customer_order_id'),
                    'sj_lama'
                )))
            ->groupBy('p.customer_order_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->select('p.customer_order_id', 'pb.barang_id', 'pb.barang_varian_id')
            ->selectRaw('COALESCE(SUM(pb.qty), 0) as qty')
            ->get();
    }
}
