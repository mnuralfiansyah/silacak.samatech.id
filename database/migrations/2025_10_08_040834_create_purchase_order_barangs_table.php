<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchase_order_barangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            $table->foreignId('barang_id')
                ->constrained('barangs');

            $table->foreignId('barang_varian_id')
                ->nullable()
                ->constrained('barang_varians')
                ->nullOnDelete();

            // parent untuk varian: mengarah ke id purchase_order_barangs (self reference)
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('purchase_order_barangs') // self-FK
                ->nullOnDelete();                        // jika parent dihapus permanen -> null; (soft delete tetap aman)

            $table->integer('qty')->nullable()->default(0)->index();
            $table->integer('harga')->nullable()->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_barangs');
    }
};
