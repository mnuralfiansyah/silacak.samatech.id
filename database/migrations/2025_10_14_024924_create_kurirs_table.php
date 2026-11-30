<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kurirs', function (Blueprint $table) {
            $table->id();

            $table->string('nama_kurir')->nullable();
             $table->string('no_wa')->nullable();
            $table->text('alamat')->nullable();


            
            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();

            $table->foreignId('ekspedisi_id')->nullable()->references('id')->on('ekspedisis')->onDelete('set null');


            
            // Foreign keys
            $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
            $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index('nama_kurir');
            $table->index('no_wa');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kurirs');
    }
};