<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $table = 'surat_jalan_customer_pengeluaran';
    private string $uniqueIndex = 'surat_jalan_customer_pengeluaran_pengeluaran_id_unique';
    private string $regularIndex = 'sj_customer_pengeluaran_pengeluaran_id_index';

    public function up(): void
    {
        if (!Schema::hasTable($this->table)) {
            return;
        }

        if (!$this->indexExists($this->regularIndex)) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->index('pengeluaran_id', $this->regularIndex);
            });
        }

        if (!$this->uniqueIndexExists($this->uniqueIndex)) {
            return;
        }

        Schema::table($this->table, function (Blueprint $table) {
            $table->dropUnique($this->uniqueIndex);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable($this->table) || $this->uniqueIndexExists($this->uniqueIndex)) {
            return;
        }

        $hasDuplicatePengeluaran = DB::table($this->table)
            ->select('pengeluaran_id')
            ->groupBy('pengeluaran_id')
            ->havingRaw('COUNT(*) > 1')
            ->limit(1)
            ->exists();

        if ($hasDuplicatePengeluaran) {
            return;
        }

        Schema::table($this->table, function (Blueprint $table) {
            $table->unique('pengeluaran_id');
        });

        if ($this->indexExists($this->regularIndex)) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropIndex($this->regularIndex);
            });
        }
    }

    private function uniqueIndexExists(string $indexName): bool
    {
        return $this->indexExists($indexName, true);
    }

    private function indexExists(string $indexName, ?bool $unique = null): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $this->table)
            ->where('INDEX_NAME', $indexName)
            ->when($unique !== null, fn ($query) => $query->where('NON_UNIQUE', $unique ? 0 : 1))
            ->exists();
    }
};
