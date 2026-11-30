<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_order_barangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_order_id')->constrained('customer_orders')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')->nullable()->constrained('barang_varians')->nullOnDelete();

            // self reference (parent row for variants)
            $table->foreignId('parent_id')->nullable()->constrained('customer_order_barangs')->nullOnDelete();

            $table->integer('qty')->nullable()->default(0)->index();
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

    public function down(): void
    {
        Schema::dropIfExists('customer_order_barangs');
    }
};

