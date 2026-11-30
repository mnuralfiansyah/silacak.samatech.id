<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
             if (!Schema::hasColumn('receivings', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
            //
        });
    }
};
