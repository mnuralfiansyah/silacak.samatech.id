<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            // panjang 50 sudah cukup untuk koordinat desimal
            $table->string('latitude', 50)->nullable();   // sesuaikan after() dengan kolom yang ada
            $table->string('longitude', 50)->nullable();     // NOTE: nama 'longitude' valid, Laravel akan meng-escape
        });
    }


    


    public function down(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
