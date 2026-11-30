<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memindahkan data yang dulu tertulis langsung di kode (nama aplikasi, kop surat,
 * penanda tangan, dan nomor kontrak berita acara) ke tabel settings, supaya
 * setelah `php artisan migrate` tampilan dokumen tetap sama seperti sebelumnya.
 *
 * Setting yang sudah diisi lewat halaman Setting Perusahaan tidak ditimpa: yang
 * diisi hanya yang masih kosong atau masih berisi nilai otomatis dari .env.
 */
return new class extends Migration
{
    private const DATA_LAMA = [
        Setting::KEY_APP_NAME => 'INTERGATE',
        Setting::KEY_SIGNER_NAME => 'Singgih Rahardjo',
        Setting::KEY_SIGNER_TITLE => 'Direktur',
        Setting::KEY_CONTRACT_NUMBER => '000.3.2/033/SPK/SRGM/DISDIKBUD.IV/2026',
        // Gambar kop yang sudah ada di folder public/.
        Setting::KEY_KOP_SURAT => 'kop_smk.png',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        // Pastikan semua baris setting sistem ada, termasuk yang baru ditambahkan.
        Setting::seedApplicationDefaults();

        foreach (self::DATA_LAMA as $kunci => $nilai) {
            if ($kunci === Setting::KEY_KOP_SURAT && ! is_file(public_path($nilai))) {
                continue;
            }

            $baris = $this->baris($kunci);
            $sekarang = trim((string) ($baris->deskripsi ?? ''));

            if ($sekarang !== '' && $sekarang !== Setting::defaultValue($kunci)) {
                continue;
            }

            $this->simpan($kunci, $baris, $nilai);
        }

        Setting::forgetLoadedValues();
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        // Hanya mengembalikan setting yang isinya masih sama dengan data lama.
        foreach (self::DATA_LAMA as $kunci => $nilai) {
            $baris = $this->baris($kunci);

            if ($baris && trim((string) $baris->deskripsi) === $nilai) {
                $this->simpan($kunci, $baris, Setting::defaultValue($kunci));
            }
        }

        Setting::forgetLoadedValues();
    }

    private function baris(string $kunci): ?object
    {
        return DB::table('settings')
            ->where('nama_setting', $kunci)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();
    }

    private function simpan(string $kunci, ?object $baris, string $nilai): void
    {
        if ($baris) {
            DB::table('settings')
                ->where('id', $baris->id)
                ->update(['deskripsi' => $nilai, 'updated_at' => now()]);

            return;
        }

        DB::table('settings')->insert([
            'nama_setting' => $kunci,
            'deskripsi' => $nilai,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
