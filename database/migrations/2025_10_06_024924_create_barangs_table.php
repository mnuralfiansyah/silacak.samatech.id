<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->string('barcode_barang')->nullable();
            $table->string('kode_barang')->nullable();
            $table->string('nama_barang')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('satuan')->nullable()->default('pcs');

            
            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Foreign keys
            $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index('kode_barang');
            $table->index('nama_barang');
            $table->index('satuan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};