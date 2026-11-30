<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Satu aplikasi untuk semua proyek (dulu satu branch per proyek).
 *
 * - Tabel proyeks menyimpan identitas proyek, termasuk semua setting perusahaan
 *   yang dipakai di dokumen cetak.
 * - Database yang sudah berjalan menjadi proyek pertama: setting perusahaannya
 *   disalin ke proyek itu, dan semua data serta akun non-superadmin diberi proyek_id-nya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyeks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama_aplikasi')->nullable();
            $table->string('tagline')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('warna', 20)->nullable();
            $table->string('nama_perusahaan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('telepon', 60)->nullable();
            $table->string('kop_surat_path')->nullable();
            $table->string('penandatangan_nama')->nullable();
            $table->string('penandatangan_jabatan')->nullable();
            $table->string('nomor_kontrak')->nullable();
            $table->string('status', 20)->default('aktif')->index();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $proyekId = $this->buatProyekPertama();

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'proyek_id')) {
                $table->foreignId('proyek_id')->nullable()->after('id')->constrained('proyeks')->nullOnDelete();
            }
        });

        foreach ($this->tabelProyek() as $tabel) {
            if (! Schema::hasTable($tabel) || Schema::hasColumn($tabel, 'proyek_id')) {
                continue;
            }

            Schema::table($tabel, function (Blueprint $table) {
                $table->foreignId('proyek_id')->nullable()->after('id')->constrained('proyeks')->nullOnDelete();
            });

            // Role bawaan (superadmin, admin, dll.) dipakai bersama semua proyek.
            if ($tabel !== 'roles') {
                DB::table($tabel)->whereNull('proyek_id')->update(['proyek_id' => $proyekId]);
            }
        }

        // Role buatan penyedia ikut proyek penyedianya.
        if (Schema::hasColumn('roles', 'penyedia_id')) {
            DB::table('roles')->whereNotNull('penyedia_id')->update(['proyek_id' => $proyekId]);
        }

        // Akun lama milik proyek pertama, kecuali superadmin yang menjadi superadmin semua proyek.
        $superadminIds = $this->superadminIds();
        DB::table('users')
            ->whereNull('proyek_id')
            ->when($superadminIds !== [], fn ($q) => $q->whereNotIn('id', $superadminIds))
            ->update(['proyek_id' => $proyekId]);

        // Pemetaan id lama ke id baru saat data proyek lain diimpor (QR dan link lama).
        Schema::create('id_lama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->string('tabel', 80);
            $table->unsignedBigInteger('id_lama');
            $table->unsignedBigInteger('id_baru');
            $table->timestamps();

            $table->unique(['proyek_id', 'tabel', 'id_lama']);
            $table->index(['tabel', 'id_baru']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('id_lama');

        foreach (array_merge(['users'], $this->tabelProyek()) as $tabel) {
            if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, 'proyek_id')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('proyek_id');
                });
            }
        }

        Schema::dropIfExists('proyeks');
    }

    /**
     * Tabel induk dan master yang menjadi milik satu proyek. Tabel detail
     * (*_barangs, pivot) ikut induknya.
     */
    private function tabelProyek(): array
    {
        return [
            'penyedias',
            'roles',
            'settings',
            'barangs',
            'barang_varians',
            'barang_spesifikasis',
            'kategori_barangs',
            'sub_kategori_barangs',
            'vendors',
            'customers',
            'siswas',
            'gudangs',
            'ekspedisis',
            'kurirs',
            'purchase_orders',
            'ekstra_orders',
            'receivings',
            'stok_barangs',
            'customer_orders',
            'pengeluarans',
            'pengeluaran_antar_gudangs',
            'penerimaan_antar_gudangs',
            'surat_jalan_customers',
            'basts',
            'school_verification_notes',
        ];
    }

    private function buatProyekPertama(): int
    {
        $nilai = $this->settingLama();
        $namaAplikasi = $nilai[Setting::KEY_APP_NAME] ?? config('app.name');
        $kode = Str::slug((string) (env('PROYEK_KODE') ?: $namaAplikasi), '_') ?: 'utama';

        $mulai = collect(['customer_orders', 'purchase_orders'])
            ->filter(fn ($t) => Schema::hasTable($t))
            ->map(fn ($t) => DB::table($t)->min('created_at'))
            ->filter()
            ->min();

        return (int) DB::table('proyeks')->insertGetId([
            'kode' => $kode,
            'nama_aplikasi' => $namaAplikasi,
            'tagline' => $nilai[Setting::KEY_APP_TAGLINE] ?? null,
            'nama_perusahaan' => $nilai[Setting::KEY_COMPANY_NAME] ?? config('app.company'),
            'alamat' => $nilai[Setting::KEY_COMPANY_ADDRESS] ?? config('app.address'),
            'telepon' => $nilai[Setting::KEY_COMPANY_PHONE] ?? null,
            'kop_surat_path' => $nilai[Setting::KEY_KOP_SURAT] ?? null,
            'penandatangan_nama' => $nilai[Setting::KEY_SIGNER_NAME] ?? null,
            'penandatangan_jabatan' => $nilai[Setting::KEY_SIGNER_TITLE] ?? null,
            'nomor_kontrak' => $nilai[Setting::KEY_CONTRACT_NUMBER] ?? null,
            'status' => 'aktif',
            'tanggal_mulai' => $mulai ? substr((string) $mulai, 0, 10) : now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Setting sistem yang sudah tersimpan, baris terbaru menang. */
    private function settingLama(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return DB::table('settings')
            ->whereNull('deleted_at')
            ->whereIn('nama_setting', array_keys(Setting::defaultValues()))
            ->orderBy('id')
            ->pluck('deskripsi', 'nama_setting')
            ->map(fn ($v) => trim((string) $v) === '' ? null : $v)
            ->filter(fn ($v) => $v !== null)
            ->all();
    }

    private function superadminIds(): array
    {
        if (! Schema::hasTable('model_has_roles') || ! Schema::hasTable('roles')) {
            return [];
        }

        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereIn('roles.name', ['superadmin', 'Super Admin'])
            ->where('model_has_roles.model_type', 'App\\Models\\User')
            ->pluck('model_has_roles.model_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
};
