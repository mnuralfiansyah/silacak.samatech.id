<?php

namespace Tests\Feature;

use App\Http\Controllers\Master\UserController;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\User;
use App\Support\KurirPinGate;
use App\Support\ProyekAktif;
use App\Support\RoleProyek;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Proyek baru sekaligus akun admin-nya, role yang hanya berlaku di proyeknya, dan PIN kurir
 * per proyek.
 */
class ProyekAkunRolePinTest extends TestCase
{
    use RefreshDatabase;

    private const IZIN = ['view.roles', 'create.roles', 'edit.roles', 'delete.roles', 'view.users', 'create.users', 'edit.users',
        'view.barangs', 'delete.barangs'];

    private Proyek $proyekA;

    private Proyek $proyekB;

    private User $super;

    private Role $roleAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['kurir.pin' => '246810']);

        foreach (self::IZIN as $izin) {
            Permission::findOrCreate($izin, 'web');
        }
        Role::findOrCreate('superadmin', 'web');
        Role::findOrCreate('sekolah', 'web');
        Role::findOrCreate('kurir', 'web');
        $this->roleAdmin = Role::findOrCreate('admin', 'web');
        $this->roleAdmin->syncPermissions(self::IZIN);

        $this->proyekA = Proyek::query()->orderBy('id')->firstOrFail();
        $this->proyekA->update(['kode' => 'proyek_a', 'nama_aplikasi' => 'SILACAK A', 'nama_perusahaan' => 'CV. A']);
        $this->proyekB = Proyek::query()->create(['kode' => 'proyek_b', 'nama_aplikasi' => 'SILACAK B', 'nama_perusahaan' => 'CV. B',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01']);
        ProyekAktif::lupakanCache();

        $this->super = $this->user('super', null);
        $this->super->assignRole('superadmin');
    }

    // ------------------------------------------------------------------ tambah proyek + akun admin

    public function test_tambah_proyek_sekaligus_membuat_akun_admin_proyek_itu(): void
    {
        $this->actingAs($this->super)->post(route('proyek.store'), $this->dataProyek() + ['pin_kurir' => '482915'])
            ->assertRedirect(route('proyek.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $cakra = Proyek::query()->where('kode', 'cakra')->firstOrFail();
        $admin = User::withoutGlobalScopes()->where('username', 'admin_cakra')->firstOrFail();
        $this->assertSame($cakra->id, (int) $admin->proyek_id);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertSame([$this->roleAdmin->id], $admin->roles()->pluck('roles.id')->all(), 'Role admin bawaan, bukan role baru.');

        // PIN tersimpan terenkripsi, tetapi terbaca sebagai PIN-nya.
        $this->assertSame('482915', $cakra->pin_kurir);
        $this->assertNotSame('482915', DB::table('proyeks')->where('id', $cakra->id)->value('pin_kurir'));

        // Akun admin langsung bisa login dan masuk ke proyeknya.
        $this->post(route('logout'));
        $this->post('/login', ['email' => 'admin_cakra', 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($admin);
        $this->assertSame($cakra->id, ProyekAktif::id());
    }

    public function test_akun_admin_dan_pin_divalidasi_tanpa_membuat_proyek_setengah_jadi(): void
    {
        $this->proyekA->aturPinKurir('111111');
        $this->proyekA->save();
        $this->user('sudah_ada', $this->proyekA->id);
        $jumlahProyek = Proyek::query()->count();

        $kirim = fn (array $ubah) => $this->actingAs($this->super)->post(route('proyek.store'), array_merge($this->dataProyek(), $ubah));

        $kirim(['admin_username' => 'sudah_ada'])->assertSessionHasErrors(['admin_username' => 'Username sudah dipakai akun lain']);
        $kirim(['admin_username' => 'pakai spasi'])->assertSessionHasErrors('admin_username');
        $kirim(['admin_password_confirmation' => 'beda12345'])->assertSessionHasErrors(['admin_password' => 'Konfirmasi password admin tidak sama']);
        $kirim(['admin_password' => 'pendek', 'admin_password_confirmation' => 'pendek'])->assertSessionHasErrors('admin_password');
        $kirim(['admin_name' => ''])->assertSessionHasErrors('admin_name');
        $kirim(['pin_kurir' => '12345'])->assertSessionHasErrors(['pin_kurir' => 'PIN kurir harus 6 angka']);
        $kirim(['pin_kurir' => '246810'])->assertSessionHasErrors('pin_kurir');
        $kirim(['pin_kurir' => '111111'])->assertSessionHasErrors(['pin_kurir' => 'PIN kurir ini sudah dipakai proyek lain. Pakai PIN lain.']);

        $this->assertSame($jumlahProyek, Proyek::query()->count());
        $this->assertFalse(User::withoutGlobalScopes()->where('username', 'admin_cakra')->exists());
    }

    public function test_ubah_proyek_mengganti_mempertahankan_atau_menghapus_pin(): void
    {
        $data = fn (array $ubah = []) => array_merge(['kode' => 'proyek_b', 'nama_aplikasi' => 'SILACAK B', 'nama_perusahaan' => 'CV. B',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01'], $ubah);

        $this->actingAs($this->super)->put(route('proyek.update', $this->proyekB), $data(['pin_kurir' => '135790']))->assertSessionHasNoErrors();
        $this->assertSame('135790', $this->proyekB->fresh()->pin_kurir);

        // Kosong = tetap; mengubah proyek tidak meminta akun admin lagi.
        $this->actingAs($this->super)->put(route('proyek.update', $this->proyekB), $data())->assertSessionHasNoErrors();
        $this->assertSame('135790', $this->proyekB->fresh()->pin_kurir);
        $this->actingAs($this->super)->get(route('proyek.edit', $this->proyekB))->assertOk()->assertSee('135790')->assertDontSee('Akun Admin Proyek');

        $this->actingAs($this->super)->put(route('proyek.update', $this->proyekB), $data(['hapus_pin_kurir' => '1']))->assertSessionHasNoErrors();
        $this->assertFalse($this->proyekB->fresh()->punyaPinKurir());
    }

    // ------------------------------------------------------------------ role per proyek

    public function test_role_buatan_admin_hanya_milik_proyeknya_dan_nama_boleh_sama_di_proyek_lain(): void
    {
        $adminA = $this->admin('admin_a', $this->proyekA);
        $adminB = $this->admin('admin_b', $this->proyekB);

        $this->actingAs($adminA)->post(route('roles.store'), ['name' => 'Gudang', 'permissions' => ['view.barangs']])
            ->assertRedirect(route('roles.index'))->assertSessionHas('success');
        $this->actingAs($adminB)->post(route('roles.store'), ['name' => 'Gudang', 'permissions' => ['view.barangs']])
            ->assertRedirect(route('roles.index'))->assertSessionHas('success');

        $gudangA = Role::query()->where('name', 'Gudang')->where('proyek_id', $this->proyekA->id)->sole();
        $gudangB = Role::query()->where('name', 'Gudang')->where('proyek_id', $this->proyekB->id)->sole();
        $this->assertNotSame($gudangA->id, $gudangB->id);

        // Daftar role A: bawaan + Gudang A, tanpa Gudang B.
        $daftar = $this->actingAs($adminA)->get(route('roles.index'))->assertOk()->viewData('roles')->pluck('id')->all();
        $this->assertContains($gudangA->id, $daftar);
        $this->assertContains($this->roleAdmin->id, $daftar);
        $this->assertNotContains($gudangB->id, $daftar);

        // Role proyek B tidak bisa dibuka, diubah, atau dihapus admin A.
        $this->actingAs($adminA)->get(route('roles.show', $gudangB->id))->assertRedirect(route('roles.index'));
        $this->actingAs($adminA)->get(route('roles.edit', $gudangB->id))->assertRedirect(route('roles.index'));
        $this->actingAs($adminA)->put(route('roles.update', $gudangB->id), ['name' => 'Diubah A', 'permissions' => []])->assertNotFound();
        $this->actingAs($adminA)->deleteJson(route('roles.destroy', $gudangB->id))->assertJson(['success' => false]);
        $this->assertSame('Gudang', $gudangB->fresh()->name);
        $this->assertSame(['view.barangs'], $gudangB->fresh()->permissions->pluck('name')->all());

        // Dalam satu proyek nama tetap unik (tanpa membedakan huruf besar).
        $this->actingAs($adminA)->post(route('roles.store'), ['name' => 'gudang'])->assertSessionHasErrors(['name' => 'Nama role sudah digunakan']);
    }

    public function test_admin_proyek_tidak_bisa_mengubah_atau_menghapus_role_bawaan(): void
    {
        $adminA = $this->admin('admin_a', $this->proyekA);
        $superadmin = Role::findByName('superadmin', 'web');
        $sekolah = Role::findByName('sekolah', 'web');

        $this->actingAs($adminA)->get(route('roles.edit', $this->roleAdmin->id))->assertRedirect(route('roles.index'))->assertSessionHas('error', RoleProyek::PESAN_BAWAAN);
        $this->actingAs($adminA)->put(route('roles.update', $this->roleAdmin->id), ['name' => 'admin', 'permissions' => ['view.roles']])
            ->assertSessionHas('error', RoleProyek::PESAN_BAWAAN);
        $this->actingAs($adminA)->put(route('roles.update', $superadmin->id), ['name' => 'bukan_superadmin', 'permissions' => []])
            ->assertSessionHas('error');
        $this->actingAs($adminA)->deleteJson(route('roles.destroy', $sekolah->id))->assertStatus(422);

        $this->assertEqualsCanonicalizing(self::IZIN, $this->roleAdmin->fresh()->permissions->pluck('name')->all(), 'Izin admin semua proyek tidak berubah.');
        $this->assertSame('superadmin', $superadmin->fresh()->name);
        $this->assertNotNull($sekolah->fresh());

        // Di daftar, role bawaan ditandai dan tanpa tombol Edit/Hapus.
        $this->actingAs($adminA)->get(route('roles.index'))->assertSee('Bawaan semua proyek')
            ->assertDontSee(route('roles.edit', $this->roleAdmin->id));
    }

    public function test_superadmin_semua_proyek_boleh_mengubah_izin_role_bawaan_tetapi_tidak_namanya(): void
    {
        $sebagaiSuper = $this->actingAs($this->super)->withSession([ProyekAktif::SESSION_KEY => $this->proyekA->id]);

        $sebagaiSuper->put(route('roles.update', $this->roleAdmin->id), ['name' => 'admin', 'permissions' => ['view.roles', 'view.users']])
            ->assertRedirect(route('roles.index'))->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(['view.roles', 'view.users'], $this->roleAdmin->fresh()->permissions->pluck('name')->all());

        $sebagaiSuper->put(route('roles.update', $this->roleAdmin->id), ['name' => 'administrator', 'permissions' => []])
            ->assertSessionHas('error', 'Nama role bawaan "admin" tidak bisa diubah.');
        $this->assertSame('admin', $this->roleAdmin->fresh()->name);
    }

    public function test_nama_role_bawaan_tidak_boleh_dipakai_role_proyek(): void
    {
        $adminA = $this->admin('admin_a', $this->proyekA);

        foreach (['Admin', 'kurir', 'SUPERADMIN', 'owner_penyedia_7'] as $nama) {
            $this->actingAs($adminA)->post(route('roles.store'), ['name' => $nama])->assertSessionHasErrors('name');
        }
        $this->assertSame(0, Role::query()->whereNotNull('proyek_id')->count());
    }

    public function test_tidak_bisa_memberi_izin_yang_tidak_dimiliki_sendiri(): void
    {
        $supervisor = Role::query()->create(['name' => 'Supervisor', 'guard_name' => 'web', 'proyek_id' => $this->proyekA->id]);
        $supervisor->syncPermissions(['view.roles', 'create.roles', 'edit.roles', 'view.barangs']);
        $spv = $this->user('spv_a', $this->proyekA->id);
        $spv->assignRole($supervisor);

        $this->actingAs($spv)->post(route('roles.store'), ['name' => 'Staf', 'permissions' => ['view.barangs', 'delete.barangs']])
            ->assertSessionHas('error');
        $this->assertFalse(Role::query()->where('name', 'Staf')->exists());

        $this->actingAs($spv)->post(route('roles.store'), ['name' => 'Staf', 'permissions' => ['view.barangs']])->assertSessionHas('success');
        $staf = Role::query()->where('name', 'Staf')->sole();

        $this->actingAs($spv)->put(route('roles.update', $staf->id), ['name' => 'Staf', 'permissions' => ['view.barangs', 'delete.barangs']])
            ->assertSessionHas('error', 'Anda tidak berwenang memilih permission: delete.barangs');
        $this->assertSame(['view.barangs'], $staf->fresh()->permissions->pluck('name')->all());

        // Form edit hanya menampilkan izin yang boleh diberikan.
        $izinDiForm = $this->actingAs($spv)->get(route('roles.edit', $staf->id))->assertOk()->viewData('tasks')
            ->flatMap(fn ($t) => $t->permissions->pluck('name'))->all();
        $this->assertNotContains('delete.barangs', $izinDiForm);
    }

    public function test_akun_hanya_bisa_diberi_role_bawaan_atau_role_proyeknya(): void
    {
        $adminA = $this->admin('admin_a', $this->proyekA);
        $gudangA = Role::query()->create(['name' => 'Gudang', 'guard_name' => 'web', 'proyek_id' => $this->proyekA->id]);
        $gudangB = Role::query()->create(['name' => 'Gudang', 'guard_name' => 'web', 'proyek_id' => $this->proyekB->id]);

        $pilihan = $this->actingAs($adminA)->get(route('users.create'))->assertOk()->viewData('roles')->pluck('id')->all();
        $this->assertContains($gudangA->id, $pilihan);
        $this->assertContains($this->roleAdmin->id, $pilihan);
        $this->assertNotContains($gudangB->id, $pilihan);
        $this->assertNotContains(Role::findByName('superadmin', 'web')->id, $pilihan);

        $akun = fn (string $username, int $roleId) => ['name' => 'Staf', 'username' => $username, 'email' => $username . '@uji.test',
            'password' => 'rahasia123', 'role_id' => $roleId];

        $this->actingAs($adminA)->post(route('users.store'), $akun('staf_salah', $gudangB->id))
            ->assertSessionHas('error', UserController::PESAN_ROLE_PROYEK_LAIN);
        $this->assertFalse(User::withoutGlobalScopes()->where('username', 'staf_salah')->exists());

        // Nama sama di dua proyek: yang dipasang tepat role milik proyek A.
        $this->actingAs($adminA)->post(route('users.store'), $akun('staf_a', $gudangA->id))->assertSessionHas('success');
        $staf = User::withoutGlobalScopes()->where('username', 'staf_a')->sole();
        $this->assertSame($this->proyekA->id, (int) $staf->proyek_id);
        $this->assertSame([$gudangA->id], $staf->roles()->pluck('roles.id')->all());

        $this->actingAs($adminA)->put(route('users.update', $staf->id), ['name' => 'Staf', 'username' => 'staf_a', 'email' => 'staf_a@uji.test',
            'role_id' => $gudangB->id])->assertSessionHas('error', UserController::PESAN_ROLE_PROYEK_LAIN);
        $this->assertSame([$gudangA->id], $staf->roles()->pluck('roles.id')->all());
    }

    public function test_migrasi_menautkan_role_lama_ke_proyek_pemakainya(): void
    {
        DB::table('penyedias')->insert(['id' => 77, 'nama_penyedia' => 'CV. Penyedia B', 'proyek_id' => $this->proyekB->id,
            'created_at' => now(), 'updated_at' => now()]);
        $owner = Role::query()->create(['name' => 'owner_penyedia_77', 'guard_name' => 'web', 'proyek_id' => null]);
        $gudangLama = Role::query()->create(['name' => 'gudang_lama', 'guard_name' => 'web', 'proyek_id' => null]);
        $this->user('staf_lama', $this->proyekA->id)->assignRole($gudangLama);
        $dipakaiDua = Role::query()->create(['name' => 'dipakai_dua', 'guard_name' => 'web', 'proyek_id' => null]);
        $this->user('x_a', $this->proyekA->id)->assignRole($dipakaiDua);
        $this->user('x_b', $this->proyekB->id)->assignRole($dipakaiDua);

        (require database_path('migrations/2026_12_07_000002_role_dan_pin_kurir_per_proyek.php'))->up();

        $this->assertSame($this->proyekB->id, (int) $owner->fresh()->proyek_id);
        $this->assertSame($this->proyekA->id, (int) $gudangLama->fresh()->proyek_id);
        $this->assertNull($dipakaiDua->fresh()->proyek_id, 'Dipakai dua proyek: tetap bersama.');
        $this->assertNull($this->roleAdmin->fresh()->proyek_id);
    }

    // ------------------------------------------------------------------ PIN kurir per proyek

    public function test_pin_proyek_hanya_membuka_surat_jalan_proyeknya(): void
    {
        $this->proyekA->aturPinKurir('111111');
        $this->proyekA->save();
        $sjA = $this->suratJalan($this->proyekA->id, 'SD ALFA');
        $sjB = $this->suratJalan($this->proyekB->id, 'SD BETA'); // proyek B tanpa PIN sendiri: PIN umum
        $urlA = route('pengiriman.edit', $sjA);
        $urlB = route('pengiriman.edit', $sjB);

        $this->get($urlA)->assertRedirect();

        $this->post(route('pengiriman.pin.verify'), ['pin' => '246810', 'next' => $urlA])
            ->assertSessionHasErrors(['pin' => 'PIN ini untuk proyek lain. Masukkan PIN kurir proyek surat jalan ini.']);
        $this->post(route('pengiriman.pin.verify'), ['pin' => '111111', 'next' => $urlA])->assertRedirect($urlA);
        $this->get($urlA)->assertOk()->assertSee('SD ALFA');

        // PIN proyek A tidak membuka surat jalan proyek B.
        $this->get($urlB)->assertRedirect();
        $this->post(route('pengiriman.pin.verify'), ['pin' => '111111', 'next' => $urlB])->assertSessionHasErrors('pin');
        $this->post(route('pengiriman.pin.verify'), ['pin' => '246810', 'next' => $urlB])->assertRedirect($urlB);
        $this->get($urlB)->assertOk()->assertSee('SD BETA');
        $this->get($urlA)->assertOk();
    }

    public function test_pin_tanpa_tujuan_menentukan_proyek_daftar_surat_jalan(): void
    {
        $this->proyekA->aturPinKurir('111111');
        $this->proyekA->save();
        $this->suratJalan($this->proyekA->id, 'SD ALFA');
        $this->suratJalan($this->proyekB->id, 'SD BETA');

        $this->post(route('pengiriman.pin.verify'), ['pin' => '111111'])->assertRedirect(route('pengiriman.lanjut'));
        $this->get(route('pengiriman.lanjut'))->assertOk()->assertSee('SD ALFA')->assertDontSee('SD BETA');

        $this->post(route('pengiriman.pin.verify'), ['pin' => '999999'])->assertSessionHasErrors(['pin' => 'PIN salah. Silakan coba lagi.']);
    }

    public function test_sesi_lama_tetap_berlaku_untuk_proyek_tanpa_pin_sendiri(): void
    {
        $this->proyekA->aturPinKurir('111111');
        $this->proyekA->save();
        $sjA = $this->suratJalan($this->proyekA->id, 'SD ALFA');
        $sjB = $this->suratJalan($this->proyekB->id, 'SD BETA');

        $sesiLama = $this->withSession([KurirPinGate::SESSION_KEY => time()]);
        $sesiLama->get(route('pengiriman.edit', $sjB))->assertOk();
        $sesiLama->get(route('pengiriman.edit', $sjA))->assertRedirect();
    }

    // ------------------------------------------------------------------ bantuan

    private function dataProyek(): array
    {
        return [
            'kode' => 'cakra',
            'nama_aplikasi' => 'SILACAK Cakra',
            'nama_perusahaan' => 'PT. CAKRA',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'admin_name' => 'Admin Cakra',
            'admin_username' => 'admin_cakra',
            'admin_email' => '',
            'admin_password' => 'rahasia123',
            'admin_password_confirmation' => 'rahasia123',
        ];
    }

    private function admin(string $nama, Proyek $proyek): User
    {
        $user = $this->user($nama, $proyek->id);
        $user->assignRole($this->roleAdmin);

        return $user;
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

    private function suratJalan(int $proyekId, string $sekolah): int
    {
        return DB::table('surat_jalan_customers')->insertGetId([
            'proyek_id' => $proyekId,
            'nomor_surat_jalan' => 'SJC-' . $sekolah,
            'tanggal' => '2026-12-07',
            'nama_customer' => $sekolah,
            'is_terima' => 0,
            'is_verifikasi' => 1,
            'status_pengiriman' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
