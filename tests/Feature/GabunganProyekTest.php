<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Perusahaan;
use App\Models\Proyek;
use App\Models\Setting;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Satu aplikasi untuk semua proyek: data, setting perusahaan, dan menu
 * mengikuti proyek akun yang login.
 */
class GabunganProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyekA;

    private Proyek $proyekB;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        Role::findOrCreate('admin', 'web');

        // Migrasi sudah membuat proyek pertama dari database yang ada.
        $this->proyekA = Proyek::query()->orderBy('id')->firstOrFail();
        $this->proyekA->update([
            'nama_aplikasi' => 'SILACAK A',
            'nama_perusahaan' => 'PT. PROYEK A',
            'penandatangan_nama' => 'Direktur A',
            'nomor_kontrak' => 'KONTRAK/A',
        ]);

        $this->proyekB = Proyek::query()->create([
            'kode' => 'proyek_b',
            'nama_aplikasi' => 'SILACAK B',
            'nama_perusahaan' => 'CV. PROYEK B',
            'penandatangan_nama' => 'Direktur B',
            'nomor_kontrak' => 'KONTRAK/B',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
        ]);

        $this->superadmin = $this->buatUser('super', null);
        $this->superadmin->assignRole('superadmin');
    }

    private function buatUser(string $nama, ?int $proyekId): User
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

    private function buatOrder(Proyek $proyek, string $nomor): CustomerOrder
    {
        return ProyekAktif::pakai($proyek->id, function () use ($nomor) {
            $customer = Customer::query()->create(['nama_customer' => 'Sekolah ' . $nomor]);

            return CustomerOrder::query()->create([
                'nomor' => $nomor,
                'tanggal' => now()->toDateString(),
                'customer_id' => $customer->id,
                'nama_customer' => $customer->nama_customer,
            ]);
        });
    }

    public function test_migrasi_membuat_proyek_pertama_dengan_tanggal_selesai_kosong(): void
    {
        $this->assertNotNull($this->proyekA->tanggal_mulai);
        $this->assertNull($this->proyekA->tanggal_selesai);
    }

    public function test_data_baru_otomatis_diberi_proyek_dan_query_tersaring(): void
    {
        $orderA = $this->buatOrder($this->proyekA, 'CO-0001');
        $orderB = $this->buatOrder($this->proyekB, 'CO-0001');

        $this->assertSame($this->proyekA->id, (int) $orderA->proyek_id);
        $this->assertSame($this->proyekB->id, (int) $orderB->proyek_id);

        $adminA = $this->buatUser('admin_a', $this->proyekA->id);
        $this->actingAs($adminA);

        $this->assertSame([$orderA->id], CustomerOrder::query()->pluck('id')->all());
        $this->assertNull(CustomerOrder::query()->find($orderB->id));
    }

    public function test_superadmin_semua_proyek_melihat_semua_data_dan_bisa_masuk_sebagai_proyek(): void
    {
        $orderA = $this->buatOrder($this->proyekA, 'CO-0001');
        $orderB = $this->buatOrder($this->proyekB, 'CO-0002');

        $this->actingAs($this->superadmin);
        $this->assertTrue(ProyekAktif::modeSemuaProyek());
        $this->assertEqualsCanonicalizing([$orderA->id, $orderB->id], CustomerOrder::query()->pluck('id')->all());

        $this->post(route('proyek.pilih'), ['proyek_id' => $this->proyekB->id])
            ->assertRedirect(route('dashboard'));

        $this->assertSame($this->proyekB->id, ProyekAktif::id());
        $this->assertSame([$orderB->id], CustomerOrder::query()->pluck('id')->all());

        $this->post(route('proyek.pilih'), ['proyek_id' => ''])->assertRedirect(route('dashboard'));
        $this->assertNull(ProyekAktif::id());
    }

    public function test_setting_perusahaan_dan_cetakan_mengikuti_proyek(): void
    {
        $this->actingAs($this->buatUser('admin_b', $this->proyekB->id));

        $this->assertSame('SILACAK B', Setting::appName());
        $this->assertSame('CV. PROYEK B', Perusahaan::current()->nama_perusahaan);
        $this->assertSame('Direktur B', Setting::signerName());
        $this->assertSame('KONTRAK/B', Setting::contractNumber());

        // Setting Perusahaan yang diubah admin proyek tersimpan di proyeknya saja.
        Setting::setValue(Setting::KEY_COMPANY_NAME, 'CV. PROYEK B BARU');
        $this->assertSame('CV. PROYEK B BARU', $this->proyekB->fresh()->nama_perusahaan);
        $this->assertSame('PT. PROYEK A', $this->proyekA->fresh()->nama_perusahaan);
    }

    public function test_menu_superadmin_semua_proyek_tanpa_activity(): void
    {
        $this->actingAs($this->superadmin);

        $judul = array_map(fn ($item) => trim($item['title']), \App\Helpers\MenuHelper::getMenuStructure());
        $this->assertContains('Kelola Proyek', $judul);
        $this->assertNotContains('Activity', $judul);
        $this->assertNotContains('Master Data', $judul);

        ProyekAktif::pilih($this->proyekA->id);
        $judul = array_map(fn ($item) => trim($item['title']), \App\Helpers\MenuHelper::getMenuStructure());
        $this->assertContains('Activity', $judul);
        $this->assertContains('Kelola Proyek', $judul);
    }

    public function test_admin_proyek_tidak_melihat_pilihan_proyek_dan_kelola_proyek(): void
    {
        $adminA = $this->buatUser('admin_a', $this->proyekA->id);
        $adminA->assignRole('superadmin');
        $this->actingAs($adminA);

        $this->assertFalse(ProyekAktif::isSuperadminGlobal());
        $judul = array_map(fn ($item) => trim($item['title']), \App\Helpers\MenuHelper::getMenuStructure());
        $this->assertNotContains('Kelola Proyek', $judul);

        $this->get(route('proyek.index'))->assertForbidden();
        $this->post(route('proyek.pilih'), ['proyek_id' => $this->proyekB->id])->assertForbidden();
    }

    public function test_halaman_proyek_wajib_pilih_proyek_di_mode_semua_proyek(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('customer_orders.index'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_dashboard_semua_proyek_dan_kelola_proyek_tampil(): void
    {
        $this->buatOrder($this->proyekA, 'CO-0001');
        $this->buatOrder($this->proyekB, 'CO-0001');

        $this->actingAs($this->superadmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan per Proyek')
            ->assertSee('SILACAK B');

        $this->get(route('proyek.index'))->assertOk()->assertSee('proyek_b');
        $this->get(route('proyek.create'))->assertOk();
        $this->get(route('proyek.edit', $this->proyekB))->assertOk();
    }

    public function test_tambah_dan_ubah_proyek(): void
    {
        $this->actingAs($this->superadmin)
            ->post(route('proyek.store'), [
                'kode' => 'cakra',
                'nama_aplikasi' => 'SILACAK Cakra',
                'nama_perusahaan' => 'PT. CAKRA INTERNUSA KREASITAMA',
                'status' => 'aktif',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '',
                'admin_name' => 'Admin Cakra',
                'admin_username' => 'admin_cakra',
                'admin_password' => 'rahasia123',
                'admin_password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('proyek.index'))
            ->assertSessionHasNoErrors();

        $cakra = Proyek::query()->where('kode', 'cakra')->firstOrFail();
        $this->assertNull($cakra->tanggal_selesai);
        $this->assertSame($cakra->id, (int) User::withoutGlobalScopes()->where('username', 'admin_cakra')->value('proyek_id'));

        $this->put(route('proyek.update', $cakra), [
            'kode' => 'cakra',
            'nama_aplikasi' => 'SILACAK Cakra',
            'nama_perusahaan' => 'PT. CAKRA INTERNUSA KREASITAMA',
            'status' => 'selesai',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-06-01',
        ])->assertSessionHasErrors('tanggal_selesai');

        $this->put(route('proyek.update', $cakra), [
            'kode' => 'cakra',
            'nama_aplikasi' => 'SILACAK Cakra',
            'nama_perusahaan' => 'PT. CAKRA INTERNUSA KREASITAMA',
            'status' => 'selesai',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-12-31', $cakra->fresh()->tanggal_selesai->toDateString());
    }

    public function test_unggah_logo_dan_kop_tampil_sebagai_pratinjau(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->actingAs($this->superadmin)
            ->put(route('proyek.update', $this->proyekB), [
                'kode' => 'proyek_b',
                'nama_aplikasi' => 'SILACAK B',
                'nama_perusahaan' => 'CV. PROYEK B',
                'status' => 'aktif',
                'tanggal_mulai' => '2026-07-01',
                'logo' => \Illuminate\Http\UploadedFile::fake()->image('logo_b.png', 120, 120),
                'kop_surat' => \Illuminate\Http\UploadedFile::fake()->image('kop_b.jpg', 800, 150),
            ])
            ->assertSessionHasNoErrors();

        $proyek = $this->proyekB->fresh();
        $this->assertStringStartsWith(Proyek::LOGO_DIRECTORY . '/', $proyek->logo_path);
        $this->assertStringStartsWith(Setting::KOP_SURAT_DIRECTORY . '/', $proyek->kop_surat_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists([$proyek->logo_path, $proyek->kop_surat_path]);
        $this->assertStringStartsWith('data:image/png;base64,', $proyek->logoDataUri());

        $this->get(route('proyek.edit', $proyek))
            ->assertOk()
            ->assertSee($proyek->logoUrl(), false)
            ->assertSee($proyek->kopUrl(), false)
            ->assertSee('Batal ganti');

        // Ganti logo: file lama dihapus.
        $lama = $proyek->logo_path;
        $this->put(route('proyek.update', $proyek), [
            'kode' => 'proyek_b',
            'nama_aplikasi' => 'SILACAK B',
            'nama_perusahaan' => 'CV. PROYEK B',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'logo' => \Illuminate\Http\UploadedFile::fake()->image('logo_baru.png', 100, 100),
        ])->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($lama);
        $this->assertSame($proyek->kop_surat_path, $proyek->fresh()->kop_surat_path);

        // Bukan gambar ditolak.
        $this->put(route('proyek.update', $proyek), [
            'kode' => 'proyek_b',
            'nama_aplikasi' => 'SILACAK B',
            'nama_perusahaan' => 'CV. PROYEK B',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'logo' => \Illuminate\Http\UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_nomor_dokumen_boleh_sama_di_proyek_berbeda(): void
    {
        $this->buatOrder($this->proyekA, 'CO-0001');

        $this->actingAs($this->buatUser('admin_b', $this->proyekB->id));
        $rule = ProyekAktif::unique('customer_orders', 'nomor');

        $validator = validator(['nomor' => 'CO-0001'], ['nomor' => [$rule]]);
        $this->assertFalse($validator->fails());
    }

    public function test_user_baru_dari_proyek_ikut_proyek_itu(): void
    {
        $this->actingAs($this->buatUser('admin_a', $this->proyekA->id));

        $baru = User::query()->create([
            'name' => 'Staf A',
            'username' => 'staf_a',
            'email' => 'staf_a@uji.test',
            'password' => 'rahasia',
        ]);

        $this->assertSame($this->proyekA->id, (int) $baru->proyek_id);
        $this->assertSame(0, DB::table('users')->where('id', $baru->id)->whereNull('proyek_id')->count());
    }
}
