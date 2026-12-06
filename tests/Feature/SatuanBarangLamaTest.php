<?php

namespace Tests\Feature;

use App\Imports\BarangsImport;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBarang;
use App\Models\SatuanBarang;
use App\Models\User;
use App\Support\BarangColumns;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SatuanBarangLamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_lama_pasang_bisa_diedit_meski_master_belum_ada(): void
    {
        $user = User::factory()->create();
        foreach (['view', 'edit'] as $action) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => "$action.barangs", 'guard_name' => 'web']));
        }
        Barang::create(['kode_barang' => 'LAMA-00', 'nama_barang' => 'Sepatu lain', 'satuan' => 'pasang']);
        $barang = Barang::create(['kode_barang' => 'LAMA-01', 'nama_barang' => 'Sepatu lama', 'satuan' => 'PASANG']);
        $this->assertDatabaseMissing('satuan_barangs', ['nama_satuan' => 'PASANG']);
        $this->actingAs($user)->get(route('barangs.edit', $barang))->assertOk()
            ->assertSee('value="PASANG" selected', false);
        $this->put(route('barangs.update', $barang), [
            'kode_barang' => 'LAMA-01', 'nama_barang' => 'Sepatu lama diperbarui', 'satuan' => 'PASANG',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('PASANG', $barang->fresh()->satuan);
        $this->assertDatabaseHas('satuan_barangs', ['nama_satuan' => 'PASANG', 'deleted_at' => null]);
    }

    public function test_semua_satuan_histori_dibackfill_tanpa_mengubah_transaksi_dan_dilindungi(): void
    {
        $barang = Barang::create(['kode_barang' => 'LAMA-02', 'nama_barang' => 'Barang', 'satuan' => 'pcs']);
        $vendor = DB::table('vendors')->insertGetId(['nama_vendor' => 'Vendor']);
        $customer = DB::table('customers')->insertGetId(['nama_customer' => 'Sekolah']);
        $gudang = DB::table('gudangs')->insertGetId(['nama_gudang' => 'Gudang']);
        $header = ['nomor' => 'LAMA', 'tanggal' => '2026-12-05'];
        $po = DB::table('purchase_orders')->insertGetId($header + ['vendor_id' => $vendor]);
        $rcv = DB::table('receivings')->insertGetId($header + ['vendor_id' => $vendor]);
        $co = DB::table('customer_orders')->insertGetId($header + ['customer_id' => $customer]);
        $out = DB::table('pengeluarans')->insertGetId($header + ['customer_id' => $customer, 'gudang_id' => $gudang]);
        $gudangs = ['gudang_asal_id' => $gudang, 'gudang_tujuan_id' => $gudang];
        $kirim = DB::table('pengeluaran_antar_gudangs')->insertGetId($header + $gudangs);
        $terima = DB::table('penerimaan_antar_gudangs')->insertGetId($header + $gudangs);
        $rows = [
            'purchase_order_barangs' => ['purchase_order_id' => $po],
            'receiving_barangs' => ['receiving_id' => $rcv],
            'customer_order_barangs' => ['customer_order_id' => $co],
            'pengeluaran_barangs' => ['pengeluaran_id' => $out],
            'stok_barangs' => ['gudang_id' => $gudang],
            'pengeluaran_antar_gudang_barangs' => ['pengeluaran_antar_gudang_id' => $kirim],
            'penerimaan_antar_gudang_barangs' => ['penerimaan_antar_gudang_id' => $terima],
            'ekstra_orders' => [],
        ];
        $before = [];
        foreach ($rows as $table => $attributes) {
            DB::table($table)->insert($attributes + ['barang_id' => $barang->id, 'satuan' => 'lama-'.$table, 'deleted_at' => now()]);
            $before[$table] = DB::table($table)->get()->toJson();
        }
        $migration = require database_path('migrations/2026_12_05_000002_backfill_satuan_barang_dari_transaksi.php');
        $migration->up();
        $snapshot = DB::table('satuan_barangs')->get()->toJson();
        $migration->up();
        $this->assertSame($snapshot, DB::table('satuan_barangs')->get()->toJson());
        $user = User::factory()->create();
        $user->givePermissionTo(['edit.satuan_barangs', 'delete.satuan_barangs']);
        $this->actingAs($user);
        foreach ($rows as $table => $attributes) {
            $master = SatuanBarang::where('nama_satuan', 'lama-'.$table)->firstOrFail();
            $this->assertTrue($master->digunakan(), $table);
            $this->put(route('satuan_barangs.update', $master), ['nama_satuan' => 'diganti'])->assertSessionHasErrors('nama_satuan');
            $this->delete(route('satuan_barangs.destroy', $master))->assertSessionHas('error');
            $this->assertSame($before[$table], DB::table($table)->get()->toJson(), $table);
        }
    }

    public function test_satuan_terhapus_dipulihkan_dan_ejaan_lama_tetap_terpilih(): void
    {
        $master = SatuanBarang::create(['nama_satuan' => 'pasang']);
        $master->delete();
        Barang::create(['kode_barang' => 'LAMA-03', 'nama_barang' => 'Sepatu', 'satuan' => 'PASANG']);
        $pilihan = SatuanBarang::pilihan();
        $this->assertContains('PASANG', $pilihan);
        $this->assertContains('pasang', $pilihan);
        $this->assertNull($master->fresh()->deleted_at);
        $this->assertTrue($master->digunakan());
    }

    public function test_import_menerima_satuan_lama_dan_variasi_huruf_tanpa_mengganti_histori(): void
    {
        Barang::create(['kode_barang' => 'LAMA-IMPORT', 'nama_barang' => 'Lama', 'satuan' => ' pasang ']);
        $rows = collect([collect(array_combine(BarangColumns::importKeys(), ['IMP-PASANG', 'Sepatu impor', 'PASANG', null]))]);
        (new BarangsImport)->collection($rows);
        $this->assertDatabaseHas('barangs', ['kode_barang' => 'LAMA-IMPORT', 'satuan' => ' pasang ']);
        $this->assertDatabaseHas('barangs', ['barcode_barang' => 'IMP-PASANG', 'satuan' => 'PASANG']);
        $this->assertDatabaseHas('satuan_barangs', ['nama_satuan' => 'pasang', 'deleted_at' => null]);
    }

    public function test_cetakan_tetap_memakai_snapshot_pasang_tanpa_relasi_ke_master(): void
    {
        $barang = (new Barang)->forceFill(['id' => 1, 'kode_barang' => 'CETAK', 'nama_barang' => 'Sepatu', 'satuan' => 'unit']);
        $barang->setRelation('spesifikasis', collect())->setRelation('media', collect());
        $parent = (new PurchaseOrderBarang)->forceFill(['id' => 1, 'qty' => 2, 'harga' => 100, 'satuan' => 'pasang']);
        $child = (new PurchaseOrderBarang)->forceFill(['id' => 2, 'parent_id' => 1, 'qty' => 2, 'harga' => 100, 'satuan' => 'pasang-varian']);
        foreach ([$parent, $child] as $item) {
            $item->setRelation('barang', $barang)->setRelation('varianBarang', null)->setRelation('children', collect());
        }
        $parent->setRelation('children', collect([$child]));
        $items = collect([$parent, $child]);
        $header = (new PurchaseOrder)->forceFill(['id' => 1, 'nomor' => 'CETAK-LAMA', 'tanggal' => '2026-12-05', 'rincian_koli' => '1 koli']);
        $header->setRelation('items', $items)->setRelation('barangs', $items)->setRelation('images', collect())
            ->setRelation('vendor', null)->setRelation('customer', new Customer)->setRelation('customerOrder', null);
        $data = ['po' => $header, 'rcv' => $header, 'co' => $header, 'out' => $header, 'sj' => $header,
            'outs' => collect([$header]), 'allBarangs' => $items, 'selectedCategoryLabels' => collect(),
            'jumlah_pria' => 0, 'jumlah_wanita' => 0, 'jumlah_siswa' => 0];
        foreach ([
            'inbound.purchase_orders.pdf', 'inbound.receiving_barangs.pdf', 'inbound.ekstra_orders.pdf',
            'outbound.customer_orders.pdf', 'outbound.pengeluaran_barangs.cetak', 'outbound.pengeluaran_barangs.pdf',
            'outbound.surat_jalan_customers.pdf', 'pindah_antar_gudang.pengeluaran_antar_gudang.pdf',
            'pindah_antar_gudang.penerimaan_antar_gudang.pdf',
        ] as $view) {
            $html = view($view, $data)->render();
            $this->assertStringContainsString('pasang', $html, $view);
            $this->assertStringContainsString('pasang-varian', $html, $view);
        }
        $this->assertDatabaseMissing('satuan_barangs', ['nama_satuan' => 'pasang']);
        $pdf = Pdf::loadView('inbound.receiving_barangs.pdf', $data)->output();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }
}
