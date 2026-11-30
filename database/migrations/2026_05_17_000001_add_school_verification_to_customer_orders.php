<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'customer_id')) {
                $after = Schema::hasColumn('users', 'penyedia_id') ? 'penyedia_id' : 'email';
                $table->foreignId('customer_id')
                    ->nullable()
                    ->after($after)
                    ->constrained('customers')
                    ->nullOnDelete();
            }
        });

        Schema::table('customer_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_orders', 'is_verified_sekolah')) {
                $table->boolean('is_verified_sekolah')->default(false)->index()->after('is_verified');
            }

            if (!Schema::hasColumn('customer_orders', 'verified_sekolah_at')) {
                $table->dateTime('verified_sekolah_at')->nullable()->after('is_verified_sekolah');
            }

            if (!Schema::hasColumn('customer_orders', 'verified_sekolah_by')) {
                $table->foreignId('verified_sekolah_by')
                    ->nullable()
                    ->after('verified_sekolah_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('customer_orders', 'catatan_verifikasi_sekolah')) {
                $table->text('catatan_verifikasi_sekolah')->nullable()->after('verified_sekolah_by');
            }
        });

        Schema::table('customer_order_barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_order_barangs', 'catatan_verifikasi_sekolah')) {
                $table->text('catatan_verifikasi_sekolah')->nullable()->after('satuan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_barangs', function (Blueprint $table) {
            if (Schema::hasColumn('customer_order_barangs', 'catatan_verifikasi_sekolah')) {
                $table->dropColumn('catatan_verifikasi_sekolah');
            }
        });

        Schema::table('customer_orders', function (Blueprint $table) {
            if (Schema::hasColumn('customer_orders', 'verified_sekolah_by')) {
                $table->dropForeign(['verified_sekolah_by']);
            }

            $columns = [
                'is_verified_sekolah',
                'verified_sekolah_at',
                'verified_sekolah_by',
                'catatan_verifikasi_sekolah',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('customer_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'customer_id')) {
                $table->dropForeign(['customer_id']);
                $table->dropColumn('customer_id');
            }
        });
    }
};
