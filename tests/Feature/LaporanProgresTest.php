<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LaporanProgresService;
use Database\Seeders\PisahkanKategoriBatikSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Laporan Progres: qty order, sorting, dan surat jalan per sekolah untuk kelompok
 * Seragam, Aksesoris, Tas, dan Sepatu, tanpa melihat status verifikasi.
 */
class LaporanProgresTest extends TestCase
{
    use RefreshDatabase;

    /** Kategori setiap barang uji, seperti di master Kategori Barang. */
    private const KATEGORI_BARANG = [
        'BAJU SMK - UK. M' => 'Baju',
        'BAJU SMK - UK. L' => 'Baju',
        'CELANA SMK' => 'Celana',
        'ROK SMK' => 'Rok',
        'TAS SEKOLAH' => 'Tas',
        'SEPATU - UK. 40' => 'Sepatu',
        'DASI SMK' => 'Dasi',
        'TOPI SMK' => 'Topi',
        'KAOS KAKI SMK' => 'Kaos Kaki',
        'SABUK SMK' => 'Sabuk',
        'JILBAB SMK' => 'Jilbab',
        'BAJU SERAGAM SMP - UK. M' => 'Baju Nasional',
        'CELANA SMP - UK. M' => 'Celana Nasional',
        'BAJU OLAHRAGA - M - SMPN 1' => 'Baju Olahraga',
        'CELANA OLAHRAGA - M - SMPN 1' => 'Celana Olahraga',
        'BAJU BATIK SMP - UK. M' => 'Batik',
        'ROMPI BATIK SMP - UK. M' => 'Rompi',
        'GAMIS PUTRA - UK. M' => 'Gamis',
        'TAS SEKOLAH BARU' => 'Tas Sekolah',
        'TAS SPUNBOND' => 'Tas Spunbond',
    ];

    private User $admin;

    private int $kurirId;

    private array $barangIds = [];

    private array $kategoriIds = [];

    private array $kotaIds = [];

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        $this->admin = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => 'admin_uji',
            'email' => 'admin@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('superadmin');

        $this->kurirId = DB::table('kurirs')->insertGetId([
            'nama_kurir' => 'Kurir Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------------
    // Hitungan
    // ---------------------------------------------------------------------

    public function test_barang_dikelompokkan_menurut_kategorinya(): void
    {
        $this->buatOrder('SMKN 1', [
            'BAJU SMK - UK. M' => 10, 'CELANA SMK' => 5, 'ROK SMK' => 3,
            'TAS SEKOLAH' => 7,
            'SEPATU - UK. 40' => 4,
            'DASI SMK' => 2, 'TOPI SMK' => 1, 'KAOS KAKI SMK' => 6, 'SABUK SMK' => 8, 'JILBAB SMK' => 9,
            'BARANG TANPA KATEGORI' => 1,
        ]);

        $this->assertSame(
            ['seragam' => 18, 'aksesoris' => 27, 'tas' => 7, 'sepatu' => 4, 'total' => 56],
            array_map(fn (array $angka) => $angka['order'], $this->rekapSekolah('SMKN 1')['kelompok'])
        );
    }

    public function test_kategori_pakaian_baru_termasuk_seragam(): void
    {
        $this->buatOrder('SMPN 1', [
            'BAJU SERAGAM SMP - UK. M' => 1, 'CELANA SMP - UK. M' => 2,
            'BAJU OLAHRAGA - M - SMPN 1' => 3, 'CELANA OLAHRAGA - M - SMPN 1' => 4,
            'BAJU BATIK SMP - UK. M' => 5, 'ROMPI BATIK SMP - UK. M' => 6,
            'TAS SEKOLAH' => 7,
        ]);

        $this->assertSame(
            ['seragam' => 21, 'aksesoris' => 0, 'tas' => 7, 'sepatu' => 0, 'total' => 28],
            array_map(fn (array $angka) => $angka['order'], $this->rekapSekolah('SMPN 1')['kelompok'])
        );
    }

    public function test_kategori_seragam_hasil_pemisahan_tetap_masuk_kelompok_seragam(): void
    {
        $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10, 'CELANA SMK' => 5]);
        foreach (['Baju' => 'Baju Seragam', 'Celana' => 'Celana Seragam'] as $lama => $baru) {
            DB::table('kategori_barangs')->where('nama_kategori_barang', $lama)->update(['nama_kategori_barang' => $baru]);
        }

        $this->assertSame(15, $this->rekapSekolah('SMKN 1')['kelompok']['seragam']['order']);
        $this->assertSame(0, $this->rekapSekolah('SMKN 1')['kelompok']['aksesoris']['order']);
    }

    public function test_gamis_dan_kategori_tas_baru_masuk_kelompok_yang_sesuai(): void
    {
        $this->buatOrder('SMPN 1', [
            'GAMIS PUTRA - UK. M' => 2, 'TAS SEKOLAH BARU' => 3, 'TAS SPUNBOND' => 4,
        ]);

        $this->assertSame(
            ['seragam' => 2, 'aksesoris' => 0, 'tas' => 7, 'sepatu' => 0, 'total' => 9],
            array_map(fn (array $angka) => $angka['order'], $this->rekapSekolah('SMPN 1')['kelompok'])
        );
    }

    public function test_pemisahan_kategori_batik_mempertahankan_progres_transaksi_lama(): void
    {
        $this->kategoriIds['Batik'] = DB::table('kategori_barangs')->where('nama_kategori_barang', 'Batik')
            ->whereNull('penyedia_id')->whereNull('deleted_at')->value('id') ?? $this->kategori('Batik');
        $pria = 'PRIA - BAJU BATIK SMP - UK. M';
        $wanita = 'WANITA - BAJU BATIK SMP - UK. M';
        $umum = 'BAJU BATIK SMP - UK. M';
        $order = $this->buatOrder('SMPN 1', [$pria => 10, $wanita => 8, $umum => 2]);
        DB::table('barangs')->whereIn('id', [$this->barang($pria), $this->barang($wanita)])
            ->update(['kategori_barang_id' => $this->kategori('Batik')]);
        $this->suratJalan($order, [$this->sorting($order, [$pria => 4, $wanita => 3, $umum => 2])]);
        $this->sorting($order, [$pria => 2, $wanita => 1]);
        $sebelum = $this->rekapSekolah('SMPN 1')['kelompok'];
        $tabelTransaksi = ['customer_orders', 'customer_order_barangs', 'pengeluarans', 'pengeluaran_barangs',
            'surat_jalan_customers', 'surat_jalan_customer_pengeluaran'];
        $snapshot = fn () => array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), $tabelTransaksi);
        $transaksiSebelum = $snapshot();

        $seeder = new PisahkanKategoriBatikSeeder;
        $this->assertSame(2, $seeder->terapkan()['barang_diubah']);
        $this->assertSame(0, $seeder->terapkan()['barang_diubah']);

        $sesudah = $this->rekapSekolah('SMPN 1')['kelompok'];
        $this->assertSame(['order' => 20, 'sorting' => 12, 'sj' => 9], $this->angka($sesudah['seragam']));
        $this->assertSame(['order' => 0, 'sorting' => 0, 'sj' => 0], $this->angka($sesudah['aksesoris']));
        $this->assertSame($sebelum, $sesudah);
        $this->assertSame($transaksiSebelum, $snapshot());
    }

    public function test_sorting_dan_surat_jalan_dihitung_tanpa_melihat_verifikasi(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 4])]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 3], verified: false)], verified: false);
        $this->sorting($order, ['TAS SEKOLAH' => 2], verified: false);
        // Sorting yang dihapus tidak dihitung, dan sorting yang surat jalannya dihapus belum jadi SJ.
        $sortingDihapus = $this->sorting($order, ['BAJU SMK - UK. M' => 1]);
        DB::table('pengeluarans')->where('id', $sortingDihapus)->update(['deleted_at' => now()]);
        $sjDihapus = $this->suratJalan($order, [$this->sorting($order, ['TAS SEKOLAH' => 1])]);
        DB::table('surat_jalan_customers')->where('id', $sjDihapus)->update(['deleted_at' => now()]);

        $kelompok = $this->rekapSekolah('SMKN 1')['kelompok'];

        $this->assertSame(['order' => 10, 'sorting' => 7, 'sj' => 7], $this->angka($kelompok['seragam']));
        $this->assertSame(['order' => 5, 'sorting' => 3, 'sj' => 0], $this->angka($kelompok['tas']));
        $this->assertSame(['order' => 15, 'sorting' => 10, 'sj' => 7], $this->angka($kelompok['total']));
    }

    public function test_warna_merah_kuning_dan_putih(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5, 'SEPATU - UK. 40' => 3]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 10])]);
        $this->sorting($order, ['TAS SEKOLAH' => 2]);

        $belumSj = $this->buatOrder('SMKN 2', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($belumSj, ['BAJU SMK - UK. M' => 10]);

        $this->buatOrder('SMKN 3', ['BAJU SMK - UK. M' => 10]);

        // Seragam klop, tas baru sebagian disortir, sepatu belum disentuh, aksesoris tidak dipesan.
        $this->assertSame(
            ['seragam' => 'putih', 'aksesoris' => 'putih', 'tas' => 'kuning', 'sepatu' => 'merah', 'total' => 'kuning'],
            $this->warna($this->rekapSekolah('SMKN 1'))
        );
        // Sudah disortir semua tapi belum dibuatkan surat jalan: masih kuning.
        $this->assertSame('kuning', $this->warna($this->rekapSekolah('SMKN 2'))['seragam']);
        $this->assertSame('merah', $this->warna($this->rekapSekolah('SMKN 3'))['total']);
    }

    public function test_jumlah_sama_tapi_ukuran_tertukar_tetap_kuning(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 5, 'BAJU SMK - UK. L' => 5, 'TAS SEKOLAH' => 2]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 7, 'BAJU SMK - UK. L' => 3, 'TAS SEKOLAH' => 2])]);

        $kelompok = $this->rekapSekolah('SMKN 1')['kelompok'];

        $this->assertSame(['order' => 10, 'sorting' => 10, 'sj' => 10], $this->angka($kelompok['seragam']));
        $this->assertSame(['kuning', true], [$kelompok['seragam']['warna'], $kelompok['seragam']['tertukar']]);
        $this->assertSame(['kuning', true], [$kelompok['total']['warna'], $kelompok['total']['tertukar']]);
        $this->assertSame(['putih', false], [$kelompok['tas']['warna'], $kelompok['tas']['tertukar']]);

        $this->halaman()->assertSee('Jumlahnya sama, tapi ada ukuran/barang yang tidak sesuai order');
    }

    public function test_varian_dihitung_di_level_terkecil(): void
    {
        $order = $this->buatOrder('SMKN 1', []);
        $bajuId = $this->barang('BAJU SMK - UK. M');
        $induk = $this->barisOrder($order, $bajuId, 10);
        $this->barisOrder($order, $bajuId, 4, $induk);
        $this->barisOrder($order, $bajuId, 6, $induk);

        $pengeluaranId = $this->pengeluaran($order);
        $akar = $this->barisSorting($pengeluaranId, $bajuId, 10, $induk);
        $this->barisSorting($pengeluaranId, $bajuId, 4, null, $akar);
        $this->barisSorting($pengeluaranId, $bajuId, 6, null, $akar);
        $this->suratJalan($order, [$pengeluaranId]);

        $seragam = $this->rekapSekolah('SMKN 1')['kelompok']['seragam'];

        $this->assertSame(['order' => 10, 'sorting' => 10, 'sj' => 10], $this->angka($seragam));
        $this->assertSame('putih', $seragam['warna']);
    }

    public function test_anak_terhapus_membuat_qty_induk_tetap_dihitung(): void
    {
        $order = $this->buatOrder('SMKN 1', []);
        $barangId = $this->barang('BAJU SMK - UK. M');
        $indukOrder = $this->barisOrder($order, $barangId, 10);
        $anakOrder = $this->barisOrder($order, $barangId, 99, $indukOrder);
        DB::table('customer_order_barangs')->where('id', $anakOrder)->update(['deleted_at' => now()]);

        $pengeluaranId = $this->pengeluaran($order);
        $indukSorting = $this->barisSorting($pengeluaranId, $barangId, 10, $indukOrder);
        $anakSorting = $this->barisSorting($pengeluaranId, $barangId, 99, null, $indukSorting);
        DB::table('pengeluaran_barangs')->where('id', $anakSorting)->update(['deleted_at' => now()]);
        $this->suratJalan($order, [$pengeluaranId]);

        $seragam = $this->rekapSekolah('SMKN 1')['kelompok']['seragam'];
        $this->assertSame(['order' => 10, 'sorting' => 10, 'sj' => 10], $this->angka($seragam));
        $this->assertSame('putih', $seragam['warna']);
    }

    public function test_campuran_anak_aktif_terhapus_dan_tiga_tingkat_tetap_tepat(): void
    {
        $order = $this->buatOrder('SMKN 1', []);
        $barangId = $this->barang('BAJU SMK - UK. M');
        $akarOrder = $this->barisOrder($order, $barangId, 20);
        $tengahOrder = $this->barisOrder($order, $barangId, 8, $akarOrder);
        $daunOrder = $this->barisOrder($order, $barangId, 3, $tengahOrder);
        $this->barisOrder($order, $barangId, 5, $akarOrder);
        $hapusOrder = $this->barisOrder($order, $barangId, 99, $akarOrder);
        DB::table('customer_order_barangs')->where('id', $hapusOrder)->update(['deleted_at' => now()]);

        $pengeluaranId = $this->pengeluaran($order);
        $akarSorting = $this->barisSorting($pengeluaranId, $barangId, 20, $akarOrder);
        $tengahSorting = $this->barisSorting($pengeluaranId, $barangId, 8, $tengahOrder, $akarSorting);
        $daunSorting = $this->barisSorting($pengeluaranId, $barangId, 3, $daunOrder, $tengahSorting);
        $this->barisSorting($pengeluaranId, $barangId, 5, null, $akarSorting);
        $hapusSorting = $this->barisSorting($pengeluaranId, $barangId, 99, null, $akarSorting);
        DB::table('pengeluaran_barangs')->where('id', $hapusSorting)->update(['deleted_at' => now()]);
        $this->suratJalan($order, [$pengeluaranId]);

        $seragam = fn () => $this->rekapSekolah('SMKN 1')['kelompok']['seragam'];
        $this->assertSame(['order' => 8, 'sorting' => 8, 'sj' => 8], $this->angka($seragam()));

        DB::table('customer_order_barangs')->where('id', $daunOrder)->update(['deleted_at' => now()]);
        DB::table('pengeluaran_barangs')->where('id', $daunSorting)->update(['deleted_at' => now()]);
        $this->assertSame(['order' => 13, 'sorting' => 13, 'sj' => 13], $this->angka($seragam()));

        DB::table('customer_order_barangs')->where('id', $tengahOrder)->update(['deleted_at' => now()]);
        DB::table('pengeluaran_barangs')->where('id', $tengahSorting)->update(['deleted_at' => now()]);
        $this->assertSame(['order' => 5, 'sorting' => 5, 'sj' => 5], $this->angka($seragam()));
        $this->assertSame('putih', $seragam()['warna']);
    }

    public function test_varian_tertukar_tetap_kuning_walau_total_qty_sama(): void
    {
        $order = $this->buatOrder('SMKN 1', []);
        $barangId = $this->barang('BAJU SMK - UK. M');
        $varianM = DB::table('barang_varians')->insertGetId([
            'barang_id' => $barangId, 'nama_varian' => 'M', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $varianL = DB::table('barang_varians')->insertGetId([
            'barang_id' => $barangId, 'nama_varian' => 'L', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $akarOrder = $this->barisOrder($order, $barangId, 10);
        $orderM = $this->barisOrder($order, $barangId, 4, $akarOrder);
        $orderL = $this->barisOrder($order, $barangId, 6, $akarOrder);
        DB::table('customer_order_barangs')->where('id', $orderM)->update(['barang_varian_id' => $varianM]);
        DB::table('customer_order_barangs')->where('id', $orderL)->update(['barang_varian_id' => $varianL]);

        $pengeluaranId = $this->pengeluaran($order);
        $akarSorting = $this->barisSorting($pengeluaranId, $barangId, 10, $akarOrder);
        $sortingM = $this->barisSorting($pengeluaranId, $barangId, 6, $orderM, $akarSorting);
        $sortingL = $this->barisSorting($pengeluaranId, $barangId, 4, $orderL, $akarSorting);
        DB::table('pengeluaran_barangs')->where('id', $sortingM)->update(['barang_varian_id' => $varianM]);
        DB::table('pengeluaran_barangs')->where('id', $sortingL)->update(['barang_varian_id' => $varianL]);
        $this->suratJalan($order, [$pengeluaranId]);

        $seragam = $this->rekapSekolah('SMKN 1')['kelompok']['seragam'];
        $this->assertSame(['order' => 10, 'sorting' => 10, 'sj' => 10], $this->angka($seragam));
        $this->assertSame(['kuning', true], [$seragam['warna'], $seragam['tertukar']]);
    }

    public function test_surat_jalan_lama_tanpa_pivot_tetap_dihitung(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10]);
        $sortingLama = $this->sorting($order, ['BAJU SMK - UK. M' => 4]);
        $this->suratJalanLama($order, DB::table('pengeluaran_barangs')->where('pengeluaran_id', $sortingLama)->value('id'));
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 6])]);

        $this->assertSame(['order' => 10, 'sorting' => 10, 'sj' => 10], $this->angka($this->rekapSekolah('SMKN 1')['kelompok']['seragam']));
    }

    // ---------------------------------------------------------------------
    // Halaman dan filter
    // ---------------------------------------------------------------------

    public function test_halaman_menampilkan_angka_berwarna_dan_menu(): void
    {
        $order = $this->buatOrder('SMKN 1 Tenggarong', [
            'BAJU SMK - UK. M' => 1000, 'DASI SMK' => 1000, 'TAS SEKOLAH' => 1000, 'SEPATU - UK. 40' => 3000,
        ], kota: 'Kutai Kartanegara');
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 100, 'SEPATU - UK. 40' => 100])]);
        $this->sorting($order, ['BAJU SMK - UK. M' => 900, 'SEPATU - UK. 40' => 900]);

        $this->halaman()
            ->assertSee('<p>Laporan Progres</p>', false)
            ->assertSeeInOrder(['Nama Sekolah', 'Seragam', 'Aksesoris', 'Tas', 'Sepatu', 'Total'])
            ->assertSee('Menampilkan 1 dari 1 sekolah')
            ->assertSeeInOrder([
                'SMKN 1 Tenggarong', 'Kutai Kartanegara',
                // Seragam 1.000 / 1.000 / 100: kuning.
                '<td class="angka sel-kuning">1.000</td>', '1.000', '<td class="angka sel-kuning akhir-kelompok">100</td>',
                // Aksesoris dan tas belum disortir: merah.
                '<td class="angka sel-merah">1.000</td>', '<td class="angka sel-merah akhir-kelompok">0</td>',
                '<td class="angka sel-merah">1.000</td>', '<td class="angka sel-merah akhir-kelompok">0</td>',
                // Sepatu 3.000 / 1.000 / 100: kuning.
                '<td class="angka sel-kuning">3.000</td>', '1.000', '<td class="angka sel-kuning akhir-kelompok">100</td>',
                '<td class="angka sel-kuning kolom-total">6.000</td>', '2.000', '<td class="angka sel-kuning kolom-total akhir-kelompok">200</td>',
            ], false);
    }

    public function test_filter_warna_per_kelompok_beserta_jumlahnya(): void
    {
        // Seragam: A merah, B kuning, C putih. Tas: A merah, B putih, C kuning.
        $this->buatOrder('SMK A', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $b = $this->buatOrder('SMK B', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->suratJalan($b, [$this->sorting($b, ['BAJU SMK - UK. M' => 4, 'TAS SEKOLAH' => 5])]);
        $c = $this->buatOrder('SMK C', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->suratJalan($c, [$this->sorting($c, ['BAJU SMK - UK. M' => 10])]);
        $this->sorting($c, ['TAS SEKOLAH' => 1]);

        $semua = $this->halaman();
        $this->assertSame(['SMK A', 'SMK B', 'SMK C'], $this->namaSekolah($semua));
        $this->assertSame(['semua' => 3, 'merah' => 1, 'kuning' => 1, 'putih' => 1], $semua->viewData('jumlahWarna')['seragam']);

        $this->assertSame(['SMK B'], $this->namaSekolah($this->halaman(['warna' => ['seragam' => 'kuning']])));
        $this->assertSame(['SMK C'], $this->namaSekolah($this->halaman(['warna' => ['tas' => 'kuning']])));
        $this->assertSame([], $this->namaSekolah($this->halaman(['warna' => ['seragam' => 'kuning', 'tas' => 'merah']])));

        // Angka satu kelompok mengikuti filter kelompok lain, bukan filternya sendiri.
        $tersaring = $this->halaman(['warna' => ['seragam' => 'putih']]);
        $this->assertSame(['semua' => 3, 'merah' => 1, 'kuning' => 1, 'putih' => 1], $tersaring->viewData('jumlahWarna')['seragam']);
        $this->assertSame(['semua' => 1, 'merah' => 0, 'kuning' => 1, 'putih' => 0], $tersaring->viewData('jumlahWarna')['tas']);
        $tersaring->assertSee('Menampilkan 1 dari 3 sekolah');

        // Kelompok atau warna yang tidak dikenal diabaikan.
        $this->assertSame(['SMK A', 'SMK B', 'SMK C'], $this->namaSekolah($this->halaman(['warna' => ['seragam' => 'biru', 'lain' => 'merah']])));
    }

    public function test_cari_nama_sekolah_dan_saring_kabupaten_kota(): void
    {
        $this->buatOrder('SMKN 1 TENGGARONG', ['BAJU SMK - UK. M' => 1], kota: 'Kutai Kartanegara');
        $this->buatOrder('SMKN 2 TENGGARONG', ['BAJU SMK - UK. M' => 1], kota: 'Kutai Kartanegara');
        $this->buatOrder('SMKN 1 SAMARINDA', ['BAJU SMK - UK. M' => 1], kota: 'Kota Samarinda');
        $this->kota('Berau');

        // Pilihan kabupaten/kota hanya yang punya sekolah dengan order.
        $this->assertSame(['Kota Samarinda', 'Kutai Kartanegara'], $this->halaman()->viewData('kotas')->pluck('nama_kota')->all());

        $this->assertSame(['SMKN 1 SAMARINDA', 'SMKN 1 TENGGARONG'], $this->namaSekolah($this->halaman(['search' => 'smkn 1'])));
        $this->assertSame(
            ['SMKN 1 TENGGARONG', 'SMKN 2 TENGGARONG'],
            $this->namaSekolah($this->halaman(['kota_id' => $this->kota('Kutai Kartanegara')]))
        );
        $this->assertSame(
            ['SMKN 2 TENGGARONG'],
            $this->namaSekolah($this->halaman(['search' => 'smkn 2', 'kota_id' => $this->kota('Kutai Kartanegara')]))
        );
    }

    public function test_sekolah_diurut_abjad_dengan_angka_sebagai_angka(): void
    {
        foreach (['SMK-SPP Negeri Samarinda', 'SMK Negeri 10 Samarinda', 'SMK AL-QURAN', 'SMK Negeri 2 Samarinda', 'SMK AL IKHLAS'] as $nama) {
            $this->buatOrder($nama, ['BAJU SMK - UK. M' => 1]);
        }

        $this->assertSame(
            ['SMK AL IKHLAS', 'SMK AL-QURAN', 'SMK Negeri 2 Samarinda', 'SMK Negeri 10 Samarinda', 'SMK-SPP Negeri Samarinda'],
            $this->namaSekolah($this->halaman())
        );
    }

    public function test_order_sekolah_yang_sama_jadi_satu_baris_dan_order_terhapus_diabaikan(): void
    {
        $pertama = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10]);
        $this->buatOrder('SMKN 1', ['TAS SEKOLAH' => 4], customerId: $pertama['customer_id']);
        $dihapus = $this->buatOrder('SMKN 1', ['SEPATU - UK. 40' => 9], customerId: $pertama['customer_id']);
        DB::table('customer_orders')->where('id', $dihapus['order_id'])->update(['deleted_at' => now()]);

        $baris = $this->halaman()->viewData('baris');

        $this->assertCount(1, $baris);
        $this->assertSame(
            ['seragam' => 10, 'aksesoris' => 0, 'tas' => 4, 'sepatu' => 0, 'total' => 14],
            array_map(fn (array $angka) => $angka['order'], $baris[0]['kelompok'])
        );
    }

    // ---------------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------------

    private function halaman(array $query = []): TestResponse
    {
        return $this->actingAs($this->admin)
            ->get(route('laporan_progres.index', $query))
            ->assertOk();
    }

    /** Baris laporan satu sekolah, dihitung langsung dari service untuk semua order. */
    private function rekapSekolah(string $nama): array
    {
        return app(LaporanProgresService::class)
            ->rekap(DB::table('customer_orders')->pluck('id'))
            ->firstWhere('sekolah', $nama);
    }

    private function namaSekolah(TestResponse $response): array
    {
        return $response->viewData('baris')->pluck('sekolah')->all();
    }

    private function angka(array $kelompok): array
    {
        return array_intersect_key($kelompok, array_flip(['order', 'sorting', 'sj']));
    }

    private function warna(array $baris): array
    {
        return array_map(fn (array $kelompok) => $kelompok['warna'], $baris['kelompok']);
    }

    private function buatOrder(string $namaSekolah, array $qtyOrder, ?string $kota = null, ?int $customerId = null): array
    {
        $customerId ??= DB::table('customers')->insertGetId([
            'nama_customer' => $namaSekolah,
            'kota_id' => $kota === null ? null : $this->kota($kota),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_orders')->insertGetId([
            'nomor' => 'CO-UJI-'.(++$this->urut),
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $namaSekolah,
            // Order belum diverifikasi tetap ikut laporan.
            'is_verified' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order = ['customer_id' => $customerId, 'order_id' => $orderId, 'nama' => $namaSekolah, 'lines' => []];
        foreach ($qtyOrder as $nama => $qty) {
            $order['lines'][$nama] = $this->barisOrder($order, $this->barang($nama), $qty);
        }

        return $order;
    }

    private function barisOrder(array $order, int $barangId, int $qty, ?int $parentId = null): int
    {
        return DB::table('customer_order_barangs')->insertGetId([
            'customer_order_id' => $order['order_id'],
            'barang_id' => $barangId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barang(string $nama): int
    {
        return $this->barangIds[$nama] ??= DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-'.(count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'satuan' => 'pcs',
            'kategori_barang_id' => isset(self::KATEGORI_BARANG[$nama]) ? $this->kategori(self::KATEGORI_BARANG[$nama]) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kategori(string $nama): int
    {
        return $this->kategoriIds[$nama] ??= DB::table('kategori_barangs')->insertGetId([
            'nama_kategori_barang' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function kota(string $nama): int
    {
        return $this->kotaIds[$nama] ??= DB::table('kotas')->insertGetId([
            'nama_kota' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Satu sorting (pengeluaran) untuk order; barang yang tidak ada di order tidak punya baris order. */
    private function sorting(array $order, array $qty, bool $verified = true): int
    {
        $pengeluaranId = $this->pengeluaran($order, $verified);
        foreach ($qty as $nama => $jumlah) {
            $this->barisSorting($pengeluaranId, $this->barang($nama), $jumlah, $order['lines'][$nama] ?? null);
        }

        return $pengeluaranId;
    }

    private function pengeluaran(array $order, bool $verified = true): int
    {
        return DB::table('pengeluarans')->insertGetId([
            'nomor' => 'OUT-UJI-'.(++$this->urut),
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => '2026-09-10',
            'is_verified' => $verified ? 1 : 0,
            'jumlah_koli' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barisSorting(int $pengeluaranId, int $barangId, int $qty, ?int $customerOrderBarangId, ?int $parentId = null): int
    {
        return DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $pengeluaranId,
            'customer_order_barang_id' => $customerOrderBarangId,
            'barang_id' => $barangId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function suratJalan(array $order, array $pengeluaranIds, bool $verified = true): int
    {
        $id = $this->barisSuratJalan($order, [
            'customer_order_id' => $order['order_id'],
            'status_pengiriman' => $verified ? 'verified' : null,
            'is_verifikasi' => $verified ? 1 : 0,
        ]);
        foreach ($pengeluaranIds as $pengeluaranId) {
            DB::table('surat_jalan_customer_pengeluaran')->insert([
                'surat_jalan_customer_id' => $id,
                'pengeluaran_id' => $pengeluaranId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $id;
    }

    /** Surat jalan lama: tanpa id order dan tanpa pivot, hanya menunjuk satu baris pengeluaran. */
    private function suratJalanLama(array $order, int $pengeluaranBarangId): int
    {
        return $this->barisSuratJalan($order, [
            'customer_order_id' => null,
            'pengeluaran_barang_id' => $pengeluaranBarangId,
            'status_pengiriman' => 'verified',
        ]);
    }

    private function barisSuratJalan(array $order, array $kolom): int
    {
        return DB::table('surat_jalan_customers')->insertGetId(array_merge([
            'nomor_surat_jalan' => 'SJC-UJI-'.str_pad((string) (++$this->urut), 4, '0', STR_PAD_LEFT),
            'tanggal' => '2026-09-10',
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO-UJI',
            'kurir_id' => $this->kurirId,
            'nama_kurir' => 'Kurir Uji',
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ], $kolom));
    }
}
