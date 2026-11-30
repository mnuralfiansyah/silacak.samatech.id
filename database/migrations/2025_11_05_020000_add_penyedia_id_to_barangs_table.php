<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('barangs', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('satuan')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (Schema::hasColumn('barangs', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });
    }
};

