<?php

namespace App\Services;

use App\Models\Pengeluaran;
use App\Models\SuratJalanCustomer;
use Illuminate\Support\Facades\DB;

class SuratJalanKoliSyncService
{
    public function syncForSorting(Pengeluaran $sorting): void
    {
        $pivotIds = DB::table('surat_jalan_customer_pengeluaran')
            ->where('pengeluaran_id', $sorting->id)
            ->pluck('surat_jalan_customer_id');

        // Surat jalan lama bisa hanya menyimpan nomor sorting atau satu baris sorting.
        $legacyIds = DB::table('surat_jalan_customers as sj')
            ->whereNull('sj.deleted_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('surat_jalan_customer_pengeluaran as pivot')
                    ->whereColumn('pivot.surat_jalan_customer_id', 'sj.id');
            })
            ->where(function ($query) use ($sorting) {
                $query->where('sj.nomor_pengeluaran_barang', $sorting->nomor)
                    ->orWhereIn('sj.pengeluaran_barang_id', DB::table('pengeluaran_barangs')
                        ->where('pengeluaran_id', $sorting->id)
                        ->whereNull('deleted_at')
                        ->select('id'));
            })
            ->pluck('sj.id');

        foreach ($pivotIds->merge($legacyIds)->unique()->sort() as $suratJalanId) {
            $suratJalan = SuratJalanCustomer::withoutGlobalScope('penyedia_scope')
                ->whereKey($suratJalanId)
                ->lockForUpdate()
                ->first();

            if (! $suratJalan) {
                continue;
            }

            $pivotSortingIds = DB::table('surat_jalan_customer_pengeluaran')
                ->where('surat_jalan_customer_id', $suratJalan->id)
                ->distinct()
                ->pluck('pengeluaran_id');

            if ($pivotSortingIds->isNotEmpty()) {
                $jumlahKoli = (int) DB::table('pengeluarans')
                    ->whereIn('id', $pivotSortingIds)
                    ->whereNull('deleted_at')
                    ->sum('jumlah_koli');
            } else {
                $legacySorting = null;
                if ($suratJalan->nomor_pengeluaran_barang) {
                    $legacySorting = DB::table('pengeluarans')
                        ->where('nomor', $suratJalan->nomor_pengeluaran_barang)
                        ->whereNull('deleted_at')
                        ->first(['id', 'jumlah_koli']);
                }

                if (! $legacySorting && $suratJalan->pengeluaran_barang_id) {
                    $legacySorting = DB::table('pengeluarans as p')
                        ->join('pengeluaran_barangs as pb', 'pb.pengeluaran_id', '=', 'p.id')
                        ->where('pb.id', $suratJalan->pengeluaran_barang_id)
                        ->whereNull('pb.deleted_at')
                        ->whereNull('p.deleted_at')
                        ->first(['p.id', 'p.jumlah_koli']);
                }

                if (! $legacySorting || (int) $legacySorting->id !== (int) $sorting->id) {
                    continue;
                }

                $jumlahKoli = (int) $legacySorting->jumlah_koli;
            }

            if ($suratJalan->jumlah_koli !== $jumlahKoli) {
                $suratJalan->jumlah_koli = $jumlahKoli;
                $suratJalan->last_updated_by = $sorting->last_updated_by;
                $suratJalan->save();
            }
        }
    }
}
