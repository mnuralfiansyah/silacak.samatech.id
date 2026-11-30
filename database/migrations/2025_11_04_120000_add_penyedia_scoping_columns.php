<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Users: add penyedia_id (nullable for superadmin)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
            }
        });

        // Penyedias: link to owner user
        Schema::table('penyedias', function (Blueprint $table) {
            if (!Schema::hasColumn('penyedias', 'owner_user_id')) {
                $table->foreignId('owner_user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
        });

        // Purchase Orders
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });

        // Ekstra Orders
        Schema::table('ekstra_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('ekstra_orders', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });

        // Customer Orders
        Schema::table('customer_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_orders', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });

        // Pengeluarans
        Schema::table('pengeluarans', function (Blueprint $table) {
            if (!Schema::hasColumn('pengeluarans', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });

        // Surat Jalan Customers
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_jalan_customers', 'penyedia_id')) {
                $table->foreignId('penyedia_id')->nullable()->after('id')->constrained('penyedias')->nullOnDelete();
                $table->index('penyedia_id');
            }
        });
    }

    public function down(): void
    {
        // Drop FKs and columns in reverse
        Schema::table('surat_jalan_customers', function (Blueprint $table) {
            if (Schema::hasColumn('surat_jalan_customers', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });

        Schema::table('pengeluarans', function (Blueprint $table) {
            if (Schema::hasColumn('pengeluarans', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });

        Schema::table('customer_orders', function (Blueprint $table) {
            if (Schema::hasColumn('customer_orders', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });

        Schema::table('ekstra_orders', function (Blueprint $table) {
            if (Schema::hasColumn('ekstra_orders', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });

        Schema::table('penyedias', function (Blueprint $table) {
            if (Schema::hasColumn('penyedias', 'owner_user_id')) {
                $table->dropConstrainedForeignId('owner_user_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'penyedia_id')) {
                $table->dropConstrainedForeignId('penyedia_id');
            }
        });
    }
};

