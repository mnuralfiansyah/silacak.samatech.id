<?php

use App\Models\Proyek;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tipe proyek menentukan alur status order sekolah:
 * - standar: alur sorting seperti srg (Antrian Sorting, Sorting & Gudang Transit,
 *   Distribusi & Checklist, Selesai). Semua proyek yang sudah ada tetap standar.
 * - rakitan: barang dirakit di sekolah (Antrian, Pengiriman, Tiba di Sekolah, Selesai),
 *   lihat App\Services\StatusOrderRakitanService. Untuk sekarang hanya proyek kubar.
 */
return new class extends Migration
{
    private const KODE_RAKITAN = ['kubar'];

    public function up(): void
    {
        if (! Schema::hasTable('proyeks')) {
            return;
        }

        if (! Schema::hasColumn('proyeks', 'tipe')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->string('tipe', 20)->default(Proyek::TIPE_STANDAR)->after('status');
            });
        }

        DB::table('proyeks')
            ->whereIn('kode', self::KODE_RAKITAN)
            ->update(['tipe' => Proyek::TIPE_RAKITAN]);
    }

    public function down(): void
    {
        if (Schema::hasTable('proyeks') && Schema::hasColumn('proyeks', 'tipe')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->dropColumn('tipe');
            });
        }
    }
};
