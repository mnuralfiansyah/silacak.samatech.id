<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_jalan_customers', 'customer_order_id')) {
                $table->foreignId('customer_order_id')
                    ->nullable()
                    ->after('pengeluaran_barang_id')
                    ->constrained('customer_orders')
                    ->nullOnDelete();
            }
        });

        if (!Schema::hasTable('surat_jalan_customer_pengeluaran')) {
            Schema::create('surat_jalan_customer_pengeluaran', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surat_jalan_customer_id')
                    ->constrained('surat_jalan_customers')
                    ->cascadeOnDelete();
                $table->foreignId('pengeluaran_id')
                    ->constrained('pengeluarans')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique('pengeluaran_id');
                $table->unique(
                    ['surat_jalan_customer_id', 'pengeluaran_id'],
                    'sj_customer_pengeluaran_unique'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_jalan_customer_pengeluaran');

        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (Schema::hasColumn('surat_jalan_customers', 'customer_order_id')) {
                $table->dropConstrainedForeignId('customer_order_id');
            }
        });
    }
};
