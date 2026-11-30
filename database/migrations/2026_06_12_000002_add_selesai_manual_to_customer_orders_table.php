<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_orders', 'selesai_manual')) {
                $table->boolean('selesai_manual')
                    ->nullable()
                    ->after('is_selesai')
                    ->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            if (Schema::hasColumn('customer_orders', 'selesai_manual')) {
                $table->dropIndex(['selesai_manual']);
                $table->dropColumn('selesai_manual');
            }
        });
    }
};
