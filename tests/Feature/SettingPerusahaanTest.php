<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Nama aplikasi, nama perusahaan, dan kop surat diambil dari tabel settings
 * (menu Setting Perusahaan), bukan ditulis di kode.
 */
class SettingPerusahaanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Role::findOrCreate('superadmin', 'web');
        $this->admin = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => 'admin_uji',
            'email' => 'admin@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('superadmin');
    }

    public function test_migrate_fresh_mengisi_semua_setting_sistem(): void
    {
        foreach (Setting::systemKeys() as $kunci) {
            $this->assertDatabaseHas('settings', ['nama_setting' => $kunci, 'deleted_at' => null]);
        }

        $this->assertNotSame('', Setting::companyName());
    }

    public function test_migrate_memindahkan_data_lama_dari_kode_ke_setting(): void
    {
        $this->assertSame('INTERGATE', Setting::appName());
        $this->assertSame('Singgih Rahardjo', Setting::signerName());
        $this->assertSame('Direktur', Setting::signerTitle());
        $this->assertSame('000.3.2/033/SPK/SRGM/DISDIKBUD.IV/2026', Setting::contractNumber());
        $this->assertSame('kop_smk.png', Setting::kopSuratPath());
        $this->assertSame(
            'data:image/png;base64,' . base64_encode(file_get_contents(public_path('kop_smk.png'))),
            Setting::kopSuratDataUri()
        );
    }

    public function test_migrate_ulang_tidak_menimpa_isian_setting_perusahaan(): void
    {
        Setting::setValue(Setting::KEY_APP_NAME, 'Aplikasi Klien');
        Setting::setValue(Setting::KEY_SIGNER_NAME, 'Siti Aminah');
        Setting::setValue(Setting::KEY_CONTRACT_NUMBER, 'KONTRAK/BARU/2027');
        Setting::setValue(Setting::KEY_KOP_SURAT, 'settings/kop-klien.png');

        $this->migrasiDataLama()->up();

        $this->assertSame('Aplikasi Klien', Setting::appName());
        $this->assertSame('Siti Aminah', Setting::signerName());
        $this->assertSame('KONTRAK/BARU/2027', Setting::contractNumber());
        $this->assertSame('settings/kop-klien.png', Setting::kopSuratPath());
    }

    public function test_migrate_mengganti_nilai_otomatis_dari_env(): void
    {
        DB::table('settings')
            ->where('nama_setting', Setting::KEY_APP_NAME)
            ->update(['deskripsi' => Setting::defaultValue(Setting::KEY_APP_NAME)]);

        $this->migrasiDataLama()->up();

        $this->assertSame('INTERGATE', Setting::appName());
        $this->assertSame(1, Setting::query()->where('nama_setting', Setting::KEY_APP_NAME)->count());
    }

    public function test_rollback_hanya_mengembalikan_data_lama_yang_belum_diubah(): void
    {
        // Migrasi data lama bekerja di tabel settings, yaitu identitas umum aplikasi
        // yang dipakai bila belum ada proyek.
        $this->tanpaProyek();
        Setting::setValue(Setting::KEY_SIGNER_NAME, 'Siti Aminah');

        $this->migrasiDataLama()->down();

        $this->assertSame('Siti Aminah', Setting::signerName());
        $this->assertSame(Setting::defaultValue(Setting::KEY_APP_NAME), Setting::appName());
        $this->assertSame('', Setting::contractNumber());
        $this->assertSame('', Setting::kopSuratPath());
    }

    public function test_nama_aplikasi_dan_perusahaan_tampil_dari_setting(): void
    {
        Setting::setValue(Setting::KEY_APP_NAME, 'Aplikasi Uji');
        Setting::setValue(Setting::KEY_APP_TAGLINE, 'Sistem Distribusi Uji');
        Setting::setValue(Setting::KEY_COMPANY_NAME, 'PT Uji Coba');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Aplikasi Uji | Sign In</title>', false)
            ->assertSee('Sistem Distribusi Uji');

        $this->actingAs($this->admin)
            ->get(route('perusahaan.edit'))
            ->assertOk()
            ->assertSee('<title>Aplikasi Uji | Setting Perusahaan </title>', false)
            ->assertSee('<span class="brand-text font-weight-light">Aplikasi Uji</span>', false)
            ->assertSee('Copyright &copy; ' . date('Y') . ' PT Uji Coba', false);
    }

    public function test_keterangan_aplikasi_boleh_dikosongkan(): void
    {
        Setting::setValue(Setting::KEY_APP_TAGLINE, 'Sistem Distribusi Uji');
        Setting::setValue(Setting::KEY_APP_TAGLINE, null);

        $this->assertSame('', Setting::appTagline());
        $this->get(route('login'))->assertOk()->assertDontSee('class="tagline"', false);
    }

    public function test_nama_wajib_kembali_ke_nilai_awal_bila_kosong(): void
    {
        DB::table('proyeks')->update(['nama_aplikasi' => '']);
        \App\Support\ProyekAktif::lupakanCache();
        app()->forgetScopedInstances();
        $this->assertSame(Setting::defaultValue(Setting::KEY_APP_NAME), Setting::appName());

        $this->tanpaProyek();
        DB::table('settings')->where('nama_setting', Setting::KEY_APP_NAME)->update(['deskripsi' => '']);
        Setting::forgetLoadedValues();

        $this->assertSame(Setting::defaultValue(Setting::KEY_APP_NAME), Setting::appName());
    }

    public function test_perubahan_setting_langsung_terbaca_di_request_berikutnya(): void
    {
        $this->assertNotSame('Nama Lama', Setting::appName());

        // Diubah langsung di database (misalnya oleh worker lain). Setting sistem
        // sekarang disimpan di data proyek.
        DB::table('proyeks')->update(['nama_aplikasi' => 'Nama Baru']);

        // Octane membuang instance scoped setiap request selesai.
        app()->forgetScopedInstances();

        $this->assertSame('Nama Baru', Setting::appName());
    }

    public function test_simpan_setting_perusahaan_beserta_kop_surat(): void
    {
        $this->actingAs($this->admin)
            ->put(route('perusahaan.update'), $this->isianForm([
                'kop_surat' => UploadedFile::fake()->image('kop.png', 800, 120),
            ]))
            ->assertRedirect(route('perusahaan.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Aplikasi Baru', Setting::appName());
        $this->assertSame('', Setting::appTagline());
        $this->assertSame('PT Baru Jaya', Setting::companyName());
        $this->assertSame('Jl. Contoh No. 1', Setting::companyAddress());
        $this->assertSame('0541 123456', Setting::companyPhone());
        $this->assertSame('Budi Santoso', Setting::signerName());
        $this->assertSame('Direktur Utama', Setting::signerTitle());
        $this->assertDatabaseHas('perusahaan', ['id' => 1, 'nama_perusahaan' => 'PT Baru Jaya', 'alamat' => 'Jl. Contoh No. 1']);

        $kop = Setting::kopSuratPath();
        Storage::disk('public')->assertExists($kop);
        $this->assertStringStartsWith('data:image/png;base64,', Setting::kopSuratDataUri());
        // Kop bawaan di public/ yang diganti tidak ikut dihapus.
        $this->assertFileExists(public_path('kop_smk.png'));

        // Ganti kop: file lama dihapus.
        $this->actingAs($this->admin)
            ->put(route('perusahaan.update'), $this->isianForm([
                'kop_surat' => UploadedFile::fake()->image('kop-baru.jpg', 800, 120),
            ]))
            ->assertSessionHasNoErrors();

        $kopBaru = Setting::kopSuratPath();
        $this->assertNotSame($kop, $kopBaru);
        Storage::disk('public')->assertMissing($kop);
        $this->assertStringStartsWith('data:image/jpeg;base64,', Setting::kopSuratDataUri());

        // Hapus kop: dokumen kembali memakai kop teks.
        $this->actingAs($this->admin)
            ->put(route('perusahaan.update'), $this->isianForm(['hapus_kop_surat' => '1']))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($kopBaru);
        $this->assertSame('', Setting::kopSuratPath());
        $this->assertNull(Setting::kopSuratDataUri());
    }

    public function test_kop_surat_harus_gambar_jpg_atau_png(): void
    {
        $this->actingAs($this->admin)
            ->from(route('perusahaan.edit'))
            ->put(route('perusahaan.update'), $this->isianForm([
                'kop_surat' => UploadedFile::fake()->create('kop.pdf', 10, 'application/pdf'),
            ]))
            ->assertRedirect(route('perusahaan.edit'))
            ->assertSessionHasErrors('kop_surat');

        $this->assertSame('kop_smk.png', Setting::kopSuratPath());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_kop_surat_di_luar_folder_setting_diabaikan(): void
    {
        Storage::disk('public')->put('media/lain.png', UploadedFile::fake()->image('lain.png')->getContent());

        foreach (['media/lain.png', '../.env', '../public/kop_smk.png', 'index.php', 'tidak-ada.png'] as $path) {
            Setting::setValue(Setting::KEY_KOP_SURAT, $path);
            $this->assertNull(Setting::kopSuratDataUri(), $path);
        }
    }

    public function test_berita_acara_memakai_setting_perusahaan(): void
    {
        Setting::setValue(Setting::KEY_COMPANY_NAME, 'PT Uji Coba');
        Setting::setValue(Setting::KEY_COMPANY_ADDRESS, 'Jl. Uji No. 7, Samarinda');
        Setting::setValue(Setting::KEY_COMPANY_PHONE, '0541 777');
        Setting::setValue(Setting::KEY_SIGNER_NAME, 'Siti Aminah');
        Setting::setValue(Setting::KEY_SIGNER_TITLE, 'Direktur Utama');
        Setting::setValue(Setting::KEY_CONTRACT_NUMBER, 'SPK/UJI/2026');
        Setting::setValue(Setting::KEY_KOP_SURAT, null);

        $html = $this->renderBeritaAcara();

        $this->assertStringContainsString('<strong>SPK/UJI/2026</strong>', $html);
        $this->assertStringContainsString('<div class="company-name">PT Uji Coba</div>', $html);
        $this->assertStringContainsString('Telp. 0541 777', $html);
        $this->assertStringContainsString('<td>Siti Aminah</td>', $html);
        $this->assertStringContainsString('<td class="sig-name">Siti Aminah</td>', $html);
        $this->assertStringContainsString('<td>Direktur Utama</td>', $html);
        $this->assertStringContainsString('<td>Jl. Uji No. 7, Samarinda</td>', $html);
        $this->assertStringNotContainsString('img class="kop-surat"', $html);

        // Dengan gambar kop, kop teks diganti gambar.
        $path = UploadedFile::fake()->image('kop.png', 800, 120)->store(Setting::KOP_SURAT_DIRECTORY, 'public');
        Setting::setValue(Setting::KEY_KOP_SURAT, $path);

        $html = $this->renderBeritaAcara();

        $this->assertStringContainsString('<img class="kop-surat" src="data:image/png;base64,', $html);
        $this->assertStringNotContainsString('<div class="company-name">', $html);
    }

    public function test_setting_sistem_terlindungi_di_daftar_setting(): void
    {
        $appName = Setting::query()->where('nama_setting', Setting::KEY_APP_NAME)->firstOrFail();

        $this->actingAs($this->admin)
            ->deleteJson(route('settings.destroy', $appName->id))
            ->assertStatus(422);
        $this->assertNotSoftDeleted($appName);

        $this->actingAs($this->admin)
            ->get(route('settings.edit', $appName->id))
            ->assertRedirect(route('perusahaan.edit'));

        $this->actingAs($this->admin)
            ->put(route('settings.update', $appName->id), ['nama_setting' => 'diganti', 'deskripsi' => 'x'])
            ->assertRedirect(route('perusahaan.edit'));
        $this->assertDatabaseHas('settings', ['id' => $appName->id, 'nama_setting' => Setting::KEY_APP_NAME]);

        $this->actingAs($this->admin)
            ->post(route('settings.store'), ['nama_setting' => Setting::KEY_COMPANY_NAME, 'deskripsi' => 'Palsu'])
            ->assertSessionHasErrors('nama_setting');
        $this->assertSame(1, Setting::query()->where('nama_setting', Setting::KEY_COMPANY_NAME)->count());
    }

    public function test_setting_biasa_tetap_bisa_dikelola(): void
    {
        $this->actingAs($this->admin)
            ->post(route('settings.store'), ['nama_setting' => 'catatan_bebas', 'deskripsi' => 'Isi'])
            ->assertRedirect(route('settings.index'));

        $setting = Setting::query()->where('nama_setting', 'catatan_bebas')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('settings.store'), ['nama_setting' => 'catatan_bebas', 'deskripsi' => 'Kembar'])
            ->assertSessionHasErrors('nama_setting');

        $this->actingAs($this->admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('catatan_bebas');

        $this->actingAs($this->admin)
            ->deleteJson(route('settings.destroy', $setting->id))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertSoftDeleted($setting);
    }

    private function isianForm(array $tambahan = []): array
    {
        return array_merge([
            'app_name' => 'Aplikasi Baru',
            'app_tagline' => '',
            'nama_perusahaan' => 'PT Baru Jaya',
            'alamat' => 'Jl. Contoh No. 1',
            'telepon' => '0541 123456',
            'penanda_tangan' => 'Budi Santoso',
            'jabatan_penanda_tangan' => 'Direktur Utama',
        ], $tambahan);
    }

    private function migrasiDataLama(): object
    {
        return require database_path('migrations/2026_10_05_000002_pindahkan_data_lama_ke_settings.php');
    }

    private function renderBeritaAcara(): string
    {
        $sj = (new SuratJalanCustomer())->forceFill(['nomor_surat_jalan' => 'SJ-UJI-1']);
        $sj->setRelation('customer', (new Customer())->forceFill([
            'nama_customer' => 'SMKN Uji',
            'alamat' => 'Jl. Sekolah',
        ]));

        return view('outbound.surat_jalan_customers.cetak_berita_acara', [
            'sj' => $sj,
            'rincianBarangKategori' => ['seragam' => 2, 'tas' => 1, 'sepatu' => 1],
        ])->render();
    }

    /** Hapus semua proyek supaya identitas umum dari tabel settings yang dipakai. */
    private function tanpaProyek(): void
    {
        \App\Models\Proyek::query()->withTrashed()->get()->each->forceDelete();
        \App\Support\ProyekAktif::lupakanCache();
        app()->forgetScopedInstances();
        Setting::forgetLoadedValues();
    }
}
