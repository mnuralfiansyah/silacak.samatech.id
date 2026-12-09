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
            // Ringkasan di kartu Aplikasi; 111 pilihan ada di panel yang dibuka tombol Ganti tema.
            ->assertSeeInOrder(['Nama aplikasi', 'Tema menu samping', 'id="ringkasNama">Bawaan', 'Ganti tema', 'Perusahaan (kop dokumen cetak)'], false)
            ->assertSee('id="panelTema"', false)->assertSee('Pilih tema menu samping')->assertSee('menu samping di kiri langsung berubah')
            ->assertSee('Hijau Hutan')->assertSee('name="tema_sidebar"', false)
            ->assertSee('id="dataTemaSidebar"', false)->assertSee('"hijau_hutan":{"nama":"Hijau Hutan","keluarga":"hijau"', false);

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

    public function test_tema_gradasi_bisa_dipilih_dan_tampil_di_menu_samping(): void
    {
        $this->actingAs($this->super)->get(route('proyek.edit', $this->kubar))->assertOk()
            // Saring per keluarga warna dan gaya; tema kuning cerah ada di keluarga Kuning bergaya Cerah.
            ->assertSee('data-keluarga="kuning" style="--titik:#ffc107"', false)->assertSee('data-gaya="cerah"', false)
            ->assertSee('data-tema="kuning_cerah" data-keluarga="kuning" data-gaya="cerah"', false)
            ->assertSee('Kuning Cerah')->assertSee('Kuning · Cerah (gradasi, teks gelap)')
            ->assertSee('--latar:linear-gradient(160deg, #ffd54f 0%, #f5a000 100%);--teks:#3d2c00;--aksen:#3d2c00', false);

        $this->actingAs($this->super)->put(route('proyek.update', $this->kubar), $this->data(['tema_sidebar' => 'kuning_cerah']))
            ->assertSessionHasNoErrors();
        $this->assertSame('kuning_cerah', $this->kubar->fresh()->tema_sidebar);

        // Ringkasan menunjukkan tema tersimpan, tanpa peringatan belum disimpan.
        $this->actingAs($this->super)->get(route('proyek.edit', $this->kubar))
            ->assertSee('id="ringkasNama">Kuning Cerah', false)->assertSee('id="ringkasBelumSimpan" hidden', false)
            ->assertSee('data-tersimpan="kuning_cerah"', false);

        $this->actingAs($this->user('admin_kubar', $this->kubar->id))->get(route('dashboard'))
            ->assertSee('main-sidebar sidebar-light-primary tema-sidebar tema-sidebar-kuning_cerah', false)
            ->assertSee('background: linear-gradient(160deg, #ffd54f 0%, #f5a000 100%) !important;', false);
    }

    public function test_tema_yang_dipakai_proyek_lain_ditandai(): void
    {
        $this->srg->update(['tema_sidebar' => 'biru_cerah']);
        $this->kubar->update(['tema_sidebar' => 'kuning_cerah']);

        // Saat mengedit kubar: biru cerah ditandai dipakai srg; tema kubar sendiri tidak ditandai.
        $this->actingAs($this->super)->get(route('proyek.edit', $this->kubar))->assertOk()
            ->assertSee('Biru Cerah · Biru · Cerah (gradasi, teks putih) · sudah dipakai proyek srg')
            ->assertSee('<span class="tema-dipakai" aria-hidden="true">srg</span>', false)
            ->assertDontSee('sudah dipakai proyek kubar')
            ->assertSee('<script type="application/json" id="dataTemaDipakai">{"biru_cerah":["srg"]}</script>', false);

        // Proyek baru: semua tema yang sudah dipakai ditandai.
        $this->actingAs($this->super)->get(route('proyek.create'))->assertOk()
            ->assertSee('id="dataTemaDipakai">{"biru_cerah":["srg"],"kuning_cerah":["kubar"]}', false)
            ->assertSee('id="ringkasNama">Bawaan', false);
    }

    public function test_pilihan_yang_gagal_disimpan_tetap_terpilih_dan_ditandai_belum_disimpan(): void
    {
        $this->actingAs($this->super)->from(route('proyek.edit', $this->kubar))
            ->put(route('proyek.update', $this->kubar), $this->data(['tema_sidebar' => 'senja', 'nama_aplikasi' => '']))
            ->assertSessionHasErrors('nama_aplikasi');

        $this->actingAs($this->super)->get(route('proyek.edit', $this->kubar))
            ->assertSee('id="ringkasNama">Senja', false)
            ->assertDontSee('id="ringkasBelumSimpan" hidden', false)
            ->assertSee('name="tema_sidebar" value="senja" checked', false);
        $this->assertNull($this->kubar->fresh()->tema_sidebar);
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
