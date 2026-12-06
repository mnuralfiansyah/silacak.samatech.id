<?php

namespace Tests\Feature;

use Database\Seeders\PisahkanKategoriBatikSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class PisahkanKategoriBatikSeederTest extends TestCase
{
    private const TABLES = ['users', 'penyedias', 'kategori_barangs', 'sub_kategori_barangs', 'barangs',
        'purchase_order_barangs', 'receiving_barangs', 'pengeluaran_barangs', 'stok_barangs', 'audits'];

    protected function setUp(): void
    {
        parent::setUp();

        // Koneksi baru khusus memory: tidak menjalankan migration historis MySQL
        // atau migrate:fresh terhadap database aplikasi.
        config(['database.default' => 'batik_seeder_test', 'database.connections.batik_seeder_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('batik_seeder_test');
        Schema::create('users', fn (Blueprint $table) => $table->id());
        Schema::create('penyedias', fn (Blueprint $table) => $table->id());
        DB::table('users')->insert(['id' => 1]);

        foreach ([
            '2025_10_06_024924_create_barangs_table.php',
            '2025_11_08_024924_create_kategori_barangs_table.php',
            '2026_06_11_094322_add_id_sub_kategori_to_barangs_table.php',
            '2026_11_11_000001_add_kode_kategori_barang_to_kategori_barangs_table.php',
            '2025_08_24_065047_create_audits_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        foreach (['barangs', 'kategori_barangs'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('penyedia_id')->nullable()
                ->constrained('penyedias')->nullOnDelete());
        }
        Schema::table('barangs', fn (Blueprint $table) => $table->integer('harga')->nullable());

        // Relasi transaksi ke barang memakai FK nyata. Snapshot mencakup seluruh
        // kolom fixture agar update/hapus/cascade yang tidak disengaja terdeteksi.
        foreach (['purchase_order_barangs', 'receiving_barangs', 'pengeluaran_barangs', 'stok_barangs'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('barang_id')->constrained('barangs');
                $table->integer('qty');
                $table->integer('harga')->nullable();
                $table->string('satuan');
                $table->string('keterangan')->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    protected function tearDown(): void
    {
        DB::purge('batik_seeder_test');
        parent::tearDown();
    }

    public function test_klasifikasi_nama_asli_dan_gender_tidak_menebak_ukuran(): void
    {
        $seeder = new PisahkanKategoriBatikSeeder;
        $contoh = [
            ['PRIA-BAJU BATIK SD - UK. M', null, 'Batik Pria'],
            ['WANITA - BAJU BATIK SMA - UK. L', null, 'Batik Wanita'],
            ['V2 - PRIA - BAJU BATIK SMP - M', null, 'Batik Pria'],
            ['PRIA - V2 - BAJU BATIK SMP', null, 'Batik Pria'],
            ["  baju   batik\tputri - XL ", null, 'Batik Wanita'],
            ['BATIK PUTRA', null, 'Batik Pria'],
            ['BAJU BATIK LAKI-LAKI', null, 'Batik Pria'],
            ['BATIK PEREMPUAN', null, 'Batik Wanita'],
            ['BATIK', ' Pria ', 'Batik Pria'],
            ['BAJU BATIK SD', 'P', 'Batik Wanita'],
            ['BATIK', 'L', 'Batik Pria'],
            ['BATIK', 'female', 'Batik Wanita'],
            ['BATIK', null, 'Batik'],
            ['BAJU BATIK SD - UK. M', '', 'Batik'],
            ['BAJU BATIK SD - UK. L', 'tidak diketahui', 'Batik'],
            ['BATIK PRIA WANITA', 'Pria', 'Batik'],
            ['BATIK UNISEX', 'Wanita', 'Batik'],
            ['ROMPI BATIK PRIA', 'Pria', null],
            ['V1 - WANITA - ROMPI BATIK', 'Wanita', null],
            ['ROK BATIK WANITA', null, null],
            ['TAS BATIK', null, null],
            ['BATIKAN', null, null],
            ['BAJU SERAGAM PRIA', 'Pria', null],
        ];
        foreach ($contoh as [$nama, $gender, $kategori]) {
            $this->assertSame($kategori, $seeder->kategoriUntuk($nama, $gender), $nama);
        }
    }

    public function test_hanya_relasi_kategori_barang_aktif_berubah_transaksi_dan_identitas_tetap(): void
    {
        $asal = $this->kategori('Batik');
        $pria = $this->barang('PRIA-BAJU BATIK SD - UK. M', ['kategori_barang_id' => $asal]);
        $wanita = $this->barang('WANITA-BAJU BATIK SD - UK. S', ['kategori_barang_id' => $asal]);
        $umum = $this->barang('BAJU BATIK TANPA GENDER', ['kategori_barang_id' => $asal]);
        $rompi = $this->barang('ROMPI BATIK PRIA', ['kategori_barang_id' => $asal]);
        $lain = $this->barang('BAJU SERAGAM WANITA', ['kategori_barang_id' => $asal]);
        $terhapus = $this->barang('PRIA-BAJU BATIK DIHAPUS', ['kategori_barang_id' => $asal, 'deleted_at' => '2026-01-01 00:00:00']);
        foreach (['purchase_order_barangs', 'receiving_barangs', 'pengeluaran_barangs', 'stok_barangs'] as $table) {
            foreach ([$pria, $wanita, $umum] as $index => $barangId) {
                DB::table($table)->insert(['barang_id' => $barangId, 'qty' => 13 + $index, 'harga' => 37500,
                    'satuan' => 'PCS', 'keterangan' => 'Transaksi lama '.$table, 'parent_id' => $index ?: null,
                    'created_at' => '2026-01-01 01:02:03', 'updated_at' => '2026-02-02 03:04:05',
                    'deleted_at' => $index === 2 ? '2026-03-03 00:00:00' : null]);
            }
        }
        $sebelum = $this->snapshot();

        $hasil = (new PisahkanKategoriBatikSeeder)->terapkan();

        $this->assertSame(2, $hasil['barang_diubah']);
        $this->assertKategori($pria, 'Batik Pria');
        $this->assertKategori($wanita, 'Batik Wanita');
        $this->assertKategori($umum, 'Batik');
        $sesudah = $this->snapshot();
        foreach (['purchase_order_barangs', 'receiving_barangs', 'pengeluaran_barangs', 'stok_barangs'] as $table) {
            $this->assertSame($sebelum[$table], $sesudah[$table], $table);
        }
        $this->assertSame($sebelum['kategori_barangs'][0], $sesudah['kategori_barangs'][0]);
        $bolehBerubah = array_flip(['kategori_barang_id', 'sub_kategori_barang_id', 'updated_at', 'last_updated_by']);
        foreach ($sebelum['barangs'] as $index => $barang) {
            $this->assertSame(array_diff_key($barang, $bolehBerubah), array_diff_key($sesudah['barangs'][$index], $bolehBerubah));
            if (in_array($barang['id'], [$umum, $rompi, $lain, $terhapus], true)) {
                $this->assertSame($barang, $sesudah['barangs'][$index]);
            }
        }
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_dijalankan_ulang_tidak_menambah_kategori_subkategori_audit_atau_mengubah_waktu(): void
    {
        $asal = $this->kategori('Batik');
        $sub = $this->subkategori($asal, 'Ukuran M');
        $this->barang('BATIK PRIA', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $this->barang('BATIK WANITA', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $seeder = new PisahkanKategoriBatikSeeder;
        $seeder->terapkan();
        $sebelum = $this->snapshot();
        $this->travel(5)->minutes();

        $hasil = $seeder->terapkan();

        foreach (['barang_diubah', 'kategori_dibuat', 'kategori_dipulihkan', 'subkategori_dibuat', 'subkategori_dipulihkan'] as $key) {
            $this->assertSame(0, $hasil[$key], $key);
        }
        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_dry_run_menghitung_rencana_yang_sama_tanpa_menulis_termasuk_sequence(): void
    {
        $asal = $this->kategori('ALL');
        $sub = $this->subkategori($asal, 'Ukuran L');
        $this->barang('BATIK PRIA', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $this->barang('BATIK', ['kategori_barang_id' => $asal]);
        $sebelum = $this->snapshot();
        $seeder = new PisahkanKategoriBatikSeeder;

        $rencana = $seeder->terapkan(true);

        $this->assertSame($sebelum, $this->snapshot());
        $this->assertTrue($rencana['dry_run']);
        $this->assertSame(3, $rencana['kategori_dibuat']);
        $this->assertSame(1, $rencana['subkategori_dibuat']);
        $this->assertSame(2, $rencana['barang_diubah']);
        $aktual = $seeder->terapkan();
        unset($rencana['dry_run'], $aktual['dry_run']);
        $this->assertSame($rencana, $aktual);
    }

    public function test_kategori_normalisasi_dipakai_ulang_arsip_dipulihkan_dan_penyedia_terpisah(): void
    {
        DB::table('penyedias')->insert([['id' => 1], ['id' => 2]]);
        $global = $this->kategori("  bAtIk\t PrIa  ", ['icon' => 'custom-icon', 'deskripsi' => 'Tetap dipertahankan']);
        $arsip = $this->kategori('Batik Wanita', ['penyedia_id' => 1, 'deleted_at' => '2026-01-01 00:00:00', 'deleted_by' => 1]);
        $lain = $this->kategori('Batik Wanita', ['penyedia_id' => 2]);
        $barangGlobal = $this->barang('BATIK PRIA');
        $barangLokal = $this->barang('BATIK WANITA', ['penyedia_id' => 1]);
        $sebelum = (array) DB::table('kategori_barangs')->find($global);

        $hasil = (new PisahkanKategoriBatikSeeder)->terapkan();

        $this->assertSame(1, $hasil['kategori_dipulihkan']);
        $this->assertSame($global, DB::table('barangs')->find($barangGlobal)->kategori_barang_id);
        $this->assertSame($arsip, DB::table('barangs')->find($barangLokal)->kategori_barang_id);
        $this->assertNotEquals($lain, DB::table('barangs')->find($barangLokal)->kategori_barang_id);
        $this->assertSame($sebelum, (array) DB::table('kategori_barangs')->find($global));
        $this->assertDatabaseHas('kategori_barangs', ['id' => $arsip, 'deleted_at' => null, 'deleted_by' => null, 'penyedia_id' => 1]);
        $this->assertSame(3, DB::table('kategori_barangs')->whereNull('penyedia_id')->count());
        $this->assertSame(3, DB::table('kategori_barangs')->where('penyedia_id', 1)->count());
        $this->assertSame(1, DB::table('kategori_barangs')->where('penyedia_id', 2)->count());
    }

    public function test_subkategori_bersama_disalin_sekali_dan_subkategori_tujuan_diarsipkan_dipakai_ulang(): void
    {
        $asal = $this->kategori('Batik');
        $wanita = $this->kategori('Batik Wanita');
        $sub = $this->subkategori($asal, 'Ukuran M', ['deskripsi' => 'Katun']);
        $subArsip = $this->subkategori($wanita, 'Ukuran M', ['deskripsi' => 'Katun', 'deleted_at' => '2026-01-01 00:00:00', 'deleted_by' => 1]);
        $pria1 = $this->barang('BATIK PRIA SD', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $pria2 = $this->barang('BATIK PRIA SMP', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $barangWanita = $this->barang('BATIK WANITA', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $netral = $this->barang('BATIK', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $rompi = $this->barang('ROMPI BATIK', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $asalSebelum = (array) DB::table('sub_kategori_barangs')->find($sub);

        $hasil = (new PisahkanKategoriBatikSeeder)->terapkan();

        $this->assertSame(1, $hasil['subkategori_dibuat']);
        $this->assertSame(1, $hasil['subkategori_dipulihkan']);
        $barang = DB::table('barangs')->find($pria1);
        $this->assertNotEquals($sub, $barang->sub_kategori_barang_id);
        $this->assertSame($barang->sub_kategori_barang_id, DB::table('barangs')->find($pria2)->sub_kategori_barang_id);
        $this->assertDatabaseHas('sub_kategori_barangs', ['id' => $barang->sub_kategori_barang_id,
            'kategori_barang_id' => $barang->kategori_barang_id, 'nama_sub_kategori_barang' => 'Ukuran M', 'deskripsi' => 'Katun']);
        $this->assertSame($subArsip, DB::table('barangs')->find($barangWanita)->sub_kategori_barang_id);
        $this->assertDatabaseHas('sub_kategori_barangs', ['id' => $subArsip, 'deleted_at' => null, 'deleted_by' => null]);
        $this->assertSame($sub, DB::table('barangs')->find($netral)->sub_kategori_barang_id);
        $this->assertSame($sub, DB::table('barangs')->find($rompi)->sub_kategori_barang_id);
        $this->assertSame($asalSebelum, (array) DB::table('sub_kategori_barangs')->find($sub));
    }

    public function test_duplikat_kategori_menghentikan_semua_perubahan_termasuk_dry_run(): void
    {
        $this->kategori('Batik Pria');
        $this->kategori('  batik  pria ', ['deleted_at' => '2026-01-01 00:00:00']);
        $this->barang('BATIK PRIA');
        $sebelum = $this->snapshot();
        foreach ([true, false] as $dryRun) {
            try {
                (new PisahkanKategoriBatikSeeder)->terapkan($dryRun);
                $this->fail('Kategori duplikat harus ditolak.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Duplikat Batik Pria', $e->getMessage());
            }
            $this->assertSame($sebelum, $this->snapshot());
        }
    }

    public function test_konflik_gender_menghentikan_semua_perubahan_dan_menyebut_id_barang(): void
    {
        $this->barang('BATIK PRIA');
        $konflik = $this->barang('BATIK WANITA', ['gender' => 'Pria']);
        $sebelum = $this->snapshot();
        try {
            (new PisahkanKategoriBatikSeeder)->terapkan();
            $this->fail('Konflik gender harus ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Barang ID '.$konflik, $e->getMessage());
            $this->assertStringContainsString('bertentangan', $e->getMessage());
        }
        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_kegagalan_audit_membatalkan_kategori_subkategori_dan_update_barang_sekaligus(): void
    {
        $asal = $this->kategori('ALL');
        $sub = $this->subkategori($asal, 'Ukuran M');
        $this->barang('BATIK PRIA', ['kategori_barang_id' => $asal, 'sub_kategori_barang_id' => $sub]);
        $sebelum = $this->snapshot();
        DB::unprepared("CREATE TRIGGER reject_batik_audit BEFORE INSERT ON audits
            WHEN NEW.auditable_type = 'App\\Models\\Barang'
            BEGIN SELECT RAISE(ABORT, 'forced audit failure'); END");

        try {
            (new PisahkanKategoriBatikSeeder)->terapkan();
            $this->fail('Kegagalan audit harus membatalkan transaksi database.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('forced audit failure', $e->getMessage());
        }
        $this->assertSame($sebelum, $this->snapshot());
    }

    public function test_hanya_proyek_terpilih_yang_diproses_dan_kategori_baru_milik_proyek_itu(): void
    {
        [$proyekA, $proyekB] = $this->duaProyek();
        // Kedua proyek punya kategori Batik global sendiri; sebelum per proyek ini dianggap duplikat.
        $batikA = $this->kategori('Batik', ['proyek_id' => $proyekA]);
        $batikB = $this->kategori('Batik', ['proyek_id' => $proyekB]);
        $subA = $this->subkategori($batikA, 'Ukuran M', ['proyek_id' => $proyekA]);
        $priaA = $this->barang('BATIK PRIA', ['proyek_id' => $proyekA, 'kategori_barang_id' => $batikA, 'sub_kategori_barang_id' => $subA]);
        $wanitaA = $this->barang('BATIK WANITA', ['proyek_id' => $proyekA, 'kategori_barang_id' => $batikA]);
        $priaB = $this->barang('BATIK PRIA', ['proyek_id' => $proyekB, 'kategori_barang_id' => $batikB]);
        $barangB = DB::table('barangs')->where('proyek_id', $proyekB)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $kategoriB = DB::table('kategori_barangs')->where('proyek_id', $proyekB)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();

        $hasil = (new PisahkanKategoriBatikSeeder)->terapkan(false, $proyekA);

        $this->assertSame($proyekA, $hasil['proyek_id']);
        $this->assertSame(2, $hasil['barang_diubah']);
        $this->assertKategori($priaA, 'Batik Pria');
        $this->assertKategori($wanitaA, 'Batik Wanita');
        foreach ([$priaA, $wanitaA] as $barangId) {
            $kategoriId = DB::table('barangs')->find($barangId)->kategori_barang_id;
            $this->assertSame($proyekA, (int) DB::table('kategori_barangs')->find($kategoriId)->proyek_id);
        }
        $sub = DB::table('sub_kategori_barangs')->find(DB::table('barangs')->find($priaA)->sub_kategori_barang_id);
        $this->assertNotEquals($subA, $sub->id);
        $this->assertSame($proyekA, (int) $sub->proyek_id);
        // Kategori Batik yang sudah ada di proyek A dipakai ulang, tidak dibuat lagi.
        $this->assertSame(1, DB::table('kategori_barangs')->where('proyek_id', $proyekA)->where('nama_kategori_barang', 'Batik')->count());
        $this->assertSame(0, DB::table('kategori_barangs')->whereNull('proyek_id')->count());

        // Proyek B sama sekali tidak tersentuh.
        $this->assertSame($barangB, DB::table('barangs')->where('proyek_id', $proyekB)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all());
        $this->assertSame($kategoriB, DB::table('kategori_barangs')->where('proyek_id', $proyekB)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all());
        $this->assertSame($batikB, DB::table('barangs')->find($priaB)->kategori_barang_id);
    }

    public function test_banyak_proyek_wajib_memilih_kode_proyek(): void
    {
        $seeder = new PisahkanKategoriBatikSeeder;
        // Database lama tanpa tabel proyeks: tidak ada yang disaring.
        $this->assertNull($seeder->proyekDipilih(''));

        [$proyekA, $proyekB] = $this->duaProyek();
        $this->assertSame($proyekB, $seeder->proyekDipilih(' proyek_b '));
        foreach (['', 'tidak_ada'] as $kode) {
            try {
                $seeder->proyekDipilih($kode);
                $this->fail('Kode proyek "'.$kode.'" harus ditolak.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('proyek_a, proyek_b', $e->getMessage());
            }
        }

        // Baru satu proyek: kode boleh kosong.
        DB::table('proyeks')->where('id', $proyekB)->update(['deleted_at' => '2026-01-01 00:00:00']);
        $this->assertSame($proyekA, $seeder->proyekDipilih(''));
    }

    /** Tabel proyeks dan kolom proyek_id seperti migrasi gabungan 2026_11_17_000001. */
    private function duaProyek(): array
    {
        Schema::create('proyeks', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->softDeletes();
        });
        foreach (['barangs', 'kategori_barangs', 'sub_kategori_barangs'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('proyek_id')->nullable()
                ->constrained('proyeks')->nullOnDelete());
        }

        return [
            DB::table('proyeks')->insertGetId(['kode' => 'proyek_a']),
            DB::table('proyeks')->insertGetId(['kode' => 'proyek_b']),
        ];
    }

    private function kategori(string $nama, array $extra = []): int
    {
        return DB::table('kategori_barangs')->insertGetId($extra + ['nama_kategori_barang' => $nama,
            'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-02 00:00:00']);
    }

    private function subkategori(int $kategori, string $nama, array $extra = []): int
    {
        return DB::table('sub_kategori_barangs')->insertGetId($extra + ['kategori_barang_id' => $kategori,
            'nama_sub_kategori_barang' => $nama, 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-02 00:00:00']);
    }

    private function barang(string $nama, array $extra = []): int
    {
        $nomor = DB::table('barangs')->count() + 1;

        return DB::table('barangs')->insertGetId($extra + ['nama_barang' => $nama, 'kode_barang' => 'BRG-'.$nomor,
            'barcode_barang' => 'BARCODE-'.$nomor, 'deskripsi' => 'Deskripsi barang '.$nomor,
            'satuan' => 'PCS', 'harga' => 37500, 'gender' => null, 'created_by' => 1, 'last_updated_by' => 1,
            'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-02 00:00:00']);
    }

    private function assertKategori(int $barangId, string $nama): void
    {
        $this->assertSame($nama, DB::table('barangs as b')->join('kategori_barangs as k', 'k.id', '=', 'b.kategori_barang_id')
            ->where('b.id', $barangId)->value('k.nama_kategori_barang'));
    }

    private function snapshot(): array
    {
        $snapshot = [];
        foreach (self::TABLES as $table) {
            $snapshot[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }
        $snapshot['sqlite_sequence'] = DB::table('sqlite_sequence')->orderBy('name')->get()->map(fn ($row) => (array) $row)->all();

        return $snapshot;
    }
}
