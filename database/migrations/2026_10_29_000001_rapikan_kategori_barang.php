<?php

use Database\Seeders\RapikanKategoriBarangSeeder;
use Illuminate\Database\Migrations\Migration;

// Lewat migration supaya seeder otomatis dijalankan saat php artisan migrate.
return new class extends Migration
{
    public function up(): void
    {
        (new RapikanKategoriBarangSeeder)->terapkan();
    }

    public function down(): void
    {
        (new RapikanKategoriBarangSeeder)->batalkan();
    }
};
