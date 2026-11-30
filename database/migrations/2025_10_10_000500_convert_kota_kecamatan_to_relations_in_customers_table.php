<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'kota_id')) {
                $table->foreignId('kota_id')->nullable()->after('alamat')->constrained('kotas')->nullOnDelete();
            }
            if (!Schema::hasColumn('customers', 'kecamatan_id')) {
                $table->foreignId('kecamatan_id')->nullable()->after('kota_id')->constrained('kecamatans')->nullOnDelete();
            }
        });

        // Backfill from existing text columns if present
        if (Schema::hasColumn('customers', 'kota')) {
            DB::statement("UPDATE customers c JOIN kotas k ON k.nama_kota = c.kota SET c.kota_id = k.id WHERE c.kota IS NOT NULL AND c.kota_id IS NULL");
        }
        if (Schema::hasColumn('customers', 'kecamatan')) {
            DB::statement("UPDATE customers c JOIN kecamatans k ON k.nama_kecamatan = c.kecamatan SET c.kecamatan_id = k.id WHERE c.kecamatan IS NOT NULL AND c.kecamatan_id IS NULL");
        }

        // Drop old free-text columns if they exist
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'kota')) {
                $table->dropColumn('kota');
            }
            if (Schema::hasColumn('customers', 'kecamatan')) {
                $table->dropColumn('kecamatan');
            }
        });
    }

    public function down(): void
    {
        // Recreate text columns (without data backfill)
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'kota')) {
                $table->string('kota')->nullable()->after('alamat');
            }
            if (!Schema::hasColumn('customers', 'kecamatan')) {
                $table->string('kecamatan')->nullable()->after('kota');
            }
        });

        // Optionally copy names from relations back to text (best-effort)
        DB::statement("UPDATE customers c LEFT JOIN kotas k ON c.kota_id = k.id SET c.kota = k.nama_kota WHERE c.kota IS NULL");
        DB::statement("UPDATE customers c LEFT JOIN kecamatans kc ON c.kecamatan_id = kc.id SET c.kecamatan = kc.nama_kecamatan WHERE c.kecamatan IS NULL");

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'kecamatan_id')) {
                $table->dropForeign(['kecamatan_id']);
                $table->dropColumn('kecamatan_id');
            }
            if (Schema::hasColumn('customers', 'kota_id')) {
                $table->dropForeign(['kota_id']);
                $table->dropColumn('kota_id');
            }
        });
    }
};

