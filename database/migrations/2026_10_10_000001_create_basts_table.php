<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu BAST = satu dokumen serah terima untuk banyak sekolah sekaligus.
        Schema::create('basts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penyedia_id')->nullable();
            $table->date('tanggal_serah');
            $table->time('jam_serah');
            $table->string('diterima_oleh');
            $table->string('dokumen_path');
            $table->string('dokumen_nama');

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');

            $table->index('penyedia_id');
            $table->index('tanggal_serah');
        });

        Schema::create('bast_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bast_id')->constrained('basts')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['bast_id', 'customer_id']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bast_customers');
        Schema::dropIfExists('basts');
    }
};
