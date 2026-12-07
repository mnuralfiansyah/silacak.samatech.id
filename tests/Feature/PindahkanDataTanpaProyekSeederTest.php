<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Ekspedisi;
use App\Models\Gudang;
use App\Models\KategoriBarang;
use App\Models\Kurir;
use App\Models\Proyek;
use App\Models\User;
use App\Models\Vendor;
use App\Support\ProyekAktif;
use Database\Seeders\PindahkanDataTanpaProyekSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PindahkanDataTanpaProyekSeederTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $srg;

    private Proyek $lain;

    private KategoriBarang $baju;

    private User $akunKurir;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        $this->srg = Proyek::query()->orderBy('id')->firstOrFail();
        $this->srg->update(['kode' => 'srg']);
        $this->lain = Proyek::query()->create(['kode' => 'lain', 'nama_aplikasi' => 'LAIN', 'nama_perusahaan' => 'CV. LAIN',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01']);
        ProyekAktif::lupakanCache();

        ProyekAktif::pakai($this->srg->id, function () {
            // Migrasi sudah membuat sebagian kategori bawaan; pakai yang ada supaya tidak ganda.
            $this->baju = KategoriBarang::firstOrCreate(['nama_kategori_barang' => 'Baju'], ['kode_kategori_barang' => 'baju']);
            KategoriBarang::firstOrCreate(['nama_kategori_barang' => 'Sepatu'], ['kode_kategori_barang' => 'sepatu']);
        });
        // Proyek lain punya kategori "Celana": tidak boleh dipakai untuk barang srg.
        ProyekAktif::pakai($this->lain->id, fn () => KategoriBarang::create(['nama_kategori_barang' => 'Celana', 'kode_kategori_barang' => 'celana']));

        $this->akunKurir = $this->user('kurir_srg', null);
        $this->user('admin_srg', null);
        $this->user('nyasar', null);

        // Data yang dibuat akun tanpa proyek: proyek_id kosong.
        $this->tanpaProyek(fn () => [
            Barang::create(['kode_barang' => 'BJU-07', 'nama_barang' => 'BAJU UK. 7', 'satuan' => 'pcs']),
            Barang::create(['kode_barang' => 'CLN-07', 'nama_barang' => 'CELANA UK. 7', 'satuan' => 'pcs']),
            Barang::create(['kode_barang' => 'SPT-30', 'nama_barang' => 'SEPATU - UK. 30', 'satuan' => 'pasang']),
            Barang::create(['kode_barang' => 'ATK-003', 'nama_barang' => 'PULPEN', 'satuan' => 'pcs']),
            Gudang::create(['nama_gudang' => 'Gudang SRG']),
            Vendor::create(['kode_vendor' => 'V-1', 'nama_vendor' => 'Vendor SRG']),
            Ekspedisi::create(['kode_ekspedisi' => 'E-1', 'nama_ekspedisi' => 'Ekspedisi SRG']),
            Kurir::create(['nama_kurir' => 'Kurir SRG', 'user_id' => $this->akunKurir->id]),
        ]);
    }

    public function test_pratinjau_melaporkan_tanpa_mengubah_data(): void
    {
        // Migrasi bisa sudah membuat kategori ATK; dihapus supaya jalur "kategori dibuat" teruji.
        DB::table('kategori_barangs')->where('nama_kategori_barang', 'Alat Tulis Sekolah')->delete();

        $hasil = (new PindahkanDataTanpaProyekSeeder())->terapkan('srg', true);

        $this->assertTrue($hasil['dry_run']);
        $this->assertCount(4, $hasil['dipindah']['barangs']);
        $this->assertCount(1, $hasil['dipindah']['kurirs']);
        $this->assertContains('Alat Tulis Sekolah', $hasil['kategori_dibuat']);
        $this->assertSame(['#' . $this->barang('CLN-07')->id . ' CELANA UK. 7'], $hasil['tanpa_kategori']);

        $this->assertSame(4, DB::table('barangs')->whereNull('proyek_id')->count());
        $this->assertNull(DB::table('kategori_barangs')->where('nama_kategori_barang', 'Alat Tulis Sekolah')->value('id'));
        $this->assertNull(DB::table('users')->where('username', 'kurir_srg')->value('proyek_id'));
        $this->assertSame(0, DB::table('audits')->where('tags', 'like', 'pindahkan-data-tanpa-proyek%')->count());
    }

    public function test_terapkan_memindahkan_data_kategori_gender_dan_akun(): void
    {
        $hasil = (new PindahkanDataTanpaProyekSeeder())->terapkan('srg', false, ['admin_srg']);

        foreach (['barangs', 'gudangs', 'vendors', 'ekspedisis', 'kurirs'] as $tabel) {
            $this->assertSame(0, DB::table($tabel)->whereNull('proyek_id')->count(), $tabel);
        }
        $this->assertSame($this->baju->id, (int) $this->barang('BJU-07')->kategori_barang_id);
        $this->assertNull($this->barang('CLN-07')->kategori_barang_id, 'Kategori Celana milik proyek lain tidak dipakai.');
        $this->assertSame('pria', $this->barang('CLN-07')->gender);
        $this->assertSame('Sepatu', DB::table('kategori_barangs')->where('id', $this->barang('SPT-30')->kategori_barang_id)->value('nama_kategori_barang'));

        $atk = DB::table('kategori_barangs')->where('nama_kategori_barang', 'Alat Tulis Sekolah')->sole();
        $this->assertSame($this->srg->id, (int) $atk->proyek_id);
        $this->assertSame((int) $atk->id, (int) $this->barang('ATK-003')->kategori_barang_id);

        $this->assertSame($this->srg->id, (int) DB::table('users')->where('username', 'kurir_srg')->value('proyek_id'));
        $this->assertSame($this->srg->id, (int) DB::table('users')->where('username', 'admin_srg')->value('proyek_id'));
        $this->assertNull(DB::table('users')->where('username', 'nyasar')->value('proyek_id'));
        $this->assertTrue(collect($hasil['akun_tanpa_proyek_tersisa'])->contains(fn ($a) => str_ends_with($a, 'nyasar')));

        $this->assertGreaterThan(0, DB::table('audits')->where('tags', 'pindahkan-data-tanpa-proyek-2026-12-07')->count());

        // Menjalankan ulang aman: tidak ada lagi yang dipindah.
        $ulang = (new PindahkanDataTanpaProyekSeeder())->terapkan('srg');
        $this->assertSame([], $ulang['dipindah']);
    }

    public function test_kode_barang_bentrok_membatalkan_semua(): void
    {
        ProyekAktif::pakai($this->srg->id, fn () => Barang::create(['kode_barang' => 'BJU-07', 'nama_barang' => 'BAJU LAIN', 'satuan' => 'pcs']));

        try {
            (new PindahkanDataTanpaProyekSeeder())->terapkan('srg');
            $this->fail('Seharusnya gagal karena kode barang bentrok.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('BJU-07', $e->getMessage());
        }

        $this->assertSame(4, DB::table('barangs')->whereNull('proyek_id')->count());
        $this->assertNull(DB::table('users')->where('username', 'kurir_srg')->value('proyek_id'));
    }

    public function test_proyek_wajib_dipilih_dan_akun_salah_ditolak(): void
    {
        $seeder = new PindahkanDataTanpaProyekSeeder();

        $this->assertGagal(fn () => $seeder->terapkan(''), 'Pilih proyek tujuan dengan SEEDER_PROYEK');
        $this->assertGagal(fn () => $seeder->terapkan('tidak_ada'), 'Proyek "tidak_ada" tidak ditemukan');
        $this->assertGagal(fn () => $seeder->terapkan('srg', false, ['siapa']), 'Akun SEEDER_AKUN tidak ditemukan: siapa');

        $this->user('admin_lain', $this->lain->id);
        $this->assertGagal(fn () => $seeder->terapkan('srg', false, ['admin_lain']), 'sudah milik proyek lain');

        $this->user('super', null)->assignRole('superadmin');
        $this->assertGagal(fn () => $seeder->terapkan('srg', false, ['super']), 'superadmin');

        $this->assertSame(4, DB::table('barangs')->whereNull('proyek_id')->count());
    }

    public function test_migrasi_memindahkan_ke_srg_tanpa_menghubungkan_akun_admin(): void
    {
        $this->migrasi()->up();

        foreach (['barangs', 'gudangs', 'vendors', 'ekspedisis', 'kurirs'] as $tabel) {
            $this->assertSame(0, DB::table($tabel)->whereNull('proyek_id')->count(), $tabel);
        }
        $this->assertSame($this->srg->id, (int) $this->barang('BJU-07')->proyek_id);
        $this->assertSame($this->srg->id, (int) DB::table('users')->where('username', 'kurir_srg')->value('proyek_id'));
        $this->assertNull(DB::table('users')->where('username', 'admin_srg')->value('proyek_id'), 'Akun umum tidak ikut dihubungkan.');

        // Dijalankan ulang (misalnya migrate di server lain yang datanya sudah rapi): tidak berbuat apa-apa.
        $this->migrasi()->up();
        $this->assertSame($this->srg->id, (int) $this->barang('BJU-07')->proyek_id);
    }

    public function test_migrasi_tidak_berbuat_apa_apa_tanpa_proyek_srg(): void
    {
        $this->srg->update(['kode' => 'intergate']);
        ProyekAktif::lupakanCache();

        $this->migrasi()->up();

        $this->assertSame(4, DB::table('barangs')->whereNull('proyek_id')->count());
        $this->assertNull(DB::table('users')->where('username', 'kurir_srg')->value('proyek_id'));
    }

    private function migrasi(): object
    {
        return require database_path('migrations/2026_12_07_000001_pindahkan_data_tanpa_proyek_ke_srg.php');
    }

    private function assertGagal(callable $aksi, string $pesan): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya gagal: ' . $pesan);
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }
    }

    private function tanpaProyek(callable $buat): void
    {
        foreach (ProyekAktif::pakai($this->srg->id, $buat) as $model) {
            DB::table($model->getTable())->where('id', $model->id)->update(['proyek_id' => null]);
        }
    }

    private function barang(string $kode): object
    {
        return DB::table('barangs')->where('kode_barang', $kode)->whereNull('deleted_at')->orderBy('id')->first();
    }

    private function user(string $nama, ?int $proyekId): User
    {
        return User::forceCreate([
            'name' => $nama,
            'username' => $nama,
            'email' => $nama . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
            'proyek_id' => $proyekId,
        ]);
    }
}
