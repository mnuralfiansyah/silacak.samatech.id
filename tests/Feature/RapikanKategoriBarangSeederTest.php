<?php

namespace Tests\Feature;

use Database\Seeders\PisahkanKategoriSeragamOlahragaSeeder;
use Database\Seeders\RapikanKategoriBarangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class RapikanKategoriBarangSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Migration membuat master kosong. Kembalikan agar fixture menyerupai
        // database sebelum migration ini dijalankan.
        (new PisahkanKategoriSeragamOlahragaSeeder)->batalkan();
        (new RapikanKategoriBarangSeeder)->batalkan();
    }

    public function test_migration_memetakan_barang_dan_menggabungkan_kategori_lama(): void
    {
        $bajuNasional = $this->kategori('Baju Nasional');
        $bajuOlahraga = $this->kategori('Baju Olahraga');
        $celanaNasional = $this->kategori('Celana Nasional');
        $celanaOlahraga = $this->kategori('Celana Olahraga');
        $ats = $this->kategori('ATS');
        $contoh = [
            ['N109', 'PRIA - BAJU SERAGAM MA - UK. XS', 'Baju', $bajuNasional],
            ['N118', 'WANITA - BAJU SERAGAM MA - UK. M', 'Baju', null],
            ['OL-001', 'BAJU  OLAHRAGA - M - SMPN 1', 'Baju', $bajuOlahraga],
            ['OL-002', 'CELANA OLAHRAGA - M - SMPN 1', 'Celana', $celanaOlahraga],
            ['N010', 'CELANA SD - UK. M', 'Celana', $celanaNasional],
            ['N019', 'ROK SD - UK. M', 'Rok', null],
            ['BT001', 'BAJU BATIK SD - UK. M', 'Batik', null],
            ['BT046', 'PRIA - BAJU BATIK MA - UK. M', 'Batik', null],
            ['RP001', 'ROMPI BATIK SD - UK. M', 'Rompi', null],
            ['TSP01', 'TAS SPUNBOND', 'Tas Spunbond', null],
            ['TS001', 'TAS SEKOLAH', 'Tas Sekolah', null],
            ['TAS-LAIN', 'TAS', 'Tas', null],
            ['SP001', 'SEPATU - UK. 27', 'Sepatu', null],
            ['GL01', 'GAMIS LAKI2 UK. XS', 'Gamis', null],
            ['GP01', 'GAMIS PEREMPUAN UK. XS', 'Gamis', null],
            ['P01', 'PECI UK. 5', 'Peci', null],
            ['JL03', 'JILBAB MAN BARITO UTARA ABU2', 'Jilbab', null],
            ['ATS-01', 'ALAT TULIS SEKOLAH', 'Alat Tulis Sekolah', null],
            ['BET01', 'BET LOKASI SMP NEGERI 1', 'Bet Sekolah', null],
            ['DS001', 'DASI SD', 'Dasi', null],
            ['K001', 'KAOS KAKI SD', 'Kaos Kaki', null],
            ['T001', 'TOPI SD', 'Topi', null],
        ];
        foreach ($contoh as [$kode, $nama, $kategori, $lama]) {
            $this->barang($kode, $nama, $lama);
        }
        $unknown = $this->barang('LAIN', 'BARANG CONTOH');
        $deleted = $this->barang('HAPUS', 'BAJU SD', deleted: true);

        $migration = require database_path('migrations/2026_10_29_000001_rapikan_kategori_barang.php');
        $migration->up();

        foreach ($contoh as [$kode, $nama, $kategori]) {
            $this->assertSame($kategori, DB::table('barangs as b')->join('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
                ->where('b.kode_barang', $kode)->value('k.nama_kategori_barang'), $kode);
        }
        $this->assertSame(17, DB::table('kategori_barangs')->whereNull('deleted_at')->count());
        $this->assertDatabaseHas('kategori_barangs', ['id' => $bajuNasional, 'nama_kategori_barang' => 'Baju']);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $celanaNasional, 'nama_kategori_barang' => 'Celana']);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $ats, 'nama_kategori_barang' => 'Alat Tulis Sekolah']);
        $this->assertNotNull(DB::table('kategori_barangs')->where('id', $bajuOlahraga)->value('deleted_at'));
        $this->assertNotNull(DB::table('kategori_barangs')->where('id', $celanaOlahraga)->value('deleted_at'));
        $this->assertDatabaseHas('barangs', ['id' => $unknown, 'kategori_barang_id' => null]);
        $this->assertDatabaseHas('barangs', ['id' => $deleted, 'kategori_barang_id' => null]);
    }

    public function test_pratinjau_tidak_menulis_dan_pengulangan_tidak_mengubah_data_lagi(): void
    {
        $this->barang('OL-001', 'BAJU OLAHRAGA', $this->kategori('Baju Olahraga'));
        $seeder = new RapikanKategoriBarangSeeder;
        $sebelum = $this->snapshot();

        $preview = $seeder->terapkan(true);
        $this->assertSame(1, $preview['kategori']['Baju']);
        $this->assertSame($sebelum, $this->snapshot());

        $this->assertSame(0, $seeder->terapkan()['barang_diubah']); // Alias dipakai ulang dengan id yang sama.
        $sesudah = $this->snapshot();
        $this->assertSame(0, $seeder->terapkan()['barang_diubah']);
        $this->assertSame($sesudah, $this->snapshot());
    }

    public function test_rollback_mengembalikan_seluruh_nilai_awal(): void
    {
        $this->barang('OL-001', 'BAJU OLAHRAGA', $this->kategori('Baju Olahraga'));
        $this->barang('N001', 'BAJU SD', $this->kategori('Baju Nasional'));
        $this->barang('JL03', 'JILBAB MAN');
        $this->kategori('ATS');
        $sebelum = $this->snapshot();
        $migration = require database_path('migrations/2026_10_29_000001_rapikan_kategori_barang.php');

        $migration->up();
        $migration->down();

        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_rollback_mempertahankan_perubahan_manual_dan_kategori_yang_masih_dipakai(): void
    {
        $barangId = $this->barang('JL03', 'JILBAB MAN');
        $seeder = new RapikanKategoriBarangSeeder;
        $seeder->terapkan();
        $kategoriId = DB::table('barangs')->where('id', $barangId)->value('kategori_barang_id');
        DB::table('barangs')->where('id', $barangId)->update(['updated_at' => '2030-01-01 00:00:00']);

        $seeder->batalkan();

        $this->assertDatabaseHas('barangs', ['id' => $barangId, 'kategori_barang_id' => $kategoriId, 'updated_at' => '2030-01-01 00:00:00']);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $kategoriId, 'nama_kategori_barang' => 'Jilbab']);
    }

    public function test_kategori_tidak_tercampur_antar_penyedia(): void
    {
        $penyediaId = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia Uji']);
        $global = $this->barang('G-01', 'BAJU SD');
        $milikPenyedia = $this->barang('P-01', 'BAJU SD', penyediaId: $penyediaId);

        (new RapikanKategoriBarangSeeder)->terapkan();

        $kategoriGlobal = DB::table('barangs')->where('id', $global)->value('kategori_barang_id');
        $kategoriPenyedia = DB::table('barangs')->where('id', $milikPenyedia)->value('kategori_barang_id');
        $this->assertNotSame($kategoriGlobal, $kategoriPenyedia);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $kategoriGlobal, 'penyedia_id' => null]);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $kategoriPenyedia, 'penyedia_id' => $penyediaId]);
    }

    public function test_alias_yang_dipakai_barang_terhapus_atau_subkategori_tetap_tersedia(): void
    {
        $this->kategori('Baju');
        $olahraga = $this->kategori('Baju Olahraga');
        $nasional = $this->kategori('Baju Nasional');
        $this->barang('DEL', 'BAJU OLAHRAGA', $olahraga, deleted: true);
        DB::table('sub_kategori_barangs')->insert(['nama_sub_kategori_barang' => 'Baju SD', 'kategori_barang_id' => $nasional]);

        (new RapikanKategoriBarangSeeder)->terapkan();

        $this->assertDatabaseHas('kategori_barangs', ['id' => $olahraga, 'deleted_at' => null]);
        $this->assertDatabaseHas('kategori_barangs', ['id' => $nasional, 'deleted_at' => null]);
    }

    public function test_perpindahan_yang_membuat_subkategori_tidak_sesuai_dibatalkan(): void
    {
        $this->kategori('Baju Nasional');
        $olahraga = $this->kategori('Baju Olahraga');
        $barangId = $this->barang('OL-001', 'BAJU OLAHRAGA', $olahraga);
        $subkategoriId = DB::table('sub_kategori_barangs')->insertGetId(['nama_sub_kategori_barang' => 'Olahraga SD', 'kategori_barang_id' => $olahraga]);
        DB::table('barangs')->where('id', $barangId)->update(['sub_kategori_barang_id' => $subkategoriId]);
        $sebelum = $this->snapshot();

        try {
            (new RapikanKategoriBarangSeeder)->terapkan();
            $this->fail('Perpindahan tidak boleh membuat kategori dan subkategori berbeda.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Subkategori', $e->getMessage());
        }
        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_kategori_duplikat_membatalkan_semua_perubahan(): void
    {
        $this->kategori('Baju');
        $this->kategori(' BAJU ');
        $sebelum = $this->snapshot();

        try {
            (new RapikanKategoriBarangSeeder)->terapkan();
            $this->fail('Kategori duplikat seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('duplikat', $e->getMessage());
        }
        $this->assertSame($sebelum, $this->snapshot());
    }

    private function kategori(string $nama): int
    {
        return DB::table('kategori_barangs')->insertGetId([
            'nama_kategori_barang' => $nama, 'created_at' => '2026-10-01 00:00:00', 'updated_at' => '2026-10-01 00:00:00',
        ]);
    }

    private function barang(string $kode, string $nama, ?int $kategoriId = null, bool $deleted = false, ?int $penyediaId = null): int
    {
        return DB::table('barangs')->insertGetId([
            'kode_barang' => $kode, 'nama_barang' => $nama, 'kategori_barang_id' => $kategoriId, 'penyedia_id' => $penyediaId,
            'created_at' => '2026-10-01 00:00:00', 'updated_at' => '2026-10-01 00:00:00',
            'deleted_at' => $deleted ? '2026-10-02 00:00:00' : null,
        ]);
    }

    private function snapshot(): array
    {
        return array_map(fn (string $table) => DB::table($table)->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all(), [
            'barangs', 'kategori_barangs', 'audits',
        ]);
    }
}
