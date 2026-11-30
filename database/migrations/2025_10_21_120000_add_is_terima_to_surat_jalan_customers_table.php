<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_jalan_customers', 'is_terima')) {
                $table->boolean('is_terima')->default(false)->index()->after('customer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (Schema::hasColumn('surat_jalan_customers', 'is_terima')) {
                $table->dropColumn('is_terima');
            }
        });
    }
};

