<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan_antar_gudangs', function (Blueprint $table) {
            if (!Schema::hasColumn('penerimaan_antar_gudangs', 'pengeluaran_antar_gudang_id')) {
                $table->foreignId('pengeluaran_antar_gudang_id')->nullable()->after('nomor');
                $table->foreign('pengeluaran_antar_gudang_id', 'fk_penerimaan_pengeluaran_gdg')
                    ->references('id')->on('pengeluaran_antar_gudangs')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('penerimaan_antar_gudangs', function (Blueprint $table) {
            if (Schema::hasColumn('penerimaan_antar_gudangs', 'pengeluaran_antar_gudang_id')) {
                $table->dropForeign('fk_penerimaan_pengeluaran_gdg');
                $table->dropColumn('pengeluaran_antar_gudang_id');
            }
        });
    }
};

