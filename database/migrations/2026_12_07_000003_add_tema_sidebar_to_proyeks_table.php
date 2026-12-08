<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tema sidebar per proyek (App\Support\TemaSidebar). Kosong = tampilan bawaan seperti sebelumnya,
 * sampai superadmin memilih tema di Kelola Proyek.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proyeks') && ! Schema::hasColumn('proyeks', 'tema_sidebar')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->string('tema_sidebar', 40)->nullable()->after('warna');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('proyeks') && Schema::hasColumn('proyeks', 'tema_sidebar')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->dropColumn('tema_sidebar');
            });
        }
    }
};
