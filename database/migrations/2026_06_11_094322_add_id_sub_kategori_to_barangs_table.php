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
        Schema::create('sub_kategori_barangs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('kategori_barang_id')->nullable();
            $table->foreign('kategori_barang_id')->nullable()->references('id')->on('kategori_barangs')->onDelete('cascade');


            $table->string('nama_sub_kategori_barang')->nullable();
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


            $table->index('nama_sub_kategori_barang');
        });

        Schema::table('barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('barangs', 'sub_kategori_barang_id')) {
                $table->unsignedBigInteger('sub_kategori_barang_id')->nullable()->after('id');
                $table->foreign('sub_kategori_barang_id')->nullable()->references('id')->on('sub_kategori_barangs')->onDelete('cascade');
            }

            if (!Schema::hasColumn('barangs', 'gender')) {
                $table->string('gender')->nullable()->index();
            }


        });

        Schema::table('kategori_barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('kategori_barangs', 'icon')) {
                $table->string('icon')->nullable();
            }
        });

        Schema::table('kategori_barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('kategori_barangs', 'class')) {
                $table->string('class')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            //
        });
    }
};
