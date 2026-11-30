<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda "cetak gabungan": surat jalan anggota menunjuk ke surat jalan induk
 * yang QR-nya dipakai. Kolom nullable, jadi data lama tetap berdiri sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('surat_jalan_customers', 'gabung_ke_id')) {
            return;
        }

        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            $table->foreignId('gabung_ke_id')
                ->nullable()
                ->after('customer_order_id')
                ->constrained('surat_jalan_customers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('surat_jalan_customers', 'gabung_ke_id')) {
            return;
        }

        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gabung_ke_id');
        });
    }
};
