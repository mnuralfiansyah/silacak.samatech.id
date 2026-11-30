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
        Schema::create('customer_order_siswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_order_id')
                ->constrained('customer_orders')
                ->cascadeOnDelete();

            $table->foreignId('siswa_id')
                ->constrained('siswas');

            // ukuran baju
            $table->string('ukuran_baju', 10)->nullable();
            $table->string('keterangan_baju', 30)->nullable();

            // ukuran celana
            $table->string('ukuran_celana', 10)->nullable();
            $table->string('keterangan_celana', 30)->nullable();

            $table->string('model_rok_celana', 30)->nullable();


            // 

            // ukuran rok
            $table->string('ukuran_rok', 10)->nullable();
            $table->string('keterangan_rok', 30)->nullable();

            // ukuran sepatu
            $table->string('ukuran_sepatu', 10)->nullable();

            // atribut perlengkapan
            $table->boolean('is_sabuk')->default(false);
            $table->boolean('is_jilbab')->default(false);
            $table->boolean('is_topi')->default(false);
            $table->boolean('is_kaos_kaki')->default(false);
            $table->boolean('is_dasi')->default(false);
            $table->boolean('is_tas')->default(false);

            // audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_order_id', 'siswa_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_order_siswas');
    }
};
