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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('kode_customer')->nullable();
            $table->string('nama_customer')->nullable();
             $table->string('no_wa')->nullable();
            $table->text('alamat')->nullable();


            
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
            $table->index('kode_customer');
            $table->index('nama_customer');
            $table->index('no_wa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
