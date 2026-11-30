<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengeluaran_antar_gudangs', function (Blueprint $table) {
            $table->id();

            $table->string('nomor')->index();

            // Gudang asal & tujuan
            $table->foreignId('gudang_asal_id')->constrained('gudangs');
            $table->foreignId('gudang_tujuan_id')->constrained('gudangs');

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

        Schema::create('pengeluaran_antar_gudang_barangs', function (Blueprint $table) {
            $table->id();

            // FK ke header dengan nama constraint yang lebih pendek agar tidak melampaui batas 64 char MySQL
            $table->foreignId('pengeluaran_antar_gudang_id');
            $table->foreign('pengeluaran_antar_gudang_id', 'fk_pagg_header')
                ->references('id')->on('pengeluaran_antar_gudangs')
                ->onDelete('cascade');

            // Barang & varian
            $table->foreignId('barang_id')->constrained('barangs');
            $table->foreignId('barang_varian_id')->nullable()->constrained('barang_varians')->nullOnDelete();

            // Self reference parent (struktur varian) dengan nama constraint pendek
            $table->foreignId('parent_id')->nullable();
            $table->foreign('parent_id', 'fk_pagg_parent_row')
                ->references('id')->on('pengeluaran_antar_gudang_barangs')
                ->onDelete('set null');

            $table->integer('qty')->nullable()->default(0)->index();
            $table->string('satuan', 50)->nullable()->index();
            $table->integer('harga')->nullable()->default(0)->index();

            // Audit per baris
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran_antar_gudang_barangs');
        Schema::dropIfExists('pengeluaran_antar_gudangs');
    }
};
