<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom jika belum ada
        if (
            !Schema::hasColumn('purchase_orders', 'deadline_progress') ||
            !Schema::hasColumn('purchase_orders', 'deadline_barang_tiba')
        ) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'deadline_progress')) {
                    // Pakai DATE; ganti ke dateTimeTz() jika butuh jam & zona
                    $table->date('deadline_progress')->nullable()->index();
                }
                if (!Schema::hasColumn('purchase_orders', 'deadline_barang_tiba')) {
                    $table->date('deadline_barang_tiba')->nullable()->index();
                }
            });

            Schema::table('purchase_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_orders', 'spesifikasi_tambahan')) {
                    $table->text('spesifikasi_tambahan')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Hapus kolom bila ada
        if (
            Schema::hasColumn('purchase_orders', 'deadline_progress') ||
            Schema::hasColumn('purchase_orders', 'deadline_barang_tiba')
        ) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                if (Schema::hasColumn('purchase_orders', 'deadline_progress')) {
                    $table->dropColumn('deadline_progress');
                }
                if (Schema::hasColumn('purchase_orders', 'deadline_barang_tiba')) {
                    $table->dropColumn('deadline_barang_tiba');
                }
            });
        }
    }
};
