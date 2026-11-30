<?php

namespace Tests\Feature;

use App\Http\Controllers\Inbound\PurchaseOrderController;
use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PurchaseOrderIndependentOfSchoolTest extends TestCase
{
    use RefreshDatabase;

    public function test_modal_baru_dan_lama_menampilkan_barang_dan_varian_tanpa_order_sekolah(): void
    {
        $barang = Barang::create(['kode_barang' => 'B-01', 'nama_barang' => 'Baju Seragam', 'barcode_barang' => 'BARCODE-01']);
        $varian = BarangVarian::create(['barang_id' => $barang->id, 'nama_varian' => 'M', 'barcode_varian' => 'VAR-M']);
        $deleted = Barang::create(['kode_barang' => 'B-02', 'nama_barang' => 'Barang terhapus']);
        $deleted->delete();

        foreach ([[], ['from_page' => 'create_purchase_orders'], ['q' => 'BARCODE-01']] as $params) {
            $response = (new PurchaseOrderController)->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET', $params));
            $data = $response->getData(true);
            $this->assertSame(1, $data['total']);
            $this->assertSame($barang->id, $data['data'][0]['id']);
            $this->assertSame($varian->id, $data['data'][0]['varians'][0]['id']);
        }
        $this->assertDatabaseCount('customer_orders', 0);
        $this->assertDatabaseCount('ekstra_orders', 0);
    }

    public function test_modal_tetap_membatasi_barang_milik_penyedia(): void
    {
        $penyediaId = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia', 'jenis' => 'penyedia']);
        $barang = Barang::create(['kode_barang' => 'MILIK', 'nama_barang' => 'Barang sendiri', 'penyedia_id' => $penyediaId]);
        Barang::create(['kode_barang' => 'LAIN', 'nama_barang' => 'Barang lain']);
        $user = new User(['penyedia_id' => $penyediaId]);
        $request = Request::create('/inbound/ajax/barangs/modal', 'GET', ['from_page' => 'create_purchase_orders']);
        $request->setUserResolver(fn () => $user);

        $data = (new PurchaseOrderController)->ajaxBarangModal($request)->getData(true);

        $this->assertSame(1, $data['total']);
        $this->assertSame($barang->id, $data['data'][0]['id']);
    }

    public function test_barang_dipilih_dikecualikan_sebelum_paginasi_dan_bisa_ditampilkan_lagi(): void
    {
        $kategori = DB::table('kategori_barangs')->where('nama_kategori_barang', 'Baju Seragam')->value('id');
        $dipilih = Barang::create(['kode_barang' => 'B-01', 'nama_barang' => 'Baju A', 'kategori_barang_id' => $kategori]);
        $tersedia = Barang::create(['kode_barang' => 'B-02', 'nama_barang' => 'Baju B', 'kategori_barang_id' => $kategori]);
        $params = ['kategori_barang_id' => $kategori, 'q' => 'Baju', 'per_page' => 1];
        $controller = new PurchaseOrderController;

        $data = $controller->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET',
            $params + ['exclude_barang_ids' => (string) $dipilih->id]))->getData(true);

        $this->assertSame(1, $data['total']);
        $this->assertSame($tersedia->id, $data['data'][0]['id']);

        $data = $controller->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET', $params))->getData(true);
        $this->assertSame(2, $data['total']);
        $this->assertSame($dipilih->id, $data['data'][0]['id']);
    }

    public function test_hanya_varian_belum_dipilih_yang_tampil_dan_induk_hilang_jika_semua_dipilih(): void
    {
        $barang = Barang::create(['kode_barang' => 'B-01', 'nama_barang' => 'Baju']);
        $m = BarangVarian::create(['barang_id' => $barang->id, 'nama_varian' => 'M', 'barcode_varian' => 'B-M']);
        $l = BarangVarian::create(['barang_id' => $barang->id, 'nama_varian' => 'L', 'barcode_varian' => 'B-L']);
        $biasa = Barang::create(['kode_barang' => 'B-02', 'nama_barang' => 'Celana']);
        $controller = new PurchaseOrderController;

        $data = $controller->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET', [
            'exclude_varian_ids' => (string) $m->id,
        ]))->getData(true);
        $this->assertSame(2, $data['total']);
        $this->assertSame([$l->id], array_column($data['data'][0]['varians'], 'id'));

        $data = $controller->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET', [
            'exclude_varian_ids' => $m->id.','.$l->id,
        ]))->getData(true);
        $this->assertSame(1, $data['total']);
        $this->assertSame($biasa->id, $data['data'][0]['id']);

        $data = $controller->ajaxBarangModal(Request::create('/inbound/ajax/barangs/modal', 'GET'))->getData(true);
        $this->assertCount(2, $data['data'][0]['varians']);
    }

    public function test_order_vendor_bisa_disimpan_tanpa_order_sekolah(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('create.purchase_orders', 'web');
        $user->givePermissionTo('create.purchase_orders');
        $vendor = Vendor::create(['kode_vendor' => 'V-01', 'nama_vendor' => 'Vendor']);
        $barang = Barang::create(['kode_barang' => 'B-01', 'nama_barang' => 'Baju Seragam', 'satuan' => 'pcs']);

        $this->actingAs($user)->post(route('purchase_orders.store'), [
            'nomor' => 'PO-BEBAS', 'tanggal' => '2026-11-11', 'vendor_id' => $vendor->id,
            'items' => [['barang_id' => $barang->id, 'qty' => 100, 'satuan' => 'pcs']],
        ])->assertRedirect(route('purchase_orders.index'))->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('purchase_orders', ['nomor' => 'PO-BEBAS', 'jumlah_qty' => 100]);
        $this->assertDatabaseHas('purchase_order_barangs', ['barang_id' => $barang->id, 'qty' => 100]);
        $this->assertDatabaseCount('customer_orders', 0);
    }
}
