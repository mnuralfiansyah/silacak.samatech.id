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
        Schema::create('ekstra_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')->nullable()->constrained('barang_varians')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('customer_order_barangs')->nullOnDelete();

 
            

            $table->integer('qty_order')->nullable()->default(0)->index();
            $table->integer('qty_po')->nullable()->default(0)->index();
            $table->integer('qty_ekstra')->nullable()->default(0)->index();
            $table->integer('qty_total')->nullable()->default(0)->index();


            $table->integer('harga')->nullable()->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();

            // audits for items
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ekstra_orders');
    }
};
