<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'status_keterangan')) {
                $table->string('status_keterangan', 50)
                      ->nullable()
                      ->after('warna')
                      ->index()
                      ->comment('Belum Verifikasi / Belum Selesai / Selesai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'status_keterangan')) {
                $table->dropColumn('status_keterangan');
            }
        });
    }
};
