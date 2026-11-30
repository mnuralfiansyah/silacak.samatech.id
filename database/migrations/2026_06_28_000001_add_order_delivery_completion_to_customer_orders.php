<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_orders', 'nama_penerima')) {
                $table->string('nama_penerima')->nullable()->after('selesai_by');
            }

            if (!Schema::hasColumn('customer_orders', 'nama_jabatan_penerima')) {
                $table->string('nama_jabatan_penerima', 100)->nullable()->after('nama_penerima');
            }

            if (!Schema::hasColumn('customer_orders', 'nomor_hp_penerima')) {
                $table->string('nomor_hp_penerima', 20)->nullable()->after('nama_jabatan_penerima');
            }

            if (!Schema::hasColumn('customer_orders', 'diterima_at')) {
                $table->dateTime('diterima_at')->nullable()->index()->after('nomor_hp_penerima');
            }

            if (!Schema::hasColumn('customer_orders', 'diterima_by')) {
                $table->foreignId('diterima_by')
                    ->nullable()
                    ->after('diterima_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            if (Schema::hasColumn('customer_orders', 'diterima_by')) {
                $table->dropConstrainedForeignId('diterima_by');
            }

            foreach ([
                'diterima_at',
                'nomor_hp_penerima',
                'nama_jabatan_penerima',
                'nama_penerima',
            ] as $column) {
                if (Schema::hasColumn('customer_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
