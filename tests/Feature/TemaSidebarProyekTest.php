<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Tema sidebar dipilih superadmin per proyek; proyek yang belum dipilihkan tetap tampilan bawaan. */
class TemaSidebarProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $srg;

    private Proyek $kubar;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->srg = Proyek::query()->orderBy('id')->firstOrFail();
        $this->srg->update(['kode' => 'srg']);
        $this->kubar = Proyek::query()->create(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar', 'status' => 'aktif', 'tanggal_mulai' => '2026-12-07']);
        ProyekAktif::lupakanCache();

        Role::findOrCreate('superadmin', 'web');
        $this->super = $this->user('super', null);
        $this->super->assignRole('superadmin');
    }

    public function test_superadmin_memilih_tema_dan_sidebar_proyek_mengikutinya(): void
    {
        $this->assertNull($this->kubar->tema_sidebar, 'Proyek yang ada tetap tanpa tema sampai dipilihkan.');

        $this->actingAs($this->super)->get(route('proyek.edit', $this->kubar))->assertOk()
            ->assertSee('Tema Sidebar')->assertSee('Hijau Hutan')->assertSee('name="tema_sidebar"', false)
            // Panel pratinjau dan data tema untuk pratinjau langsung.
            ->assertSee('id="pratinjauSidebar"', false)->assertSee('id="dataTemaSidebar"', false)
            ->assertSee('Coba juga di menu samping halaman ini')->assertSee('"hijau_hutan":{"nama":"Hijau Hutan"', false);

        $this->actingAs($this->super)->put(route('proyek.update', $this->kubar), $this->data(['tema_sidebar' => 'hijau_hutan']))
            ->assertSessionHasNoErrors();
        $this->assertSame('hijau_hutan', $this->kubar->fresh()->tema_sidebar);

        // Akun kubar: sidebar bertema; akun srg: tetap bawaan.
        $this->actingAs($this->user('admin_kubar', $this->kubar->id))->get(route('dashboard'))
            ->assertSee('tema-sidebar-hijau_hutan')->assertSee('#1b4332');
        $this->actingAs($this->user('admin_srg', $this->srg->id))->get(route('dashboard'))
            ->assertSee('main-sidebar sidebar-light-olive', false)->assertDontSee('tema-sidebar-');

        // Daftar proyek menunjukkan tema masing-masing.
        $this->actingAs($this->super)->get(route('proyek.index'))->assertSee('Hijau Hutan')->assertSee('Tema bawaan');
    }

    public function test_tema_tidak_dikenal_ditolak_dan_bisa_kembali_ke_bawaan(): void
    {
        $this->actingAs($this->super)->put(route('proyek.update', $this->kubar), $this->data(['tema_sidebar' => 'neon_menyala']))
            ->assertSessionHasErrors(['tema_sidebar' => 'Tema sidebar tidak dikenal']);

        $this->kubar->update(['tema_sidebar' => 'krem']);
        $this->actingAs($this->super)->put(route('proyek.update', $this->kubar), $this->data(['tema_sidebar' => '']))->assertSessionHasNoErrors();
        $this->assertNull($this->kubar->fresh()->tema_sidebar);

        // Form yang tidak mengirim tema (misalnya versi lama) tidak mengubah tema yang tersimpan.
        $this->kubar->refresh()->update(['tema_sidebar' => 'krem']);
        $this->actingAs($this->super)->put(route('proyek.update', $this->kubar), $this->data())->assertSessionHasNoErrors();
        $this->assertSame('krem', $this->kubar->fresh()->tema_sidebar);
    }

    private function data(array $ubah = []): array
    {
        return array_merge(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar', 'status' => 'aktif', 'tanggal_mulai' => '2026-12-07'], $ubah);
    }

    private function user(string $nama, ?int $proyekId): User
    {
        return User::forceCreate(['name' => $nama, 'username' => $nama, 'email' => $nama . '@uji.test', 'password' => bcrypt('x'),
            'email_verified_at' => now(), 'proyek_id' => $proyekId]);
    }
}
