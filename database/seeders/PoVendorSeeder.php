<?php

namespace Database\Seeders;

use App\Models\PurchaseOrder;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PoVendorSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     *
     * Sama seperti PoVendorSlbSeeder (1 Vendor + 1 PO per KATEGORI barang),
     * tapi qty per barang TIDAK di-hardcode. Qty diambil langsung dari
     * data transaksi customer_order_siswa_items, di-GROUP BY per barang_id
     * (bukan cuma per kategori) supaya PO tetap punya rincian per
     * varian/ukuran seperti sebelumnya.
     *
     * Total qty per kategori dari query ini akan sama dengan hasil query
     * yang kamu kasih:
     *   Sabuk 28307, Topi 18344, Jilbab 9963, Sepatu 28307, Tas 28307,
     *   Baju 28307, Celana 16871, Rok 11436, Kaos Kaki 28307, Dasi 28307
     *
     * Mapping nama_vendor per kategori disamakan dengan PoVendorSlbSeeder:
     *   - Baju, Celana, Rok, Jilbab, Topi, Dasi -> AAA
     *   - Tas                                    -> BBB
     *   - Sepatu                                 -> CCC
     *   - Kaos Kaki                               -> DDD
     *   - Sabuk                                   -> EEE
     *
     * PENTING - baca sebelum jalanin:
     * - `nomor` PO memakai nama kategori persis seperti PoVendorSlbSeeder
     *   (mis. "Baju", "Rok", dst). Kalau seeder ini dijalankan BERSAMAAN
     *   dengan PoVendorSlbSeeder, PO dengan nomor yang sama akan saling
     *   timpa (barangs lama dihapus & diganti data seeder yang terakhir
     *   jalan), karena keduanya memakai nomor identik. Kalau mau kedua
     *   seeder hidup berdampingan, ganti baris `$nomor = $namaKategori;`
     *   jadi mis. `$nomor = 'PO-REAL-' . $namaKategori;`.
     * - Kategori "Celana" di data kategori_barangs biasanya nulisnya
     *   "Celana" (bukan "CELANA" seperti catatan di PoVendorSlbSeeder).
     *   Ini dibiarkan mengikuti nama_kategori_barang asli dari tabel
     *   master supaya konsisten.
     * - Sesuaikan kolom Vendor / kolom wajib PurchaseOrder (penyedia_id,
     *   dll) kalau skema tabelmu beda.
     */

    // php artisan db:seed --class=PoVendorSeeder
    public function run(): void
    {
        $vendorMap = [
            'Baju'      => 'AAA',
            'Celana'    => 'AAA',
            'Rok'       => 'AAA',
            'Jilbab'    => 'AAA',
            'Topi'      => 'AAA',
            'Dasi'      => 'AAA',
            'Tas'       => 'BBB',
            'Sepatu'    => 'CCC',
            'Kaos Kaki' => 'DDD',
            'Sabuk'     => 'EEE',
        ];

        // Ambil qty per barang_id (rincian per ukuran/varian), dikelompokkan
        // per kategori. Ini versi "detail" dari query yang kamu kasih -
        // total per kategori tetap sama, tapi qty-nya pecah per barang_id
        // supaya PO punya baris barang seperti seeder sebelumnya.
        $rows = DB::table('customer_order_siswa_items as c')
            ->join('barangs as b', 'b.id', '=', 'c.barang_id')
            ->join('kategori_barangs as kb', 'kb.id', '=', 'b.kategori_barang_id')
            ->select(
                'kb.id as kategori_id',
                'kb.nama_kategori_barang',
                'c.barang_id',
                DB::raw('COUNT(*) as qty')
            )
            ->groupBy('kb.id', 'kb.nama_kategori_barang', 'c.barang_id')
            ->orderBy('kb.id')
            ->orderBy('c.barang_id')
            ->get()
            ->groupBy('nama_kategori_barang');

        foreach ($rows as $namaKategori => $items) {
            $vendorName = $vendorMap[$namaKategori] ?? null;

            if (!$vendorName) {
                print_r(['Kategori tidak ada di mapping vendor, lewati.']);
                // Kategori tidak ada di mapping vendor, lewati.
                exit;
            }

            DB::transaction(function () use ($namaKategori, $vendorName, $items) {

                // Buat / ambil vendor
                $vendor = Vendor::firstOrCreate(
                    ['nama_vendor' => $vendorName]
                );

                $nomor = $namaKategori; // samakan gaya dengan PoVendorSlbSeeder

                // Hindari duplikat jika seeder dijalankan berkali-kali
                $po = PurchaseOrder::where('nomor', $nomor)->first();
                if ($po) {
                    // bersihkan detail lama sebelum re-seed
                    $po->barangs()->forceDelete();
                } else {
                    $po = new PurchaseOrder();
                }

                $po->penyedia_id          = null; // sesuaikan jika wajib
                $po->nomor                = $nomor;
                $po->tanggal              = Carbon::now()->toDateString();
                $po->deadline_progress    = null;
                $po->deadline_barang_tiba = null;
                $po->vendor_id            = $vendor->id;
                $po->is_verified          = 1;
                $po->catatan              = 'Seeder otomatis (data real order) - ' . $vendorName;
                $po->status_keterangan  = 'Belum Terima Barang';
                $po->spesifikasi_tambahan = '';
                $po->save();

                $totalQty = 0;

                foreach ($items as $item) {
                    $qty = (int) $item->qty;
                    $totalQty += $qty;

                    $po->barangs()->create([
                        'barang_id'        => $item->barang_id,
                        'barang_varian_id' => null,
                        'qty'              => $qty,
                        'satuan'           => 'PCS',
                        'harga'            => 0,
                        'parent_id'        => null,
                    ]);
                }

                $po->update(['jumlah_qty' => $totalQty]);
            });
        }
    }
}