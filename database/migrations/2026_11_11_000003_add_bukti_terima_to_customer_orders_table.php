<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            foreach (['bukti_terima_uploaded_at', 'bukti_terima_validated_at'] as $column) {
                if (! Schema::hasColumn('customer_orders', $column)) {
                    $table->dateTime($column)->nullable()->index();
                }
            }
            foreach (['bukti_terima_uploaded_by', 'bukti_terima_validated_by'] as $column) {
                if (! Schema::hasColumn('customer_orders', $column)) {
                    $table->foreignId($column)->nullable()->constrained('users')->nullOnDelete();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            foreach (['bukti_terima_uploaded_by', 'bukti_terima_validated_by'] as $column) {
                if (Schema::hasColumn('customer_orders', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
            foreach (['bukti_terima_uploaded_at', 'bukti_terima_validated_at'] as $column) {
                if (Schema::hasColumn('customer_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
