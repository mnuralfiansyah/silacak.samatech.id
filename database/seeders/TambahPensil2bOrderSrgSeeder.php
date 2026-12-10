<?php

namespace Database\Seeders;

use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Order sekolah proyek srg (108 sekolah, 3.024 siswa, diimport 7 Desember 2026) tersimpan tanpa
 * PENSIL 2B, padahal paket alat tulis berisi 1 pack pensil per siswa (rekap: 3.024 pack). Barang
 * paket lainnya (buku tulis, pulpen, penggaris, rautan) sudah lengkap.
 *
 * Seeder ini menambahkan PENSIL 2B ke setiap order srg yang berisi paket alat tulis (barang lain
 * sekategori dengan pensil) tapi belum ada PENSIL 2B-nya: qty = jumlah siswa order, satuan dan
 * harga dari master barang, dan jumlah_qty order ikut naik. Order yang sudah ada PENSIL 2B-nya
 * dilewati, jadi aman dijalankan ulang. Semuanya satu transaksi dan tercatat di tabel audits
 * dengan tag TAG.
 *
 * Dijalankan oleh migration 2026_12_10_000001_tambah_pensil_2b_order_sekolah_srg. Bisa juga manual:
 *   php artisan db:seed --class=TambahPensil2bOrderSrgSeeder
 */
class TambahPensil2bOrderSrgSeeder extends Seeder
{
    public const TAG = 'tambah-pensil-2b-srg-2026-12-10';

    private const PROYEK = 'srg';

    private const BARANG = 'PENSIL 2B';

    public function run(): void
    {
        $hasil = $this->terapkan();
        $this->command?->info($hasil === null
            ? 'Proyek ' . self::PROYEK . ' atau barang ' . self::BARANG . ' tidak ada di database ini, dilewati.'
            : self::ringkasan($hasil));
    }

    /**
     * Tambahkan PENSIL 2B ke order srg yang belum punya. Null bila proyek srg atau barang
     * PENSIL 2B tidak ada (instalasi lain, database testing).
     *
     * @return array{order: int, qty: int, dilewati: list<string>}|null
     */
    public function terapkan(): ?array
    {
        $pensil = $this->pensil();
        if ($pensil === null) {
            return null;
        }

        return DB::transaction(function () use ($pensil) {
            $orders = DB::table('customer_orders as co')
                ->where('co.proyek_id', $pensil->proyek_id)
                ->whereNull('co.deleted_at')
                ->whereExists(fn ($q) => $q->from('customer_order_barangs as cob')
                    ->join('barangs as b', 'b.id', '=', 'cob.barang_id')
                    ->whereColumn('cob.customer_order_id', 'co.id')
                    ->whereNull('cob.deleted_at')
                    ->where('b.kategori_barang_id', $pensil->kategori_barang_id))
                ->whereNotExists(fn ($q) => $q->from('customer_order_barangs as cob')
                    ->whereColumn('cob.customer_order_id', 'co.id')
                    ->whereNull('cob.deleted_at')
                    ->where('cob.barang_id', $pensil->id))
                ->orderBy('co.id')
                ->lockForUpdate()
                ->get(['co.id', 'co.nomor', 'co.nama_customer', 'co.jumlah_siswa', 'co.jumlah_qty']);

            $hasil = ['order' => 0, 'qty' => 0, 'dilewati' => []];
            $sekarang = now();
            foreach ($orders as $order) {
                $qty = (int) $order->jumlah_siswa;
                if ($qty <= 0) {
                    $hasil['dilewati'][] = $order->nomor . ' ' . $order->nama_customer . ' (jumlah siswa 0)';

                    continue;
                }

                $nilai = [
                    'customer_order_id' => (int) $order->id,
                    'barang_id' => (int) $pensil->id,
                    'barang_varian_id' => null,
                    'parent_id' => null,
                    'qty' => $qty,
                    'satuan' => $pensil->satuan,
                    'harga' => (int) ($pensil->harga ?? 0),
                ];
                $id = DB::table('customer_order_barangs')->insertGetId($nilai + ['created_at' => $sekarang, 'updated_at' => $sekarang]);
                $this->audit(CustomerOrderBarang::class, $id, 'created', [], $nilai + ['id' => $id]);
                $this->ubahJumlahQty((int) $order->id, (int) $order->jumlah_qty, $qty);

                $hasil['order']++;
                $hasil['qty'] += $qty;
            }

            return $hasil;
        }, 3);
    }

    /**
     * Balik terapkan() (down migration): PENSIL 2B yang ditambahkan seeder ini dihapus (soft
     * delete) dan jumlah_qty order diturunkan lagi. Ditolak bila pensilnya sudah masuk sorting.
     *
     * @return int jumlah baris yang dihapus
     */
    public function batalkan(): int
    {
        return DB::transaction(function () {
            $ids = DB::table('audits')->where('tags', self::TAG)->where('event', 'created')
                ->where('auditable_type', CustomerOrderBarang::class)->pluck('auditable_id');
            $baris = $ids->isEmpty() ? collect() : DB::table('customer_order_barangs')->whereIn('id', $ids)
                ->whereNull('deleted_at')->lockForUpdate()->get(['id', 'customer_order_id', 'qty']);
            if ($baris->isEmpty()) {
                return 0;
            }

            if (DB::table('pengeluaran_barangs')->whereIn('customer_order_barang_id', $baris->pluck('id'))->whereNull('deleted_at')->exists()) {
                throw new RuntimeException(self::BARANG . ' srg tidak dibatalkan: pensilnya sudah masuk sorting. Hapus sortingnya dulu atau biarkan.');
            }

            $sekarang = now();
            foreach ($baris as $b) {
                DB::table('customer_order_barangs')->where('id', $b->id)->update(['deleted_at' => $sekarang, 'updated_at' => $sekarang]);
                $this->audit(CustomerOrderBarang::class, (int) $b->id, 'deleted', ['qty' => (int) $b->qty], []);
                $lama = (int) DB::table('customer_orders')->where('id', $b->customer_order_id)->value('jumlah_qty');
                $this->ubahJumlahQty((int) $b->customer_order_id, $lama, -(int) $b->qty);
            }

            return $baris->count();
        }, 3);
    }

    /** @param  array{order: int, qty: int, dilewati: list<string>}  $hasil */
    public static function ringkasan(array $hasil): string
    {
        $teks = $hasil['order'] > 0
            ? self::BARANG . ' ditambahkan ke ' . $hasil['order'] . ' order sekolah ' . self::PROYEK . ', total ' . $hasil['qty'] . '.'
            : 'Semua order sekolah ' . self::PROYEK . ' yang berisi alat tulis sudah ada ' . self::BARANG . '-nya.';

        return $teks . ($hasil['dilewati'] ? ' Dilewati: ' . implode('; ', $hasil['dilewati']) . '.' : '');
    }

    private function pensil(): ?object
    {
        $schema = DB::getSchemaBuilder();
        if (! $schema->hasTable('proyeks') || ! $schema->hasTable('customer_orders')) {
            return null;
        }
        $proyekId = DB::table('proyeks')->where('kode', self::PROYEK)->whereNull('deleted_at')->value('id');
        if ($proyekId === null) {
            return null;
        }

        $pensil = DB::table('barangs')->where('proyek_id', $proyekId)->whereNull('deleted_at')
            ->whereRaw('UPPER(TRIM(nama_barang)) = ?', [self::BARANG])
            ->get(['id', 'proyek_id', 'kategori_barang_id', 'satuan', 'harga']);
        if ($pensil->count() > 1) {
            throw new RuntimeException('Barang ' . self::BARANG . ' di proyek ' . self::PROYEK . ' ada ' . $pensil->count()
                . ' (ID ' . $pensil->pluck('id')->implode(', ') . '). Rapikan master barang dulu.');
        }
        if ($pensil->isNotEmpty() && $pensil->first()->kategori_barang_id === null) {
            throw new RuntimeException('Barang ' . self::BARANG . ' di proyek ' . self::PROYEK . ' belum berkategori; isi kategori Alat Tulis Sekolah dulu.');
        }

        return $pensil->first();
    }

    private function ubahJumlahQty(int $orderId, int $lama, int $selisih): void
    {
        $baru = max($lama + $selisih, 0);
        DB::table('customer_orders')->where('id', $orderId)->update(['jumlah_qty' => $baru, 'updated_at' => now()]);
        $this->audit(CustomerOrder::class, $orderId, 'updated', ['jumlah_qty' => $lama], ['jumlah_qty' => $baru]);
    }

    private function audit(string $model, int $id, string $event, array $lama, array $baru): void
    {
        DB::table('audits')->insert([
            'user_type' => null, 'user_id' => null, 'event' => $event,
            'auditable_type' => $model, 'auditable_id' => $id,
            'old_values' => json_encode($lama, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($baru, JSON_THROW_ON_ERROR),
            'url' => 'console', 'tags' => self::TAG, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
