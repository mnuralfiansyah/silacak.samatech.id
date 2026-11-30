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
        Schema::create('surat_jalan_customers', function (Blueprint $table) {
            $table->id();

            $table->string('nomor_surat_jalan')->nullable()->index();
            $table->date('tanggal')->index();
            $table->string('tanggal_indonesia')->nullable()->index();


            $table->unsignedInteger('ongkos_kirim')->default(0)->nullable()->index();


            $table->string('nama_kurir')->nullable()->index();
            $table->foreignId('kurir_id')->nullable()->references('id')->on('kurirs')->onDelete('set null');


            $table->string('nama_ekspedisi')->nullable()->index();
            $table->foreignId('ekspedisi_id')->nullable()->references('id')->on('ekspedisis')->onDelete('set null');



            $table->string('nomor_pengeluaran_barang')->nullable()->index();
            $table->foreignId('pengeluaran_barang_id')->nullable()->references('id')->on('pengeluaran_barangs')->onDelete('set null');



            $table->unsignedInteger('jumlah_koli')->nullable()->index();
            $table->unsignedInteger('jumlah_karung')->nullable()->index();
            $table->unsignedInteger('jumlah_kardus')->nullable()->index();

            $table->string('rincian_koli')->nullable()->index();



            $table->string('nama_customer')->nullable()->index();
            $table->foreignId('customer_id')->nullable()->references('id')->on('customers')->onDelete('set null');



            $table->string('status_pengiriman')->nullable()->index();
            // $table->text('alamat')->nullable()->index();







            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();




            // Foreign keys
            $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');

            // Indexes

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_jalan_customers');
    }
};
