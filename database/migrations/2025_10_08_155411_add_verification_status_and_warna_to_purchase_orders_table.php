<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            // VERIFIKASI
            if (!Schema::hasColumn('purchase_orders', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->index()->after('catatan');
            }
            if (!Schema::hasColumn('purchase_orders', 'verified_at')) {
                $table->dateTime('verified_at')->nullable()->after('is_verified');
            }
            if (!Schema::hasColumn('purchase_orders', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            }

            // BATAL VERIFIKASI (UNVERIFY)
            if (!Schema::hasColumn('purchase_orders', 'unverified_at')) {
                $table->dateTime('unverified_at')->nullable()->after('verified_by');
            }
            if (!Schema::hasColumn('purchase_orders', 'unverified_by')) {
                $table->unsignedBigInteger('unverified_by')->nullable()->after('unverified_at');
                $table->foreign('unverified_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('purchase_orders', 'unverified_reason')) {
                $table->text('unverified_reason')->nullable()->after('unverified_by');
            }

            // STATUS SELESAI
            if (!Schema::hasColumn('purchase_orders', 'is_selesai')) {
                $table->boolean('is_selesai')->default(false)->index()->after('unverified_reason');
            }
            if (!Schema::hasColumn('purchase_orders', 'selesai_at')) {
                $table->dateTime('selesai_at')->nullable()->after('is_selesai');
            }
            if (!Schema::hasColumn('purchase_orders', 'selesai_by')) {
                $table->unsignedBigInteger('selesai_by')->nullable()->after('selesai_at');
                $table->foreign('selesai_by')->references('id')->on('users')->nullOnDelete();
            }

            // WARNA BARIS (cache untuk index)
            if (!Schema::hasColumn('purchase_orders', 'warna')) {
                $table->string('warna', 20)->nullable()->after('selesai_by')->index();
            }

            // Index bantu untuk performa daftar
            $table->index(['tanggal_deadline', 'is_verified', 'is_selesai'], 'po_deadline_verif_selesai_idx');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'tanggal_deadline')) {
                $table->dropIndex('po_deadline_verif_selesai_idx');
            }

            // Drop foreign dulu
            foreach (['verified_by', 'unverified_by', 'selesai_by'] as $fk) {
                if (Schema::hasColumn('purchase_orders', $fk)) {
                    $table->dropForeign([$fk]);
                }
            }

            // Drop kolom
            foreach ([
                'is_verified','verified_at','verified_by',
                'unverified_at','unverified_by','unverified_reason',
                'is_selesai','selesai_at','selesai_by',
                'warna'
            ] as $col) {
                if (Schema::hasColumn('purchase_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
