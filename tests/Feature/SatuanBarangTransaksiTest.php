<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\SatuanBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SatuanBarangTransaksiTest extends TestCase
{
    use RefreshDatabase;

    public static function satuanLama(): array
    {
        return ['pasang' => ['pasang', false], 'huruf dan spasi dengan varian' => [' PASANG ', true], 'kosong' => [null, false]];
    }

    #[DataProvider('satuanLama')]
    public function test_alur_transaksi_update_stok_dan_pdf_mempertahankan_satuan(?string $satuan, bool $varian): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('superadmin', 'web'));
        $this->actingAs($user);
        $barang = Barang::create(['kode_barang' => 'ALUR-SAT', 'nama_barang' => 'Sepatu uji satuan', 'satuan' => $satuan]);
        $vendor = DB::table('vendors')->insertGetId(['nama_vendor' => 'Vendor Uji']);
        $customer = DB::table('customers')->insertGetId(['nama_customer' => 'Sekolah Uji']);
        $gudang = DB::table('gudangs')->insertGetId(['nama_gudang' => 'Gudang Uji']);
        $expected = $satuan === null ? null : trim($satuan);
        $item = ['barang_id' => $barang->id, 'qty' => 10, 'harga' => 100, 'satuan' => $satuan];
        if ($varian) {
            $v = BarangVarian::create(['barang_id' => $barang->id, 'nama_varian' => 'Ukuran 40', 'barcode_varian' => 'ALUR-40']);
            $item['varian'] = [['barang_id' => $barang->id, 'barang_varian_id' => $v->id, 'qty' => 10, 'harga' => 100, 'satuan' => $satuan]];
        }
        $base = ['tanggal' => '2026-12-05', 'items' => [$item]];
        $poPayload = $base + ['nomor' => 'PO-SAT', 'vendor_id' => $vendor];
        $this->post(route('purchase_orders.store'), $poPayload)->assertSessionHasNoErrors()->assertSessionHas('success');
        $po = DB::table('purchase_orders')->where('nomor', 'PO-SAT')->value('id');
        $this->assertNotNull($po);
        $this->put(route('purchase_orders.update', $po), $poPayload + ['catatan' => 'Ubah catatan'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertUnit('purchase_order_barangs', 'purchase_order_id', $po, $expected, $varian);
        $this->assertPdf(route('purchase_orders.print', $po));

        $poItem = DB::table('purchase_order_barangs')->where('purchase_order_id', $po)->whereNull('parent_id')->value('id');
        $receivingItem = $item + ['purchase_order_barang_id' => $poItem];
        if ($varian) {
            $receivingItem['varian'][0]['purchase_order_barang_id'] = DB::table('purchase_order_barangs')->where('parent_id', $poItem)->value('id');
        }
        $receivingPayload = ['nomor' => 'RCV-SAT', 'tanggal' => '2026-12-05', 'vendor_id' => $vendor, 'gudang_id' => $gudang,
            'purchase_order_id' => $po, 'items' => [$receivingItem]];
        $this->post(route('receiving_barangs.store'), $receivingPayload)->assertSessionHasNoErrors()->assertSessionHas('success');
        $rcv = DB::table('receivings')->where('nomor', 'RCV-SAT')->value('id');
        $this->assertNotNull($rcv);
        $this->put(route('receiving_barangs.update', $rcv), $receivingPayload + ['catatan' => 'Ubah catatan'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertUnit('receiving_barangs', 'receiving_id', $rcv, $expected, $varian);
        $this->assertPdf(route('receiving_barangs.print', $rcv));
        $this->postJson(route('receiving_barangs.verify', $rcv))->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(10, (int) DB::table('stok_barangs')->where('barang_id', $barang->id)->whereNull('barang_varian_id')->sum('qty'));
        if ($varian) {
            $this->assertSame(10, (int) DB::table('stok_barangs')->where('barang_varian_id', $v->id)->sum('qty'));
        }

        $coPayload = $base + ['nomor' => 'CO-SAT', 'customer_id' => $customer];
        $this->post(route('customer_orders.store'), $coPayload)->assertSessionHasNoErrors()->assertSessionHas('success');
        $co = DB::table('customer_orders')->where('nomor', 'CO-SAT')->value('id');
        $this->assertNotNull($co);
        $this->put(route('customer_orders.update', $co), $coPayload + ['catatan' => 'Ubah catatan'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertUnit('customer_order_barangs', 'customer_order_id', $co, $expected, $varian);
        $this->assertPdf(route('customer_orders.print', $co));
        $coItem = DB::table('customer_order_barangs')->where('customer_order_id', $co)->whereNull('parent_id')->value('id');
        $outItem = $item + ['customer_order_barang_id' => $coItem];
        if ($varian) {
            $outItem['varian'][0]['customer_order_barang_id'] = DB::table('customer_order_barangs')->where('parent_id', $coItem)->value('id');
        }
        $outPayload = ['nomor' => 'OUT-SAT', 'tanggal' => '2026-12-05', 'customer_id' => $customer, 'gudang_id' => $gudang,
            'customer_order_id' => $co, 'grand_total' => 1000, 'jumlah_koli' => 1, 'items' => [$outItem]];
        $this->post(route('pengeluaran_barangs.store'), $outPayload)->assertSessionHasNoErrors()->assertSessionHas('success');
        $out = DB::table('pengeluarans')->where('nomor', 'OUT-SAT')->value('id');
        $this->assertNotNull($out);
        $this->put(route('pengeluaran_barangs.update', $out), $outPayload + ['catatan' => 'Ubah catatan'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertUnit('pengeluaran_barangs', 'pengeluaran_id', $out, $expected, $varian);
        $this->assertSame(0, (int) DB::table('stok_barangs')->where('barang_id', $barang->id)->sum('qty'));
        foreach (DB::table('stok_barangs')->where('barang_id', $barang->id)->get() as $stock) {
            $this->assertSame($expected ?? $satuan, $stock->satuan);
        }

        // Perubahan master barang setelah transaksi tidak boleh mengganti snapshot dokumen.
        $barang->update(['satuan' => 'unit']);
        SatuanBarang::pilihan();
        $this->assertUnit('pengeluaran_barangs', 'pengeluaran_id', $out, $expected, $varian);
        $this->assertPdf(route('pengeluaran_barangs.print', $out));
        if ($expected !== null) {
            $master = SatuanBarang::where('nama_satuan', $expected)->firstOrFail();
            $this->delete(route('satuan_barangs.destroy', $master))->assertSessionHas('error');
        }
    }

    private function assertUnit(string $table, string $foreignKey, int $id, ?string $unit, bool $varian): void
    {
        $rows = DB::table($table)->where($foreignKey, $id)->whereNull('deleted_at')->get();
        $this->assertCount($varian ? 2 : 1, $rows);
        foreach ($rows as $row) {
            $this->assertSame($unit, $row->satuan, $table);
            $this->assertSame(10, (int) $row->qty, $table);
            $this->assertSame(100, (int) $row->harga, $table);
        }
    }

    private function assertPdf(string $url): void
    {
        $response = $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(0, (new Fpdi)->setSourceFile(StreamReader::createByString($pdf)));
    }
}
