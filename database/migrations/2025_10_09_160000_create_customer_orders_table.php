<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();

            $table->string('nomor')->index();
            $table->date('tanggal')->index();
            $table->date('tanggal_deadline')->nullable()->index();

            $table->string('nama_customer')->nullable()->index();
            $table->string('tanggal_indonesia')->nullable()->index();
            $table->string('tanggal_deadline_indonesia')->nullable()->index();

            $table->foreignId('customer_id')->constrained('customers');
            $table->text('catatan')->nullable();

            // Summary qty
            $table->integer('jumlah_qty')->nullable()->default(0)->index();

            // Audit cols
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Verification/status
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

            $table->index(['tanggal_deadline', 'is_verified', 'is_selesai'], 'co_deadline_verif_selesai_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_orders');
    }
};

