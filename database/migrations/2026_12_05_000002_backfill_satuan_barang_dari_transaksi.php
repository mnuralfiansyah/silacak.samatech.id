<?php

use App\Support\SatuanBarangLama;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SatuanBarangLama::sinkronkan();
    }

    public function down(): void
    {
        // Master hasil rekonsiliasi sengaja dipertahankan: sudah dapat digunakan
        // barang baru setelah migrasi, sehingga tidak aman untuk dihapus kembali.
    }
};
