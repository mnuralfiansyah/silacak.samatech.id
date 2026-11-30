<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_barangs', function (Blueprint $table) {
            $table->id();

            // Barang & Varian
            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')->nullable()->constrained('barang_varians')->nullOnDelete();

            // Gudang
            $table->foreignId('gudang_id')->constrained('gudangs');

            // Kuantitas dan satuan
            $table->integer('qty')->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();

            // Keterangan opsional
            $table->text('keterangan')->nullable();

            // Polymorphic reference (custom names to avoid conflicts)
            // Menyimpan referensi sumber pergerakan stok (receiving_barangs, purchase_orders, dsb)
            $table->string('ref_model', 191)->nullable()->index();
            $table->unsignedBigInteger('ref_id')->nullable()->index();

            // Audit
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // FKs audit
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('last_updated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_barangs');
    }
};
