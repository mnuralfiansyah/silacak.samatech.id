<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom nip_kepala_sekolah pada tabel customer.
 *
 * Tipe sengaja string(18), BUKAN integer/bigint. NIP PNS panjangnya
 * 18 digit dan sering diawali angka yang tidak boleh hilang, jadi harus
 * disimpan sebagai teks.
 *
 * Nullable karena kepala sekolah swasta umumnya tidak ber-NIP.
 */
return new class extends Migration
{
    private const TABLE = 'customers';

    private const COLUMN = 'nip_kepala_sekolah';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            throw new RuntimeException('Tabel ' . self::TABLE . ' tidak ditemukan.');
        }

        if (Schema::hasColumn(self::TABLE, self::COLUMN)) {
            return; // sudah ada, tidak perlu apa-apa
        }

        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->string(self::COLUMN, 18)
                ->nullable()
                ->after('nama_kepala_sekolah')
                ->comment('NIP kepala sekolah, 18 digit, disimpan sebagai teks');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        if (! Schema::hasColumn(self::TABLE, self::COLUMN)) {
            return;
        }

        Schema::table(self::TABLE, function (Blueprint $table) {
            $table->dropColumn(self::COLUMN);
        });
    }
};