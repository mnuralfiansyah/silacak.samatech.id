<?php

namespace Tests\Feature;

use Database\Seeders\PisahkanKategoriSeragamOlahragaSeeder;
use Database\Seeders\RapikanKategoriBarangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PisahkanKategoriSeragamOlahragaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new PisahkanKategoriSeragamOlahragaSeeder)->batalkan();
        (new RapikanKategoriBarangSeeder)->batalkan();
    }

    public function test_migration_memisahkan_barang_tanpa_mengubah_id_transaksi(): void
    {
        $baju = $this->kategori('Baju');
        $celana = $this->kategori('Celana');
        $batik = $this->kategori('Batik');
        $contoh = [
            ['PRIA - BAJU SERAGAM MA - UK. XS', $baju, 'Baju Seragam'],
            ['V2 - BAJU SD SKH/SLB - M', $baju, 'Baju Seragam'],
            ['BAJU  OLAHRAGA - M - SMPN 1', $baju, 'Baju Olahraga'],
            ['WANITA - CELANA OLAH RAGA - L', $celana, 'Celana Olahraga'],
            ['V1 - CELANA SMP - M', $celana, 'Celana Seragam'],
            ['BAJU BATIK SD', $batik, 'Batik'],
        ];
        $ids = [];
        foreach ($contoh as [$nama, $kategori]) {
            $ids[] = $this->barang($nama, $kategori);
        }
        $deleted = $this->barang('BAJU OLAHRAGA DIHAPUS', $baju);
        DB::table('barangs')->where('id', $deleted)->update(['deleted_at' => now()]);
        $unknown = $this->barang('BARANG LAIN');
        $vendor = DB::table('vendors')->insertGetId(['nama_vendor' => 'Vendor']);
        $po = DB::table('purchase_orders')->insertGetId(['nomor' => 'PO-LAMA', 'tanggal' => '2026-11-01', 'vendor_id' => $vendor]);
        $item = DB::table('purchase_order_barangs')->insertGetId(['purchase_order_id' => $po, 'barang_id' => $ids[2], 'qty' => 12]);

        $migration = require database_path('migrations/2026_11_11_000002_pisahkan_kategori_seragam_dan_olahraga.php');
        $migration->up();

        foreach ($contoh as $index => [, , $nama]) {
            $this->assertSame($nama, DB::table('barangs as b')->join('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
                ->where('b.id', $ids[$index])->value('k.nama_kategori_barang'));
        }
        $this->assertDatabaseHas('purchase_order_barangs', ['id' => $item, 'barang_id' => $ids[2], 'qty' => 12]);
        $this->assertDatabaseHas('barangs', ['id' => $deleted, 'kategori_barang_id' => $baju]);
        $this->assertDatabaseHas('barangs', ['id' => $unknown, 'kategori_barang_id' => null]);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $baju, 'kode_kategori_barang' => 'baju_seragam']);
        $this->assertSame(5, DB::table('kategori_barangs')->whereNull('deleted_at')->count());
    }

    public function test_subkategori_bersama_disalin_dengan_aman_dan_bisa_rollback(): void
    {
        $baju = $this->kategori('Baju');
        $sub = DB::table('sub_kategori_barangs')->insertGetId(['kategori_barang_id' => $baju, 'nama_sub_kategori_barang' => 'Ukuran M']);
        $seragam = $this->barang('BAJU SD', $baju, $sub);
        $olahraga = $this->barang('BAJU OLAHRAGA', $baju, $sub);
        $sebelum = $this->snapshot();
        $seeder = new PisahkanKategoriSeragamOlahragaSeeder;

        $seeder->terapkan();

        $this->assertDatabaseHas('barangs', ['id' => $seragam, 'sub_kategori_barang_id' => $sub]);
        $barang = DB::table('barangs')->find($olahraga);
        $this->assertNotEquals($sub, $barang->sub_kategori_barang_id);
        $this->assertDatabaseHas('sub_kategori_barangs', ['id' => $barang->sub_kategori_barang_id,
            'kategori_barang_id' => $barang->kategori_barang_id, 'nama_sub_kategori_barang' => 'Ukuran M']);
        $sesudah = $this->snapshot();
        $this->assertSame(0, $seeder->terapkan()['barang_diubah']);
        $this->assertSame($sesudah, $this->snapshot());

        $seeder->batalkan();
        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_pratinjau_tidak_menulis_dan_kategori_terpisah_per_penyedia(): void
    {
        $penyedia = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia']);
        $global = $this->barang('BAJU OLAHRAGA');
        $lokal = $this->barang('BAJU OLAHRAGA LOKAL');
        DB::table('barangs')->where('id', $lokal)->update(['penyedia_id' => $penyedia]);
        $seeder = new PisahkanKategoriSeragamOlahragaSeeder;
        $sebelum = $this->snapshot();
        $this->assertSame(2, $seeder->terapkan(true)['kategori']['Baju Olahraga']);
        $this->assertSame($sebelum, $this->snapshot());

        $seeder->terapkan();

        $globalKategori = DB::table('barangs')->find($global)->kategori_barang_id;
        $lokalKategori = DB::table('barangs')->find($lokal)->kategori_barang_id;
        $this->assertNotEquals($globalKategori, $lokalKategori);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $globalKategori, 'penyedia_id' => null]);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $lokalKategori, 'penyedia_id' => $penyedia]);
    }

    public function test_kategori_olahraga_diarsipkan_dipulihkan_dan_kolom_aman_diulang(): void
    {
        $olahraga = $this->kategori('Baju Olahraga');
        DB::table('kategori_barangs')->where('id', $olahraga)->update(['deleted_at' => now()]);
        $migration = require database_path('migrations/2026_11_11_000001_add_kode_kategori_barang_to_kategori_barangs_table.php');
        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasColumn('kategori_barangs', 'kode_kategori_barang'));

        (new PisahkanKategoriSeragamOlahragaSeeder)->terapkan();

        $this->assertDatabaseHas('kategori_barangs', ['id' => $olahraga, 'deleted_at' => null, 'kode_kategori_barang' => 'baju_olahraga']);
        $this->assertSame(4, DB::table('kategori_barangs')->count());
    }

    private function kategori(string $nama): int
    {
        return DB::table('kategori_barangs')->insertGetId(['nama_kategori_barang' => $nama]);
    }

    private function barang(string $nama, ?int $kategori = null, ?int $sub = null): int
    {
        return DB::table('barangs')->insertGetId(['nama_barang' => $nama, 'kode_barang' => 'BRG-'.(DB::table('barangs')->count() + 1),
            'kategori_barang_id' => $kategori, 'sub_kategori_barang_id' => $sub]);
    }

    private function snapshot(): array
    {
        return array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all(),
            ['barangs', 'kategori_barangs', 'sub_kategori_barangs', 'audits']);
    }
}
