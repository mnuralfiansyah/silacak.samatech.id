<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        Schema::table('customer_order_siswas', function (Blueprint $table) {
            $table->foreignId('sekolah_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
        });



        Schema::create('customer_order_siswa_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_order_id')
                ->constrained('customer_orders')
                ->cascadeOnDelete();

            $table->foreignId('siswa_id')
                ->constrained('siswas')
                ->cascadeOnDelete();

            $table->foreignId('barang_id')
                ->constrained('barangs');

            $table->foreignId('barang_varian_id')
                ->nullable()
                ->constrained('barang_varians')
                ->nullOnDelete();


            $table->string('ukuran', 20)->nullable()->index();
            $table->string('keterangan', 50)->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('last_updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('deleted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'customer_order_id',
                'siswa_id',
                'barang_id',
                'barang_varian_id'
            ], 'co_siswa_barang_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_siswa_items');
    }
};
