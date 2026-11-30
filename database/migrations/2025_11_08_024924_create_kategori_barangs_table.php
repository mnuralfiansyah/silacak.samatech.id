<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_barangs', function (Blueprint $table) {
            $table->id();

            $table->string('nama_kategori_barang')->nullable();
            $table->text('deskripsi')->nullable();
            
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
            

            $table->index('nama_kategori_barang');

        });

         Schema::table('barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('barangs', 'kategori_barang_id')) {
                $table->unsignedBigInteger('kategori_barang_id')->nullable()->after('id');
                $table->foreign('kategori_barang_id')->nullable()->references('id')->on('kategori_barangs')->onDelete('cascade');
            }
           
        });


    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_barangs');
    }
};