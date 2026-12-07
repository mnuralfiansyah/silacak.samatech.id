<?php

namespace Tests\Feature;

use App\Http\Controllers\Master\UserController;
use App\Http\Middleware\TolakAkunTanpaProyek;
use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Akun non-superadmin tanpa proyek tidak boleh membuka aplikasi selama ada lebih dari satu
 * proyek: tanpa proyek ia melihat data semua proyek dan data barunya tersimpan tanpa proyek.
 */
class AkunTanpaProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyekA;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        $this->proyekA = Proyek::query()->orderBy('id')->firstOrFail();
    }

    public function test_akun_tanpa_proyek_dikeluarkan_dengan_pesan_jelas(): void
    {
        $this->proyekKedua();
        $user = $this->user('tanpa_proyek', null);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => TolakAkunTanpaProyek::PESAN]);
        $this->assertGuest();

        $this->get(route('login'))->assertOk()->assertSee('belum terhubung ke proyek');
    }

    public function test_permintaan_ajax_mendapat_403(): void
    {
        $this->proyekKedua();

        $this->actingAs($this->user('tanpa_proyek', null))
            ->getJson(route('dashboard'))
            ->assertForbidden()
            ->assertJson(['message' => TolakAkunTanpaProyek::PESAN]);
        $this->assertGuest();
    }

    public function test_akun_proyek_dan_superadmin_global_tetap_masuk(): void
    {
        $this->proyekKedua();

        $admin = $this->user('admin_a', $this->proyekA->id);
        $this->actingAs($admin)->get(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $super = $this->user('super', null);
        $super->assignRole('superadmin');
        $this->actingAs($super)->get(route('dashboard'));
        $this->assertAuthenticatedAs($super);
    }

    public function test_selama_baru_satu_proyek_akun_lama_tanpa_proyek_tetap_masuk(): void
    {
        $user = $this->user('lama', null);

        $this->actingAs($user)->get(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_form_login_menolak_akun_tanpa_proyek_sejak_awal(): void
    {
        $this->proyekKedua();
        $this->user('admin', null);

        $this->from(route('login'))->post('/login', ['email' => 'admin', 'password' => 'rahasia'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => TolakAkunTanpaProyek::PESAN]);
        $this->assertGuest();
    }

    public function test_form_login_menerima_akun_proyek_dan_superadmin(): void
    {
        $this->proyekKedua();
        $admin = $this->user('admin_a', $this->proyekA->id);
        $super = $this->user('super', null);
        $super->assignRole('superadmin');

        $this->post('/login', ['email' => 'admin_a', 'password' => 'rahasia'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));
        $this->post('/login', ['email' => 'super', 'password' => 'rahasia'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($super);
    }

    public function test_superadmin_mode_semua_proyek_tidak_bisa_membuat_akun_non_superadmin(): void
    {
        $this->proyekKedua();
        $roleAdmin = Role::findOrCreate('admin', 'web');
        $super = $this->user('super', null);
        $super->assignRole('superadmin');
        $data = fn (string $username) => ['name' => 'Admin Baru', 'username' => $username, 'email' => $username . '@uji.test',
            'password' => 'rahasia123', 'role_id' => $roleAdmin->id];

        $this->actingAs($super)->post(route('users.store'), $data('admin_baru'))
            ->assertSessionHas('error', UserController::PESAN_PILIH_PROYEK);
        $this->assertFalse(User::withoutGlobalScopes()->where('username', 'admin_baru')->exists());

        // Setelah memilih proyek, akunnya dibuat dan otomatis milik proyek itu.
        $this->actingAs($super)->post(route('proyek.pilih'), ['proyek_id' => $this->proyekA->id]);
        $this->actingAs($super)->post(route('users.store'), $data('admin_proyek_a'))->assertSessionHas('success');
        $this->assertSame($this->proyekA->id, (int) User::withoutGlobalScopes()->where('username', 'admin_proyek_a')->value('proyek_id'));
    }

    public function test_akun_tanpa_proyek_tidak_bisa_diubah_jadi_role_non_superadmin(): void
    {
        $this->proyekKedua();
        $roleAdmin = Role::findOrCreate('admin', 'web');
        $super = $this->user('super', null);
        $super->assignRole('superadmin');
        $lama = $this->user('admin', null);
        $lama->assignRole('admin');

        $this->actingAs($super)->put(route('users.update', $lama->id), ['name' => 'Admin', 'username' => 'admin',
            'email' => 'admin@uji.test', 'role_id' => $roleAdmin->id])
            ->assertSessionHas('error');
        $this->assertNull($lama->fresh()->proyek_id);
    }

    private function proyekKedua(): Proyek
    {
        $proyek = Proyek::query()->create([
            'kode' => 'proyek_b', 'nama_aplikasi' => 'SILACAK B', 'nama_perusahaan' => 'CV. PROYEK B',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01',
        ]);
        ProyekAktif::lupakanCache();

        return $proyek;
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
