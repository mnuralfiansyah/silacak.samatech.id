<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_jalan_customers', 'nama_penerima')) {
                $table->string('nama_penerima', 255)->nullable()->after('status_pengiriman');
            }
            if (!Schema::hasColumn('surat_jalan_customers', 'nomor_hp_penerima')) {
                $table->string('nomor_hp_penerima', 20)->nullable()->after('nama_penerima');
            }
            if (!Schema::hasColumn('surat_jalan_customers', 'nama_kepala_sekolah')) {
                $table->string('nama_kepala_sekolah', 255)->nullable()->after('nomor_hp_penerima');
            }
            if (!Schema::hasColumn('surat_jalan_customers', 'nomor_hp_kepala_sekolah')) {
                $table->string('nomor_hp_kepala_sekolah', 20)->nullable()->after('nama_kepala_sekolah');
            }
            if (!Schema::hasColumn('surat_jalan_customers', 'tanggal_terkirim')) {
                $table->timestamp('tanggal_terkirim')->nullable()->index()->after('nomor_hp_kepala_sekolah');
            }
            // Juga tambahkan tanggal_terima karena dipakai di PengirimanController@markDone
            if (!Schema::hasColumn('surat_jalan_customers', 'tanggal_terima')) {
                $table->timestamp('tanggal_terima')->nullable()->index()->after('tanggal_terkirim');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (Schema::hasColumn('surat_jalan_customers', 'tanggal_terima')) {
                $table->dropColumn('tanggal_terima');
            }
            if (Schema::hasColumn('surat_jalan_customers', 'tanggal_terkirim')) {
                $table->dropColumn('tanggal_terkirim');
            }
            if (Schema::hasColumn('surat_jalan_customers', 'nomor_hp_kepala_sekolah')) {
                $table->dropColumn('nomor_hp_kepala_sekolah');
            }
            if (Schema::hasColumn('surat_jalan_customers', 'nama_kepala_sekolah')) {
                $table->dropColumn('nama_kepala_sekolah');
            }
            if (Schema::hasColumn('surat_jalan_customers', 'nomor_hp_penerima')) {
                $table->dropColumn('nomor_hp_penerima');
            }
            if (Schema::hasColumn('surat_jalan_customers', 'nama_penerima')) {
                $table->dropColumn('nama_penerima');
            }
        });
    }
};

