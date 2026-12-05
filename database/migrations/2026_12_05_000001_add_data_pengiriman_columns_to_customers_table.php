<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom data pengiriman sekolah yang ada di file "DAFTAR PENGIRIMAN BANJARMASIN.xlsx" tetapi
 * belum ada di tabel customers. Kolom lain di file itu sudah ada: Nama Sekolah (nama_customer),
 * Kecamatan (kecamatan_id), Alamat Sekolah (alamat), PIC Kepala Sekolah (nama_kepala_sekolah)
 * dan HP PIC (no_wa_kepala_sekolah).
 */
return new class extends Migration
{
    private const TABLE = 'customers';

    public function up(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table) {
            if (! Schema::hasColumn(self::TABLE, 'kode_zona')) {
                $table->string('kode_zona', 20)->nullable()->after('kecamatan_id')
                    ->comment('Kode zona pengiriman, misalnya BJM-01');
                $table->index('kode_zona');
            }

            if (! Schema::hasColumn(self::TABLE, 'klaster_area')) {
                $table->string('klaster_area', 100)->nullable()->after('kode_zona')
                    ->comment('Klaster area pengiriman (indikatif), dari nama area sekolah');
            }

            if (! Schema::hasColumn(self::TABLE, 'jumlah_siswa')) {
                $table->unsignedInteger('jumlah_siswa')->nullable()->after('klaster_area')
                    ->comment('Jumlah siswa / paket yang dikirim');
            }

            if (! Schema::hasColumn(self::TABLE, 'nama_operator')) {
                $table->string('nama_operator')->nullable()->after('no_wa_kepala_sekolah')
                    ->comment('Nama guru / operator sekolah, bisa lebih dari satu orang');
            }

            if (! Schema::hasColumn(self::TABLE, 'no_wa_operator')) {
                $table->string('no_wa_operator', 100)->nullable()->after('nama_operator')
                    ->comment('Nomor HP guru / operator, bisa lebih dari satu nomor');
            }

            if (! Schema::hasColumn(self::TABLE, 'link_google_maps')) {
                $table->text('link_google_maps')->nullable()->after('alamat')
                    ->comment('Tautan Google Maps lokasi sekolah');
            }

            if (! Schema::hasColumn(self::TABLE, 'catatan')) {
                $table->text('catatan')->nullable()->after('link_google_maps')
                    ->comment('Catatan pengiriman');
            }
        });
    }

    public function down(): void
    {
        Schema::table(self::TABLE, function (Blueprint $table) {
            if (Schema::hasColumn(self::TABLE, 'kode_zona')) {
                $table->dropIndex(['kode_zona']);
            }
        });

        Schema::table(self::TABLE, function (Blueprint $table) {
            $kolom = array_values(array_filter(
                ['kode_zona', 'klaster_area', 'jumlah_siswa', 'nama_operator', 'no_wa_operator', 'link_google_maps', 'catatan'],
                fn (string $nama) => Schema::hasColumn(self::TABLE, $nama)
            ));

            if ($kolom) {
                $table->dropColumn($kolom);
            }
        });
    }
};
