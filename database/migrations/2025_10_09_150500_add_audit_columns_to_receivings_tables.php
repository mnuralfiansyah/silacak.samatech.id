<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add audit columns to receiving_barangs if missing
        Schema::table('receiving_barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('receiving_barangs', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('harga');
                $table->unsignedBigInteger('last_updated_by')->nullable()->after('created_by');
                $table->unsignedBigInteger('deleted_by')->nullable()->after('last_updated_by');

                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('last_updated_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            }
        });

        // Add audit columns to receivings if missing (safety)
        Schema::table('receivings', function (Blueprint $table) {
            if (!Schema::hasColumn('receivings', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('catatan');
                $table->unsignedBigInteger('last_updated_by')->nullable()->after('created_by');
                $table->unsignedBigInteger('deleted_by')->nullable()->after('last_updated_by');

                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('last_updated_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        // Remove from receiving_barangs
        Schema::table('receiving_barangs', function (Blueprint $table) {
            if (Schema::hasColumn('receiving_barangs', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropForeign(['last_updated_by']);
                $table->dropForeign(['deleted_by']);
                $table->dropColumn(['created_by', 'last_updated_by', 'deleted_by']);
            }
        });

        // Remove from receivings
        Schema::table('receivings', function (Blueprint $table) {
            if (Schema::hasColumn('receivings', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropForeign(['last_updated_by']);
                $table->dropForeign(['deleted_by']);
                $table->dropColumn(['created_by', 'last_updated_by', 'deleted_by']);
            }
        });
    }
};

