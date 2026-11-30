<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengisi setting aplikasi (nama aplikasi, perusahaan, kop surat) yang belum ada.
 * Nama dan alamat perusahaan diambil dari tabel perusahaan bila sudah pernah
 * diisi, supaya data yang sudah berjalan di server tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        $overrides = [];

        if (Schema::hasTable('perusahaan')) {
            $perusahaan = DB::table('perusahaan')->where('id', 1)->first();

            if ($perusahaan) {
                if (trim((string) $perusahaan->nama_perusahaan) !== '') {
                    $overrides[Setting::KEY_COMPANY_NAME] = $perusahaan->nama_perusahaan;
                }

                if (trim((string) $perusahaan->alamat) !== '') {
                    $overrides[Setting::KEY_COMPANY_ADDRESS] = $perusahaan->alamat;
                }
            }
        }

        Setting::seedApplicationDefaults($overrides);
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')
            ->whereIn('nama_setting', Setting::systemKeys())
            ->delete();
    }
};
