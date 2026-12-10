<?php

use Database\Seeders\TambahPensil2bOrderSrgSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Order sekolah proyek srg tersimpan tanpa PENSIL 2B (seharusnya 1 pack per siswa, total 3.024).
 * Migration ini menjalankan TambahPensil2bOrderSrgSeeder: order srg yang berisi alat tulis tapi
 * belum ada PENSIL 2B-nya ditambah PENSIL 2B dengan qty = jumlah siswa. Order yang sudah punya
 * dilewati. Tanpa proyek srg (instalasi lain, database testing) tidak berbuat apa-apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hasil = (new TambahPensil2bOrderSrgSeeder())->terapkan();
        if ($hasil === null || ($hasil['order'] === 0 && ! $hasil['dilewati'])) {
            return;
        }

        $pesan = TambahPensil2bOrderSrgSeeder::ringkasan($hasil);
        Log::info($pesan);
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            fwrite(STDOUT, '  ' . $pesan . PHP_EOL);
        }
    }

    /** PENSIL 2B yang ditambahkan dihapus lagi, selama belum masuk sorting. */
    public function down(): void
    {
        (new TambahPensil2bOrderSrgSeeder())->batalkan();
    }
};
