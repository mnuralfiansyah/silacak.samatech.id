<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswas', function (Blueprint $table) {
            // Identitas Pribadi
            $table->string('nis')->nullable()->after('id');
            $table->string('nisn')->nullable()->after('nis');
            $table->string('nama_lengkap')->nullable()->after('nama');
            $table->string('nama_panggilan')->nullable();
            $table->string('kewarganegaraan')->nullable();
            $table->string('golongan_darah', 3)->nullable();
            $table->string('alamat_jalan')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('kode_pos', 20)->nullable();
            $table->string('email_siswa')->nullable();
            $table->unsignedSmallInteger('tinggi_badan')->nullable();
            $table->unsignedSmallInteger('berat_badan')->nullable();
            $table->string('bahasa_sehari_hari')->nullable();

            // Data Keluarga - Ayah
            $table->string('nik_ayah')->nullable();
            $table->string('ayah_tempat_lahir')->nullable();
            $table->date('ayah_tanggal_lahir')->nullable();
            $table->string('ayah_pendidikan')->nullable();
            $table->string('ayah_penghasilan_per_bulan')->nullable();
            $table->string('ayah_no_hp')->nullable();

            // Data Keluarga - Ibu
            $table->string('nik_ibu')->nullable();
            $table->string('ibu_tempat_lahir')->nullable();
            $table->date('ibu_tanggal_lahir')->nullable();
            $table->string('ibu_pendidikan')->nullable();
            $table->string('ibu_penghasilan_per_bulan')->nullable();
            $table->string('ibu_no_hp')->nullable();

            // Data Keluarga - Wali
            $table->string('wali_pekerjaan')->nullable();
            $table->string('wali_pendidikan')->nullable();
            $table->text('alamat_wali')->nullable();

            // Data Akademik
            $table->string('status_siswa')->nullable();
            $table->string('nomor_ijazah')->nullable();
            $table->date('tanggal_lulus')->nullable();
            $table->string('kelas_paralel')->nullable();
            $table->string('wali_kelas')->nullable();

            // Data Sekolah Sebelumnya
            $table->string('sekolah_asal')->nullable();
            $table->string('jenjang_sebelumnya')->nullable();
            $table->string('nomor_peserta_ujian_sebelumnya')->nullable();
            $table->string('npsn_sekolah_asal')->nullable();
            $table->text('alamat_sekolah_asal')->nullable();

            // Kondisi Khusus
            $table->string('disabilitas')->nullable();
            $table->text('kebutuhan_khusus')->nullable();
            $table->text('prestasi')->nullable();
            $table->text('riwayat_penyakit')->nullable();
            $table->string('nomor_kartu_program_pemerintah')->nullable();
            $table->string('status_tempat_tinggal')->nullable();
            $table->string('transportasi')->nullable();

            // Tambahan konsistensi existing (pastikan ada kolom2 dasar)
            if (!Schema::hasColumn('siswas', 'email')) {
                // no-op, only placeholder if needed later
            }
        });
    }

    public function down(): void
    {
        Schema::table('siswas', function (Blueprint $table) {
            $table->dropColumn([
                'nis','nisn','nama_lengkap','nama_panggilan','kewarganegaraan','golongan_darah','alamat_jalan','rt','rw','kode_pos','email_siswa','tinggi_badan','berat_badan','bahasa_sehari_hari',
                'nik_ayah','ayah_tempat_lahir','ayah_tanggal_lahir','ayah_pendidikan','ayah_penghasilan_per_bulan','ayah_no_hp',
                'nik_ibu','ibu_tempat_lahir','ibu_tanggal_lahir','ibu_pendidikan','ibu_penghasilan_per_bulan','ibu_no_hp',
                'wali_pekerjaan','wali_pendidikan','alamat_wali',
                'status_siswa','nomor_ijazah','tanggal_lulus','kelas_paralel','wali_kelas',
                'sekolah_asal','jenjang_sebelumnya','nomor_peserta_ujian_sebelumnya','npsn_sekolah_asal','alamat_sekolah_asal',
                'disabilitas','kebutuhan_khusus','prestasi','riwayat_penyakit','nomor_kartu_program_pemerintah','status_tempat_tinggal','transportasi'
            ]);
        });
    }
};

