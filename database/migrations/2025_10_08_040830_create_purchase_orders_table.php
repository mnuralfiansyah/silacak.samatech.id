<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->index();                 // PO-xxx
            $table->date('tanggal')->index();                           // issue date
            $table->date('tanggal_deadline')->nullable()->index();      // due date


            $table->string('nama_vendor')->nullable()->index();
            $table->string('tanggal_indonesia')->nullable()->index();                            // issue string
            $table->string('tanggal_deadline_indonesia')->nullable()->index();      // due date



            $table->foreignId('vendor_id')->constrained('vendors');
            $table->text('catatan')->nullable();

            // audit cols
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
