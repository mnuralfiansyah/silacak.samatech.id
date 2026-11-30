<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
            if (!Schema::hasColumn('receivings', 'gudang_id')) {
                $table->unsignedBigInteger('gudang_id')->nullable()->after('ekspedisi_id');
            }
        });

        // Tambahkan constraint FK secara terpisah dan biarkan nullOnDelete (agar aman untuk data lama)
        Schema::table('receivings', function (Blueprint $table) {
            // Pastikan kolom ada terlebih dulu
            if (Schema::hasColumn('receivings', 'gudang_id')) {
                $table->foreign('gudang_id')->references('id')->on('gudangs')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
            if (Schema::hasColumn('receivings', 'gudang_id')) {
                try { $table->dropForeign(['gudang_id']); } catch (\Throwable $e) {}
                $table->dropColumn('gudang_id');
            }
        });
    }
};
