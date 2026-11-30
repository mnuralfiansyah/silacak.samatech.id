<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'npsn')) {
                $table->string('npsn', 20)->nullable()->after('id');
            }

            if (!Schema::hasColumn('customers', 'nama_kepala_sekolah')) {
                $table->string('nama_kepala_sekolah', 100)->nullable()->after('npsn');
            }

            if (!Schema::hasColumn('customers', 'no_wa_kepala_sekolah')) {
                $table->string('no_wa_kepala_sekolah', 20)->nullable()->after('nama_kepala_sekolah');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['npsn', 'nama_kepala_sekolah', 'no_wa_kepala_sekolah']);
        });
    }
};
