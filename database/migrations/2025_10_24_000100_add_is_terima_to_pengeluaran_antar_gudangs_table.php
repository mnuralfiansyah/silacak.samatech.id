<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengeluaran_antar_gudangs', function (Blueprint $table) {
            if (!Schema::hasColumn('pengeluaran_antar_gudangs', 'is_terima')) {
                $table->boolean('is_terima')->default(false)->index()->after('is_verified');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengeluaran_antar_gudangs', function (Blueprint $table) {
            if (Schema::hasColumn('pengeluaran_antar_gudangs', 'is_terima')) {
                $table->dropColumn('is_terima');
            }
        });
    }
};

