<?php

use Database\Seeders\SekolahBaritoUtaraSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Memasukkan 80 sekolah Kab. Barito Utara dari dump customers.sql (database `distribusi`)
 * yang gagal diimport langsung. Lewat migration supaya hanya jalan sekali; rinciannya ada di
 * SekolahBaritoUtaraSeeder. Database yang tabel customers-nya sudah berisi sekolah lain atau
 * belum punya data wilayah Barito Utara (misalnya database test) tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new SekolahBaritoUtaraSeeder)->terapkan();
    }

    public function down(): void
    {
        (new SekolahBaritoUtaraSeeder)->batalkan();
    }
};
