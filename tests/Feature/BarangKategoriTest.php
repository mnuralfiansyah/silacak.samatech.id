<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kategori dan gender barang bisa diisi di form Tambah/Edit barang, hanya dengan kategori proyek sendiri. */
class BarangKategoriTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $kubar;

    private User $admin;

    private KategoriBarang $mebel;

    private KategoriBarang $kategoriSrg;

    protected function setUp(): void
    {
        parent::setUp();

        $srg = Proyek::query()->orderBy('id')->firstOrFail();
        $srg->update(['kode' => 'srg']);
        $this->kubar = Proyek::query()->create(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar', 'status' => 'aktif', 'tanggal_mulai' => '2026-12-07']);
        ProyekAktif::lupakanCache();

        $this->kategoriSrg = ProyekAktif::pakai($srg->id, fn () => KategoriBarang::create(['nama_kategori_barang' => 'Seragam SRG']));
        $this->mebel = ProyekAktif::pakai($this->kubar->id, fn () => KategoriBarang::create(['nama_kategori_barang' => 'Meja Kursi']));

        $this->admin = User::forceCreate(['name' => 'admin_kubar', 'username' => 'admin_kubar', 'email' => 'k@uji.test', 'password' => bcrypt('x'),
            'email_verified_at' => now(), 'proyek_id' => $this->kubar->id]);
        foreach (['view', 'create', 'edit'] as $aksi) {
            $this->admin->givePermissionTo(Permission::findOrCreate($aksi . '.barangs', 'web'));
        }
    }

    public function test_edit_barang_mengisi_kategori_dan_gender_dari_proyeknya_sendiri(): void
    {
        $meja = ProyekAktif::pakai($this->kubar->id, fn () => Barang::create(['kode_barang' => 'MEJA-SISWA', 'nama_barang' => 'MEJA SISWA', 'satuan' => 'unit']));

        $this->actingAs($this->admin)->get(route('barangs.index'))->assertOk()->assertSee('Tanpa kategori');
        $this->actingAs($this->admin)->get(route('barangs.edit', $meja))->assertOk()
            ->assertSee('name="kategori_barang_id"', false)
            ->assertSee('Meja Kursi')
            ->assertDontSee('Seragam SRG');

        $data = ['kode_barang' => 'MEJA-SISWA', 'nama_barang' => 'MEJA SISWA', 'satuan' => 'unit'];

        // Kategori proyek lain ditolak.
        $this->actingAs($this->admin)->put(route('barangs.update', $meja), $data + ['kategori_barang_id' => $this->kategoriSrg->id])
            ->assertSessionHasErrors(['kategori_barang_id' => 'Kategori barang tidak ditemukan di proyek ini.']);
        $this->assertNull($meja->fresh()->kategori_barang_id);

        $this->actingAs($this->admin)->put(route('barangs.update', $meja), $data + ['kategori_barang_id' => $this->mebel->id, 'gender' => ''])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame([$this->mebel->id, null], [(int) $meja->fresh()->kategori_barang_id, $meja->fresh()->gender]);
        $this->actingAs($this->admin)->get(route('barangs.index'))->assertSee('Meja Kursi');

        // Dikosongkan lagi: kategori dilepas.
        $this->actingAs($this->admin)->put(route('barangs.update', $meja), $data + ['kategori_barang_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($meja->fresh()->kategori_barang_id);
    }

    public function test_tambah_barang_dengan_kategori_dan_gender(): void
    {
        $this->actingAs($this->admin)->get(route('barangs.create'))->assertOk()->assertSee('Meja Kursi')->assertDontSee('Seragam SRG');

        $this->actingAs($this->admin)->post(route('barangs.store'), [
            'kode_barang' => 'ROK-SMP', 'nama_barang' => 'ROK SMP', 'satuan' => 'pcs', 'kategori_barang_id' => $this->mebel->id, 'gender' => 'wanita',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $rok = Barang::withoutGlobalScopes()->where('kode_barang', 'ROK-SMP')->sole();
        $this->assertSame([$this->kubar->id, $this->mebel->id, 'wanita'], [(int) $rok->proyek_id, (int) $rok->kategori_barang_id, $rok->gender]);
    }

    public function test_proyek_tanpa_kategori_diberi_petunjuk(): void
    {
        $this->mebel->delete();

        $this->actingAs($this->admin)->get(route('barangs.create'))->assertOk()->assertSee('Belum ada kategori di proyek ini.');
    }
}
