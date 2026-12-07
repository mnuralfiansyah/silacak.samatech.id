<?php

use Database\Seeders\PindahkanDataTanpaProyekSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Data master yang dibuat akun "admin" (akun bawaan tanpa proyek) pada 5 Desember 2026 tersimpan
 * tanpa proyek: 48 barang seragam/sepatu/tas/ATK, gudang, vendor SAMARAYA, ekspedisi, dan kurir.
 * Semuanya milik proyek srg (Samatech Raya Group), jadi dipindah ke sana lewat
 * PindahkanDataTanpaProyekSeeder: kategori dan gender barang dilengkapi, kategori "Alat Tulis
 * Sekolah" dibuat untuk ATK, dan akun kurirnya dihubungkan ke srg. Akun "admin" sendiri sengaja
 * TIDAK dihubungkan: selain superadmin, akun tanpa proyek tidak boleh login.
 *
 * Satu transaksi; bila ada yang janggal (kode barang bentrok, kategori ganda) migrasi gagal tanpa
 * mengubah apa pun. Tanpa proyek srg (instalasi lain, database testing) migrasi ini tidak berbuat
 * apa-apa. Perubahannya tercatat di tabel audits dengan tag pindahkan-data-tanpa-proyek-2026-12-07.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('proyeks')
            || ! DB::table('proyeks')->where('kode', 'srg')->whereNull('deleted_at')->exists()) {
            return;
        }

        $hasil = (new PindahkanDataTanpaProyekSeeder())->terapkan('srg');

        $ringkas = [];
        foreach ($hasil['dipindah'] as $tabel => $daftar) {
            $ringkas[] = $tabel . ' ' . count($daftar);
        }
        if (! $ringkas) {
            return;
        }

        $pesan = 'Data tanpa proyek dipindah ke srg: ' . implode(', ', $ringkas)
            . '; kategori diisi ' . count($hasil['kategori_diisi'])
            . ', kategori dibuat ' . (implode(', ', $hasil['kategori_dibuat']) ?: '-')
            . ', gender diisi ' . count($hasil['gender_diisi'])
            . ', akun dihubungkan ' . (implode(', ', $hasil['akun_dihubungkan']) ?: '-')
            . '. Akun non-superadmin tanpa proyek (tidak bisa login): ' . (implode(', ', $hasil['akun_tanpa_proyek_tersisa']) ?: '-') . '.';
        Log::info($pesan, ['barang_tanpa_kategori' => $hasil['tanpa_kategori']]);
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            fwrite(STDOUT, '  ' . $pesan . PHP_EOL);
        }
    }

    /** Tidak dibalik otomatis: nilai lamanya ada di tabel audits (tag di atas). */
    public function down(): void
    {
    }
};
