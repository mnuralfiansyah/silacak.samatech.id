<?php

namespace Tests\Feature;

use App\Http\Controllers\Master\BarangController;
use App\Imports\BarangsImport;
use App\Models\Barang;
use App\Models\Permission;
use App\Models\SatuanBarang;
use App\Models\User;
use App\Support\BarangColumns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SatuanBarangTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['view.satuan_barangs', 'create.satuan_barangs', 'edit.satuan_barangs', 'delete.satuan_barangs']);

        return $user;
    }

    public function test_master_bisa_dikelola_dan_muncul_di_form_barang(): void
    {
        $user = $this->admin();
        $this->actingAs($user)->get(route('satuan_barangs.index'))->assertOk()->assertSee('pcs');
        $this->get(route('satuan_barangs.create'))->assertOk();
        $this->post(route('satuan_barangs.store'), ['nama_satuan' => 'rim', 'deskripsi' => 'Kertas'])
            ->assertRedirect(route('satuan_barangs.index'))->assertSessionHasNoErrors();
        $satuan = SatuanBarang::where('nama_satuan', 'rim')->firstOrFail();
        $this->get(route('satuan_barangs.edit', $satuan))->assertOk()->assertSee('rim');
        $this->put(route('satuan_barangs.update', $satuan), ['nama_satuan' => 'lembar'])
            ->assertSessionHasNoErrors();
        $this->assertContains('lembar', SatuanBarang::pilihan());
        $controller = new BarangController;
        $this->assertContains('lembar', $controller->create()->getData()['satuan']);
        $this->delete(route('satuan_barangs.destroy', $satuan))->assertSessionHas('success');
        $this->assertNotContains('lembar', SatuanBarang::pilihan());
    }

    public function test_duplikat_ditolak_dan_satuan_terpakai_dilindungi(): void
    {
        $this->actingAs($this->admin());
        $satuan = SatuanBarang::where('nama_satuan', 'pcs')->firstOrFail();
        DB::table('barangs')->insert(['kode_barang' => 'SAT-01', 'nama_barang' => 'Contoh', 'satuan' => 'pcs', 'deleted_at' => now()]);
        $this->post(route('satuan_barangs.store'), ['nama_satuan' => 'pcs'])->assertSessionHasErrors('nama_satuan');
        $this->put(route('satuan_barangs.update', $satuan), ['nama_satuan' => 'buah'])->assertSessionHasErrors('nama_satuan');
        $this->delete(route('satuan_barangs.destroy', $satuan))->assertSessionHas('error');
        $this->assertDatabaseHas('satuan_barangs', ['id' => $satuan->id, 'nama_satuan' => 'pcs', 'deleted_at' => null]);
        $this->put(route('satuan_barangs.update', $satuan), ['nama_satuan' => 'pcs', 'deskripsi' => 'Per barang'])
            ->assertRedirect(route('satuan_barangs.index'));
        $this->assertSame('Per barang', $satuan->fresh()->deskripsi);
    }

    public function test_hak_akses_master_diperiksa(): void
    {
        $this->actingAs(User::factory()->create())->get(route('satuan_barangs.index'))->assertForbidden();
        $this->post(route('satuan_barangs.store'), ['nama_satuan' => 'rim'])->assertForbidden();
    }

    public function test_migration_mempertahankan_satuan_lama_dan_bisa_rollback(): void
    {
        $migration = require database_path('migrations/2026_12_05_000001_create_satuan_barangs_table.php');
        $migration->down();
        DB::table('barangs')->insert(['kode_barang' => 'SAT-02', 'nama_barang' => 'Contoh', 'satuan' => 'pasang']);
        $migration->up();
        $this->assertContains('pasang', SatuanBarang::pilihan());
        $this->assertContains('pcs', SatuanBarang::pilihan());
        $this->assertDatabaseHas('barangs', ['kode_barang' => 'SAT-02', 'satuan' => 'pasang']);
    }

    public function test_import_menolak_satuan_di_luar_master(): void
    {
        $row = array_fill_keys(BarangColumns::importKeys(), null);
        $row['barcode'] = 'SAT-IMPORT';
        $row['nama_barang'] = 'Barang impor';
        $row['satuan'] = 'tidak-terdaftar';
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Satuan belum terdaftar');
        (new BarangsImport)->collection(collect([collect($row)]));
    }

    public function test_barang_dan_import_menerima_satuan_baru_dan_menolak_yang_tidak_terdaftar(): void
    {
        $user = $this->admin();
        foreach (['view', 'create', 'edit'] as $action) {
            $permission = Permission::firstOrCreate(['name' => "$action.barangs", 'guard_name' => 'web']);
            $user->givePermissionTo($permission);
        }
        SatuanBarang::create(['nama_satuan' => 'rim']);
        $this->actingAs($user);
        $payload = ['kode_barang' => 'SAT-03', 'nama_barang' => 'Kertas', 'satuan' => 'rim'];
        $this->post(route('barangs.store'), $payload)->assertSessionHasNoErrors()->assertSessionHas('success');
        $barang = Barang::where('kode_barang', 'SAT-03')->firstOrFail();
        $this->get(route('barangs.edit', $barang))->assertOk()->assertSee('rim');
        $this->get(route('barangs.index', ['satuan' => 'rim']))->assertOk()->assertSee('Kertas');
        $payload['satuan'] = 'tidak-terdaftar';
        $this->put(route('barangs.update', $barang), $payload)->assertSessionHasErrors('satuan');
        $this->post(route('barangs.store'), $payload)->assertSessionHasErrors('satuan');

        $row = array_combine(BarangColumns::importKeys(), ['SAT-IMPORT-VALID', 'Kertas impor', 'rim', null]);
        (new BarangsImport($user))->collection(collect([collect($row)]));
        $this->assertDatabaseHas('barangs', ['barcode_barang' => 'SAT-IMPORT-VALID', 'satuan' => 'rim']);
    }
}
