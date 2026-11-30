<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan tabel ada
        if (! Schema::hasTable('surat_jalan_customers')) {
            throw new RuntimeException('Tabel surat_jalan_customers tidak ditemukan.');
        }

        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_jalan_customers', 'nama_jabatan_penerima')) {
                // Sesuaikan posisi AFTER sesuai kebutuhan field sebelumnya
                $table->string('nama_jabatan_penerima', 100)
                    ->nullable()
                    ->after('nama_penerima'); // ganti 'nama_penerima' jika kolom ini berbeda
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('surat_jalan_customers') && Schema::hasColumn('surat_jalan_customers', 'nama_jabatan_penerima')) {
            Schema::table('surat_jalan_customers', function (Blueprint $table) {
                $table->dropColumn('nama_jabatan_penerima');
            });
        }
    }
};
