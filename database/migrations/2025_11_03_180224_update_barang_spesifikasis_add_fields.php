<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang_spesifikasis', function (Blueprint $table) {
            if (!Schema::hasColumn('barang_spesifikasis', 'barang_id')) {
                $table->unsignedBigInteger('barang_id')->after('id');
                $table->foreign('barang_id')->references('id')->on('barangs')->onDelete('cascade');
            }
            if (!Schema::hasColumn('barang_spesifikasis', 'detail')) {
                $table->text('detail')->nullable()->after('barang_id');
            }

            // Audit + Soft Deletes
            if (!Schema::hasColumn('barang_spesifikasis', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('updated_at');
                $table->unsignedBigInteger('last_updated_by')->nullable()->after('created_by');
                $table->unsignedBigInteger('deleted_by')->nullable()->after('last_updated_by');
                $table->softDeletes()->after('deleted_by');

                $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
                $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
                $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('barang_spesifikasis', function (Blueprint $table) {
            if (Schema::hasColumn('barang_spesifikasis', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('barang_spesifikasis', 'deleted_by')) {
                $table->dropForeign(['deleted_by']);
                $table->dropColumn('deleted_by');
            }
            if (Schema::hasColumn('barang_spesifikasis', 'last_updated_by')) {
                $table->dropForeign(['last_updated_by']);
                $table->dropColumn('last_updated_by');
            }
            if (Schema::hasColumn('barang_spesifikasis', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('barang_spesifikasis', 'detail')) {
                $table->dropColumn('detail');
            }
            if (Schema::hasColumn('barang_spesifikasis', 'barang_id')) {
                $table->dropForeign(['barang_id']);
                $table->dropColumn('barang_id');
            }
        });
    }
};

