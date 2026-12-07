<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** proyek:cek-update melaporkan risiko update server tanpa mengubah data apa pun. */
class CekSebelumUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_melaporkan_risiko_tanpa_mengubah_data(): void
    {
        $a = Proyek::query()->orderBy('id')->firstOrFail();
        $a->update(['kode' => 'srg']);
        $b = Proyek::query()->create(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar', 'status' => 'aktif', 'tanggal_mulai' => '2026-12-07']);
        ProyekAktif::lupakanCache();

        Role::findOrCreate('superadmin', 'web');
        $super = User::forceCreate(['name' => 'Super', 'username' => 'super', 'email' => 's@uji.test', 'password' => bcrypt('x'), 'proyek_id' => null]);
        $super->assignRole('superadmin');
        User::forceCreate(['name' => 'Staf Nyasar', 'username' => 'staf_nyasar', 'email' => 'n@uji.test', 'password' => bcrypt('x'), 'proyek_id' => null]);
        DB::table('barangs')->insert(['kode_barang' => 'X-1', 'nama_barang' => 'BARANG LEPAS', 'satuan' => 'pcs', 'proyek_id' => null, 'created_at' => now(), 'updated_at' => now()]);
        $gudang = Role::query()->create(['name' => 'gudang_lama', 'guard_name' => 'web', 'proyek_id' => null]);
        User::forceCreate(['name' => 'Staf B', 'username' => 'staf_b', 'email' => 'b@uji.test', 'password' => bcrypt('x'), 'proyek_id' => $b->id])->assignRole($gudang);

        $sebelum = [DB::table('users')->whereNull('proyek_id')->count(), DB::table('barangs')->whereNull('proyek_id')->count(), DB::table('roles')->whereNull('proyek_id')->count()];

        $this->artisan('proyek:cek-update')
            ->expectsOutputToContain('hanya membaca')
            ->expectsOutputToContain('[!] PERLU PERHATIAN: 1 akun')
            ->expectsOutputToContain('memindahkan barang, gudang, vendor, ekspedisi, dan kurir tanpa proyek ke srg')
            ->expectsOutputToContain('jadi milik proyek #' . $b->id)
            ->assertSuccessful();

        $this->assertSame($sebelum, [DB::table('users')->whereNull('proyek_id')->count(), DB::table('barangs')->whereNull('proyek_id')->count(), DB::table('roles')->whereNull('proyek_id')->count()]);
        $this->assertNull($gudang->fresh()->proyek_id);
    }
}
