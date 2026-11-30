<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\Pengeluaran;
use App\Models\PengeluaranBarang;
use App\Models\ReportStokPosView;
use App\Models\StokBarang;
use App\Models\User;
use App\Services\RingkasanOrderSekolahService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SMK Negeri 15 Samarinda sudah menerima semua barangnya, tapi 439 pcs di antaranya belum
 * tercatat di sorting maupun surat jalan. Baris sorting barang itu dulu dinolkan oleh
 * PerbaikiPengeluaranTerkirim9SekolahSeeder karena waktu itu memang belum terkirim, dan
 * stoknya dikembalikan ke gudang.
 *
 * Seeder ini mengembalikan baris-baris itu ke sorting dan surat jalan asalnya (yang sudah
 * diverifikasi dan diterima sekolah), lalu memotong stoknya lagi seperti saat sorting
 * diverifikasi. Hasilnya order sekolah ini Selesai dan qty-nya klop dengan order.
 *
 * Datanya ditanam di konstanta BARANG dan dicocokkan dulu dengan database. Bila sudah
 * lengkap, tidak ada yang diubah; bila kekurangannya tidak sama dengan angka di sini,
 * seeder berhenti tanpa mengubah apa pun.
 *
 * Dijalankan oleh migration 2026_10_03_000001_selesaikan_barang_smkn_15_samarinda.
 * Bisa juga manual:
 *   php artisan db:seed --class=SelesaikanBarangSmkn15SamarindaSeeder
 *   SEEDER_DRY_RUN=true php artisan db:seed --class=SelesaikanBarangSmkn15SamarindaSeeder
 */
class SelesaikanBarangSmkn15SamarindaSeeder extends Seeder
{
    private const NAMA_SEKOLAH = 'SMK Negeri 15 Samarinda';

    /** Penanda di keterangan kartu stok, dipakai untuk membatalkan. */
    private const PENANDA_STOK = 'SMKN 15 Samarinda terkirim lengkap';

    /**
     * Barang yang belum masuk sorting dan surat jalan: [nama barang, qty].
     * Qty order 4.080, yang sudah tercatat 3.641, kurang 439.
     */
    private const BARANG = [
        ['BAJU SMK - PANJANG - UK. S', 7],
        ['BAJU SMK - PANJANG - UK. XL', 129],
        ['CELANA SMK - PANJANG - UK. S', 2],
        ['CELANA SMK - PANJANG - UK. L', 123],
        ['CELANA SMK - PANJANG - UK. XL', 90],
        ['ROK SMK - PANJANG - UK. L', 88],
    ];

    public function run(): void
    {
        $this->terapkan(filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * Kembalikan barang yang kurang ke sorting dan surat jalan sekolah ini. Database tanpa
     * sekolah ini (misalnya database test) dilewati.
     */
    public function terapkan(bool $dryRun = false): void
    {
        $sekolah = Customer::where('nama_customer', self::NAMA_SEKOLAH)->get();
        if ($sekolah->isEmpty()) {
            $this->command?->warn(self::NAMA_SEKOLAH . ' tidak ada di database ini, dilewati.');

            return;
        }
        if ($sekolah->count() > 1) {
            throw new RuntimeException('Ada ' . $sekolah->count() . ' sekolah bernama ' . self::NAMA_SEKOLAH . '; periksa manual.');
        }

        $userId = User::where('email', 'superadmin@superadmin.com')->value('id') ?? User::min('id');
        $diubah = 0;

        DB::beginTransaction();
        try {
            $diubah = $this->kembalikanBarang($sekolah->first(), $userId);
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        if ($dryRun) {
            $this->command?->warn('DRY RUN: semua perubahan dibatalkan.');
        } elseif ($diubah > 0) {
            ReportStokPosView::generate();
        }
    }

    /**
     * Batalkan terapkan(): qty baris sorting diturunkan lagi (yang jadi 0 dihapus seperti
     * semula) dan potongan stoknya dihapus.
     */
    public function batalkan(): void
    {
        $catatanStok = StokBarang::where('ref_model', PengeluaranBarang::class)
            ->where('keterangan', 'like', '% - ' . self::PENANDA_STOK)
            ->get();
        if ($catatanStok->isEmpty()) {
            return;
        }

        $userId = User::where('email', 'superadmin@superadmin.com')->value('id') ?? User::min('id');

        DB::transaction(function () use ($catatanStok, $userId) {
            foreach ($catatanStok as $catatan) {
                $baris = PengeluaranBarang::withTrashed()->find($catatan->ref_id);
                if ($baris) {
                    // Qty potongan stok bernilai negatif, sebesar qty yang dikembalikan.
                    $baris->qty = max((int) $baris->qty + (int) $catatan->qty, 0);
                    $baris->last_updated_by = $userId;
                    if ($baris->qty === 0 && ! $baris->trashed()) {
                        $baris->deleted_by = $userId;
                        $baris->save();
                        $baris->delete();
                    } else {
                        $baris->save();
                    }
                }

                $catatan->deleted_by = $userId;
                $catatan->save();
                $catatan->delete();
            }
        });

        ReportStokPosView::generate();
    }

    /**
     * @return int jumlah baris sorting yang dikembalikan
     */
    private function kembalikanBarang(Customer $sekolah, ?int $userId): int
    {
        $orders = CustomerOrder::where('customer_id', $sekolah->id)->get();
        if ($orders->count() !== 1) {
            throw new RuntimeException(self::NAMA_SEKOLAH . ' punya ' . $orders->count() . ' order; seeder ini hanya untuk satu order.');
        }
        $order = $orders->first();

        // Satu order idealnya satu surat jalan; kalau lebih, pakai yang terbaru.
        $suratJalan = $order->suratJalanCustomers()->orderByDesc('tanggal')->orderByDesc('id')->first();
        if (! $suratJalan || ! $suratJalan->is_verifikasi || ! $suratJalan->is_terima) {
            throw new RuntimeException(self::NAMA_SEKOLAH . ': surat jalan terbarunya tidak ada atau belum diverifikasi dan diterima.');
        }

        /** @var Collection<int, Pengeluaran> $pengeluarans */
        $pengeluarans = Pengeluaran::where('customer_order_id', $order->id)->get()->keyBy('id');
        $diSuratJalan = DB::table('surat_jalan_customer_pengeluaran')
            ->where('surat_jalan_customer_id', $suratJalan->id)
            ->pluck('pengeluaran_id')
            ->map(fn ($id) => (int) $id);
        $pengeluaranLain = $pengeluarans->keys()->diff($diSuratJalan);
        if ($pengeluaranLain->isNotEmpty() || $pengeluarans->contains(fn (Pengeluaran $p) => ! $p->is_verified)) {
            throw new RuntimeException(self::NAMA_SEKOLAH . ': ada sorting yang belum diverifikasi atau belum masuk surat jalan ' . $suratJalan->nomor_surat_jalan . '; periksa manual.');
        }

        $this->command?->info(self::NAMA_SEKOLAH . ' (order ' . $order->id . ') - SJ ' . $suratJalan->nomor_surat_jalan);

        $diubah = 0;
        $qtyDikembalikan = 0;
        foreach (self::BARANG as [$namaBarang, $qty]) {
            $barang = Barang::where('nama_barang', $namaBarang)->get();
            if ($barang->count() !== 1) {
                throw new RuntimeException('Barang "' . $namaBarang . '" ada ' . $barang->count() . ' di master barang; periksa manual.');
            }
            $barangId = $barang->first()->id;

            $qtyOrder = (int) CustomerOrderBarang::where('customer_order_id', $order->id)
                ->where('barang_id', $barangId)
                ->whereDoesntHave('varian')
                ->sum('qty');
            $semuaBaris = PengeluaranBarang::withTrashed()
                ->whereIn('pengeluaran_id', $pengeluarans->keys())
                ->where('barang_id', $barangId)
                ->whereDoesntHave('children')
                ->orderByDesc('id')
                ->get();
            $tercatat = (int) $semuaBaris->reject->trashed()->sum('qty');
            $kurang = $qtyOrder - $tercatat;

            if ($kurang === 0) {
                $this->command?->line(sprintf('  %-32s sudah lengkap (%d)', $namaBarang, $qtyOrder));

                continue;
            }
            if ($kurang !== $qty) {
                throw new RuntimeException(sprintf(
                    '%s: %s order %d, tercatat %d, kurang %d, padahal seeder mengisi %d; tidak ada yang diubah.',
                    self::NAMA_SEKOLAH, $namaBarang, $qtyOrder, $tercatat, $kurang, $qty
                ));
            }

            // Tambahkan ke baris yang masih aktif; bila semuanya sudah dihapus, pulihkan yang terakhir.
            $baris = $semuaBaris->first(fn (PengeluaranBarang $row) => ! $row->trashed()) ?? $semuaBaris->first();
            if (! $baris) {
                throw new RuntimeException(self::NAMA_SEKOLAH . ': ' . $namaBarang . ' tidak punya baris sorting untuk dipulihkan; periksa manual.');
            }

            $qtyLama = $baris->trashed() ? 0 : (int) $baris->qty;
            $baris->qty = $qtyLama + $qty;
            $baris->last_updated_by = $userId;
            if ($baris->trashed()) {
                $baris->restore();
            } else {
                $baris->save();
            }

            // Sama seperti saat sorting diverifikasi: stok gudang dipotong sebesar qty-nya.
            $pengeluaran = $pengeluarans->get($baris->pengeluaran_id);
            StokBarang::create([
                'barang_id' => $baris->barang_id,
                'barang_varian_id' => $baris->barang_varian_id,
                'gudang_id' => $pengeluaran->gudang_id,
                'qty' => -$qty,
                'satuan' => $baris->satuan,
                'keterangan' => 'KOREKSI OUT ' . ($pengeluaran->nomor ?? $pengeluaran->id) . ' - ' . self::PENANDA_STOK,
                'ref_model' => PengeluaranBarang::class,
                'ref_id' => $baris->id,
                'created_by' => $userId,
                'last_updated_by' => $userId,
            ]);

            $diubah++;
            $qtyDikembalikan += $qty;
            $this->command?->line(sprintf('  %-32s %5d -> %-5d (%s)', $namaBarang, $qtyLama, $baris->qty, $pengeluaran->nomor));
        }

        if ($diubah === 0) {
            $this->command?->info('Semua barang sudah lengkap, tidak ada yang diubah.');

            return 0;
        }

        // Surat jalannya sudah diterima; samakan status order seperti halaman laporan.
        if ($order->diterima_at === null) {
            $order->forceFill(['diterima_at' => now()])->save();
        }

        $periksa = app(RingkasanOrderSekolahService::class)->periksaQty([$order->id])[$order->id] ?? null;
        if (! ($periksa['klop'] ?? false)) {
            throw new RuntimeException(self::NAMA_SEKOLAH . ' belum klop setelah diperbaiki (' . json_encode($periksa) . '); tidak ada yang diubah.');
        }

        $this->command?->info(sprintf(
            'Dikembalikan %d baris, %d pcs. Diterima sekolah %s dari %s: klop.',
            $diubah, $qtyDikembalikan, number_format($periksa['diterima'], 0, ',', '.'), number_format($periksa['order'], 0, ',', '.')
        ));

        return $diubah;
    }
}
