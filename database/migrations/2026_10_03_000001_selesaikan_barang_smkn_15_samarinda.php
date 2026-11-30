<?php

use Database\Seeders\SelesaikanBarangSmkn15SamarindaSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * SMK Negeri 15 Samarinda sudah menerima semua barangnya, tapi 439 pcs belum tercatat di
 * sorting dan surat jalan. Migration ini menjalankan SelesaikanBarangSmkn15SamarindaSeeder
 * supaya order sekolah itu Selesai dan qty-nya klop; rinciannya ada di seeder tersebut.
 * Database tanpa sekolah ini (misalnya database test) tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new SelesaikanBarangSmkn15SamarindaSeeder)->terapkan();
    }

    public function down(): void
    {
        (new SelesaikanBarangSmkn15SamarindaSeeder)->batalkan();
    }
};
