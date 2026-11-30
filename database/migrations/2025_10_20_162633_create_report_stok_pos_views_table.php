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
        Schema::create('report_stok_pos', function (Blueprint $table) {
            $table->id();
            $table->string('kode_barang')->nullable()->index();
            $table->string('nama_barang')->nullable()->index();
            $table->integer('stok_ready')->nullable()->default(0)->index();
            $table->integer('sisa_po')->nullable()->default(0)->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_stok_pos');
    }
};