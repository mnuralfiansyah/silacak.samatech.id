<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SatuanBarangLama
{
    // Kolom satuan adalah snapshot teks, bukan foreign key ke master.
    public const TABEL = [
        'barangs', 'purchase_order_barangs', 'receiving_barangs',
        'customer_order_barangs', 'pengeluaran_barangs', 'stok_barangs',
        'pengeluaran_antar_gudang_barangs', 'penerimaan_antar_gudang_barangs',
        'ekstra_orders',
    ];

    public static function nilai(): Collection
    {
        $nilai = collect();
        foreach (self::TABEL as $tabel) {
            // Tanpa scope proyek/penyedia/soft delete: histori juga harus terlindungi.
            $nilai = $nilai->merge(DB::table($tabel)->whereNotNull('satuan')->distinct()->pluck('satuan'));
        }

        return $nilai->filter(fn ($nama) => trim($nama) !== '')->unique()->values();
    }

    public static function digunakan(string $nama): bool
    {
        foreach (self::TABEL as $tabel) {
            if (DB::table($tabel)->whereRaw('LOWER(TRIM(satuan)) = ?', [mb_strtolower(trim($nama))])->exists()) {
                return true;
            }
        }

        return false;
    }

    public static function sinkronkan(): Collection
    {
        $nilai = self::nilai();
        // Tidak pernah menulis ulang satuan barang/transaksi, qty, atau harga.
        foreach ($nilai->map(fn ($nama) => trim($nama))->unique() as $nama) {
            $query = DB::table('satuan_barangs')->whereRaw('LOWER(TRIM(nama_satuan)) = ?', [mb_strtolower($nama)]);
            $master = $query->first();
            if (! $master) {
                DB::table('satuan_barangs')->insertOrIgnore([
                    'nama_satuan' => $nama, 'created_at' => now(), 'updated_at' => now(),
                ]);
            } elseif ($master->deleted_at !== null) {
                // Data lama masih memakainya: pulihkan agar validasi tidak memblokir edit.
                DB::table('satuan_barangs')->where('id', $master->id)->update([
                    'deleted_at' => null, 'deleted_by' => null, 'updated_at' => now(),
                ]);
            }
        }

        return $nilai;
    }
}
