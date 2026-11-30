<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
            // VERIFIKASI
            if (!Schema::hasColumn('receivings', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->index()->after('catatan');
            }
            if (!Schema::hasColumn('receivings', 'verified_at')) {
                $table->dateTime('verified_at')->nullable()->after('is_verified');
            }
            if (!Schema::hasColumn('receivings', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            }

            // BATAL VERIFIKASI
            if (!Schema::hasColumn('receivings', 'unverified_at')) {
                $table->dateTime('unverified_at')->nullable()->after('verified_by');
            }
            if (!Schema::hasColumn('receivings', 'unverified_by')) {
                $table->unsignedBigInteger('unverified_by')->nullable()->after('unverified_at');
                $table->foreign('unverified_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('receivings', 'unverified_reason')) {
                $table->text('unverified_reason')->nullable()->after('unverified_by');
            }

            // STATUS SELESAI (opsional)
            if (!Schema::hasColumn('receivings', 'is_selesai')) {
                $table->boolean('is_selesai')->default(false)->index()->after('unverified_reason');
            }
            if (!Schema::hasColumn('receivings', 'selesai_at')) {
                $table->dateTime('selesai_at')->nullable()->after('is_selesai');
            }
            if (!Schema::hasColumn('receivings', 'selesai_by')) {
                $table->unsignedBigInteger('selesai_by')->nullable()->after('selesai_at');
                $table->foreign('selesai_by')->references('id')->on('users')->nullOnDelete();
            }

            // WARNA baris (opsional untuk tampilan index)
            if (!Schema::hasColumn('receivings', 'warna')) {
                $table->string('warna', 20)->nullable()->after('selesai_by')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('receivings', function (Blueprint $table) {
            // Drop foreign dulu bila ada
            foreach (['verified_by', 'unverified_by', 'selesai_by'] as $fk) {
                if (Schema::hasColumn('receivings', $fk)) {
                    $table->dropForeign([$fk]);
                }
            }

            foreach ([
                'is_verified','verified_at','verified_by',
                'unverified_at','unverified_by','unverified_reason',
                'is_selesai','selesai_at','selesai_by',
                'warna'
            ] as $col) {
                if (Schema::hasColumn('receivings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

