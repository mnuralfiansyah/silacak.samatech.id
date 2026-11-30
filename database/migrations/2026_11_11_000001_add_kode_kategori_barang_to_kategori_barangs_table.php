<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kategori_barangs', 'kode_kategori_barang')) {
            Schema::table('kategori_barangs', function (Blueprint $table) {
                $table->string('kode_kategori_barang', 50)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kategori_barangs', 'kode_kategori_barang')) {
            Schema::table('kategori_barangs', function (Blueprint $table) {
                $table->dropColumn('kode_kategori_barang');
            });
        }
    }
};
