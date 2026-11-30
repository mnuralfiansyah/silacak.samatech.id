<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_varians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barang_id'); // relasi ke tabel barangs
            $table->string('nama_varian')->nullable();
            $table->string('barcode_varian')->nullable();

            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign keys
            $table->foreign('barang_id')->references('id')->on('barangs')->onDelete('cascade');
            $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');

            // Indexes
            $table->index('barang_id');
            $table->index('nama_varian');
            $table->index('barcode_varian');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_varians');
    }
};
