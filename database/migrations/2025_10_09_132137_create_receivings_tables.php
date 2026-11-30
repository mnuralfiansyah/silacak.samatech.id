<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        /**
         * ============================================
         *  TABEL: receivings (Header Penerimaan Barang)
         * ============================================
         */
        Schema::create('receivings', function (Blueprint $table) {
            $table->id();

            // Nomor dokumen
            $table->string('nomor')->index()->comment('RCV-xxxx');

            // Relasi opsional ke Purchase Order
            $table->foreignId('purchase_order_id')
                ->nullable()
                ->constrained('purchase_orders')
                ->nullOnDelete();

            // Vendor dan ekspedisi
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->string('nama_vendor')->nullable()->index();

            $table->foreignId('ekspedisi_id')
                ->nullable()
                ->constrained('ekspedisis')
                ->nullOnDelete();
            $table->string('nama_ekspedisi')->nullable()->index();

            // Tanggal terima
            $table->date('tanggal')->index();
            $table->string('tanggal_indonesia')->nullable()->index();

            // Biaya ekspedisi dan status pelunasan
            $table->integer('biaya_ekspedisi')->nullable()->default(0)->index();
            $table->boolean('is_biaya_ekspedisi_lunas')->default(false)->index();
            $table->date('tanggal_lunas_biaya')->nullable()->index();

            $table->text('catatan')->nullable();

            // Audit trail
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });

        /**
         * ============================================
         *  TABEL: receiving_barangs (Detail Penerimaan)
         * ============================================
         */
        Schema::create('receiving_barangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('receiving_id')
                ->constrained('receivings')
                ->cascadeOnDelete();

            // Hubungan opsional ke purchase_order_barangs
            $table->foreignId('purchase_order_barang_id')
                ->nullable()
                ->constrained('purchase_order_barangs')
                ->nullOnDelete();

            // Barang dan varian
            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')
                ->nullable()
                ->constrained('barang_varians')
                ->nullOnDelete();

            // Self reference parent (untuk struktur varian)
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('receiving_barangs')
                ->nullOnDelete();

            // Detail qty & harga
            $table->integer('qty')->nullable()->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();
            $table->integer('harga')->nullable()->default(0)->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receiving_barangs');
        Schema::dropIfExists('receivings');
    }
};
