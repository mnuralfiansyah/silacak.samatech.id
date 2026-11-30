<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Header: pengeluarans (Outbound Goods Issue)
        Schema::create('pengeluarans', function (Blueprint $table) {
            $table->id();

            $table->string('nomor')->index();

            // Relasi opsional ke Customer Order
            $table->foreignId('customer_order_id')->nullable()->constrained('customer_orders')->nullOnDelete();

            // Customer
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('nama_customer')->nullable()->index();

            $table->unsignedInteger('grand_total')->default(0)->nullable()->index();

            // Gudang asal (wajib untuk stok)
            $table->foreignId('gudang_id')->nullable()->constrained('gudangs')->nullOnDelete();

            // Tanggal
            $table->date('tanggal')->index();
            $table->string('tanggal_indonesia')->nullable()->index();

            // Catatan
            $table->text('catatan')->nullable();

            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Verifikasi & status
            $table->boolean('is_verified')->default(false)->index();
            $table->dateTime('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();

            $table->dateTime('unverified_at')->nullable();
            $table->unsignedBigInteger('unverified_by')->nullable();
            $table->foreign('unverified_by')->references('id')->on('users')->nullOnDelete();
            $table->text('unverified_reason')->nullable();

            $table->boolean('is_selesai')->default(false)->index();
            $table->dateTime('selesai_at')->nullable();
            $table->unsignedBigInteger('selesai_by')->nullable();
            $table->foreign('selesai_by')->references('id')->on('users')->nullOnDelete();

            $table->string('warna', 20)->nullable()->index();

            $table->timestamps();
            $table->softDeletes();
        });

        // Detail: pengeluaran_barangs
        Schema::create('pengeluaran_barangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengeluaran_id')->constrained('pengeluarans')->cascadeOnDelete();

            // Mapping opsional ke Customer Order detail
            $table->foreignId('customer_order_barang_id')->nullable()->constrained('customer_order_barangs')->nullOnDelete();

            // Barang & varian
            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')->nullable()->constrained('barang_varians')->nullOnDelete();

            // Self reference parent (struktur varian)
            $table->foreignId('parent_id')->nullable()->constrained('pengeluaran_barangs')->nullOnDelete();

            $table->integer('qty')->nullable()->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();
            $table->integer('harga')->nullable()->default(0)->index();

            // Audit trail per baris (opsional tapi disertakan untuk konsistensi)
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran_barangs');
        Schema::dropIfExists('pengeluarans');
    }
};

