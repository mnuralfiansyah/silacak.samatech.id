<?php

use Database\Seeders\IsiKategoriBarangSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Mengisi kategori barang yang masih kosong ke 9 kategori (Baju Nasional, Celana Nasional,
 * Rok, Baju Olahraga, Celana Olahraga, Batik, Rompi, Tas, Sepatu). Lewat migration supaya
 * ikut jalan saat deploy dan hanya sekali; aturannya ada di IsiKategoriBarangSeeder. Barang
 * yang sudah punya kategori tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new IsiKategoriBarangSeeder)->terapkan();
    }

    public function down(): void
    {
        (new IsiKategoriBarangSeeder)->batalkan();
    }
};
