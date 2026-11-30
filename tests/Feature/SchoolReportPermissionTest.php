<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolReportPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_izin_order_sekolah_hanya_membuka_laporan_order_dan_exportnya(): void
    {
        $user = $this->userWithPermission('view.laporan_order_sekolah');

        $this->actingAs($user)->get(route('reports.customer_order'))->assertOk();
        $this->get(route('reports.customer_order.export'))->assertOk();
        $this->get(route('laporan_progres.index'))->assertForbidden();
        $this->get(route('customer_orders.index'))->assertForbidden();

        $menu = view('layouts.menu')->render();
        $this->assertStringContainsString('Laporan Order Sekolah', $menu);
        $this->assertStringNotContainsString('Laporan Progres', $menu);
    }

    public function test_izin_progres_hanya_membuka_laporan_progres(): void
    {
        $user = $this->userWithPermission('view.laporan_progres');

        $this->actingAs($user)->get(route('laporan_progres.index'))->assertOk();
        $this->get(route('reports.customer_order'))->assertForbidden();
        $this->get(route('reports.customer_order.export'))->assertForbidden();
        $this->get(route('customer_orders.index'))->assertForbidden();

        $menu = view('layouts.menu')->render();
        $this->assertStringContainsString('Laporan Progres', $menu);
        $this->assertStringNotContainsString('Laporan Order Sekolah', $menu);
    }

    public function test_izin_order_lama_tidak_lagi_membuka_kedua_laporan(): void
    {
        $user = $this->userWithPermission('view.customer_orders');

        $this->actingAs($user)->get(route('reports.customer_order'))->assertForbidden();
        $this->get(route('reports.customer_order.export'))->assertForbidden();
        $this->get(route('laporan_progres.index'))->assertForbidden();
    }

    public function test_pembaca_laporan_bisa_membuka_detail_surat_jalan_tanpa_akses_daftar_atau_cetak(): void
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'Sekolah Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_orders')->insertGetId([
            'nomor' => 'CO-UJI',
            'tanggal' => '2026-10-09',
            'customer_id' => $customerId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $suratJalanId = DB::table('surat_jalan_customers')->insertGetId([
            'nomor_surat_jalan' => 'SJC-UJI',
            'tanggal' => '2026-10-09',
            'customer_id' => $customerId,
            'customer_order_id' => $orderId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tanpaOrderId = DB::table('surat_jalan_customers')->insertGetId([
            'nomor_surat_jalan' => 'SJC-TANPA-ORDER',
            'tanggal' => '2026-10-09',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pembacaLaporan = $this->userWithPermission('view.laporan_order_sekolah');
        $this->actingAs($pembacaLaporan)
            ->get(route('reports.customer_order'))
            ->assertOk()
            ->assertSee(route('surat_jalan_customers.show', $suratJalanId));

        $this->get(route('surat_jalan_customers.show', $suratJalanId))
            ->assertOk()
            ->assertSee('SJC-UJI')
            ->assertSee(route('reports.customer_order'))
            ->assertDontSee(route('surat_jalan_customers.index'))
            ->assertDontSee('Cetak Semua')
            ->assertDontSee('Tambah Dokumen');
        $this->get(route('surat_jalan_customers.show', $tanpaOrderId))->assertNotFound();
        $this->get(route('surat_jalan_customers.index'))->assertForbidden();
        $this->get(route('surat_jalan_customers.export'))->assertForbidden();
        $this->get(route('surat_jalan_customers.print', $suratJalanId))->assertForbidden();
        $this->get(route('surat_jalan_customers.edit', $suratJalanId))->assertForbidden();

        $tanpaIzinLaporan = $this->userWithPermission('view.laporan_progres');
        $this->actingAs($tanpaIzinLaporan)
            ->get(route('surat_jalan_customers.show', $suratJalanId))
            ->assertForbidden();

        $pembacaSuratJalan = $this->userWithPermission('view.surat_jalan_customers');
        $this->actingAs($pembacaSuratJalan)
            ->get(route('surat_jalan_customers.index'))
            ->assertOk();
        $this->get(route('surat_jalan_customers.show', $suratJalanId))->assertOk();
    }

    public function test_migrasi_mempertahankan_akses_laporan_dari_role_dan_izin_langsung(): void
    {
        $direct = $this->userWithPermission('view.customer_orders');
        $role = \Spatie\Permission\Models\Role::findOrCreate('operator_lama', 'web');
        $role->givePermissionTo('view.customer_orders');
        $member = User::factory()->create();
        $member->assignRole($role);
        foreach ([$direct, $member] as $user) {
            \Illuminate\Support\Facades\Cache::put('user_permissions_'.$user->id, ['view.customer_orders']);
        }

        $migration = require database_path('migrations/2026_10_08_000001_add_separate_school_report_permissions.php');
        $migration->up();
        $migration->up();

        foreach ([$direct, $member] as $user) {
            $this->assertFalse(\Illuminate\Support\Facades\Cache::has('user_permissions_'.$user->id));
            $user = $user->fresh();
            $this->assertTrue($user->hasPermissionTo('view.customer_orders'));
            $this->assertTrue($user->hasPermissionTo('view.laporan_order_sekolah'));
            $this->assertTrue($user->hasPermissionTo('view.laporan_progres'));
            $this->actingAs($user)->get(route('reports.customer_order'))->assertOk();
            $this->get(route('laporan_progres.index'))->assertOk();
        }
    }

    public function test_migrasi_bast_memberi_izin_admin_tanpa_menghapus_izin_lama(): void
    {
        $adminRole = \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
        $adminRole->givePermissionTo(Permission::findOrCreate('view.customer_orders', 'web'));
        $user = User::factory()->create();
        $user->assignRole($adminRole);
        \Illuminate\Support\Facades\Cache::put('user_permissions_'.$user->id, ['view.customer_orders']);

        $migration = require database_path('migrations/2026_10_10_000002_add_bast_permissions.php');
        $migration->up();
        $migration->up();

        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('user_permissions_'.$user->id));
        $this->assertTrue($user->fresh()->hasPermissionTo('view.customer_orders'));
        foreach (['view', 'create', 'edit', 'delete'] as $aksi) {
            $this->assertTrue($user->fresh()->hasPermissionTo($aksi.'.basts'));
        }
        $this->actingAs($user->fresh())->get(route('basts.index'))->assertOk();
    }

    private function userWithPermission(string $permission): User
    {
        $user = User::forceCreate([
            'name' => 'Penguji Laporan',
            'username' => 'penguji_'.str_replace('.', '_', $permission),
            'email' => str_replace('.', '_', $permission).'@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));

        return $user;
    }
}
