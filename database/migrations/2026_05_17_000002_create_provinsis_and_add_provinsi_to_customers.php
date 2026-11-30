<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('provinsis')) {
            Schema::create('provinsis', function (Blueprint $table) {
                $table->id();
                $table->string('kode_propinsi')->nullable();
                $table->string('nama_provinsi')->nullable();

                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('last_updated_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('created_by')->nullable()->references('id')->on('users')->onDelete('set null');
                $table->foreign('last_updated_by')->nullable()->references('id')->on('users')->onDelete('set null');
                $table->foreign('deleted_by')->nullable()->references('id')->on('users')->onDelete('set null');

                $table->index('kode_propinsi');
                $table->index('nama_provinsi');
            });
        }

        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'provinsi_id')) {
                $table->foreignId('provinsi_id')
                    ->nullable()
                    ->after('alamat')
                    ->constrained('provinsis')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'provinsi_id')) {
                $table->dropForeign(['provinsi_id']);
                $table->dropColumn('provinsi_id');
            }
        });

        Schema::dropIfExists('provinsis');
    }
};
