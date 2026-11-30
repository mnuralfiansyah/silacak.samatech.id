<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('kota')->nullable()->after('alamat');
            $table->string('kecamatan')->nullable()->after('kota');

            $table->index('kota');
            $table->index('kecamatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Dropping columns will also drop their indexes
            $table->dropColumn(['kota', 'kecamatan']);
        });
    }
};

