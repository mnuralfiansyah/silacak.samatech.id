<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\User;
use App\Services\LaporanSortingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Menu Laporan Sorting (Kategori Barang dan Sekolah) dan panel Progres Sorting di
 * Dashboard. Semua angka dihitung oleh LaporanSortingService, jadi harus sama di
 * ketiga tempat.
 */
class LaporanSortingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private array $kategoriIds = [];

    private array $barangIds = [];

    private array $kotaIds = [];

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        $this->admin = $this->user('admin_uji');
        $this->admin->assignRole('superadmin');
    }

    // ---------------------------------------------------------------------
    // Hitungan
    // ---------------------------------------------------------------------

    public function test_paket_mengikuti_bast_dan_kategori_lain_masuk_seragam(): void
    {
        foreach ([
            'Baju Seragam' => 'seragam', 'Topi' => 'seragam', 'Gamis' => 'seragam', 'Bet Sekolah' => 'seragam',
            'Kategori Baru' => 'seragam', null => 'seragam',
            'Tas' => 'tas', 'Tas Sekolah' => 'tas', ' TAS SPUNBOND ' => 'tas',
            'Sepatu' => 'sepatu', 'Alat Tulis Sekolah' => 'alat_tulis', 'alat tulis' => 'alat_tulis',
        ] as $kategori => $paket) {
            $this->assertSame($paket, LaporanSortingService::paketKategori($kategori === '' ? null : $kategori), (string) $kategori);
        }

        $order = $this->buatOrder('SMKN 1', [
            'Baju Seragam' => ['BAJU M' => 3], 'Jilbab' => ['JILBAB' => 2], '' => ['BARANG LAMA' => 1],
            'Tas Sekolah' => ['TAS' => 4], 'Tas Spunbond' => ['SPUNBOND' => 5],
            'Sepatu' => ['SEPATU 40' => 6], 'Alat Tulis Sekolah' => ['ALAT TULIS' => 7],
        ]);
        $this->sorting($order, ['Tas Spunbond' => ['SPUNBOND' => 5]]);

        $paket = $this->sekolah('SMKN 1')['paket'];
        $this->assertSame([6, 9, 6, 7], [$paket['seragam']['order'], $paket['tas']['order'], $paket['sepatu']['order'], $paket['alat_tulis']['order']]);
        $this->assertSame(['belum', 'sebagian', 'belum', 'belum'], array_column($paket, 'status'));
        $this->assertArrayHasKey(LaporanSortingService::TANPA_KATEGORI, $this->sekolah('SMKN 1')['kategori']);
    }

    public function test_sisa_dihitung_per_barang_dan_ukuran(): void
    {
        $order = $this->buatOrder('SMKN 1', []);
        $barangId = $this->barang('Baju Seragam', 'BAJU');
        [$m, $l] = [$this->varian($barangId, 'M'), $this->varian($barangId, 'L')];
        $induk = $this->barisOrder($order, $barangId, 10);
        $this->barisOrder($order, $barangId, 4, $induk, $m);
        $this->barisOrder($order, $barangId, 6, $induk, $l);
        // Ukuran M lebih 2, ukuran L kurang 2: totalnya 10 = 10, tapi masih ada sisa 2.
        $pengeluaran = $this->pengeluaran($order);
        $indukSorting = $this->barisSorting($pengeluaran, $barangId, 10);
        $this->barisSorting($pengeluaran, $barangId, 6, $indukSorting, $m);
        $this->barisSorting($pengeluaran, $barangId, 4, $indukSorting, $l);

        $seragam = $this->sekolah('SMKN 1')['paket']['seragam'];
        $this->assertSame(['order' => 10, 'sorting' => 10, 'sudah' => 8, 'sisa' => 2, 'lebih' => 2, 'status' => 'sebagian'], $seragam);

        $sekolah = $this->halaman('laporan_sorting.sekolah');
        $sel = $this->sel($sekolah, 'SMKN 1', 'seragam');
        $this->assertStringContainsString('<b>8</b> / 10', $sel);
        $this->assertStringContainsString('Sisa 2', $sel);
        $this->assertStringContainsString('sorting lebih 2', $sel);
        $this->assertStringContainsString('sorting lebih 2', $this->barisKategori($this->halaman('laporan_sorting.kategori'), 'Baju Seragam'));
    }

    public function test_level_terkecil_data_terhapus_dan_sorting_belum_verifikasi(): void
    {
        $order = $this->buatOrder('SMKN 1', [
            'Baju Seragam' => ['BAJU M' => 10, 'BAJU L' => 6],
            'Sepatu' => ['SEPATU 40' => 5],
            'Tas Sekolah' => ['TAS' => 8],
        ]);
        // Varian: induk 4 punya anak 1 + 3, yang dihitung 4, bukan 8.
        $topi = $this->barang('Topi', 'TOPI');
        $induk = $this->barisOrder($order, $topi, 4);
        $this->barisOrder($order, $topi, 1, $induk);
        $this->barisOrder($order, $topi, 3, $induk);
        // Baris order yang dihapus tidak ikut.
        $hapus = $this->barisOrder($order, $topi, 50);
        DB::table('customer_order_barangs')->where('id', $hapus)->update(['deleted_at' => now()]);
        // Induk yang semua anaknya dihapus dihitung sebagai baris terkecil.
        $dasi = $this->barang('Dasi', 'DASI');
        $indukDasi = $this->barisOrder($order, $dasi, 2);
        $anakDasi = $this->barisOrder($order, $dasi, 99, $indukDasi);
        DB::table('customer_order_barangs')->where('id', $anakDasi)->update(['deleted_at' => now()]);

        $p1 = $this->sorting($order, ['Baju Seragam' => ['BAJU M' => 10, 'BAJU L' => 2]]);
        // Sorting belum diverifikasi tetap dihitung.
        $p2 = $this->sorting($order, ['Sepatu' => ['SEPATU 40' => 5]]);
        DB::table('pengeluarans')->where('id', $p2)->update(['is_verified' => 0]);
        // Dokumen sorting dan baris sorting yang dihapus tidak ikut.
        $p3 = $this->sorting($order, ['Tas Sekolah' => ['TAS' => 8]]);
        DB::table('pengeluarans')->where('id', $p3)->update(['deleted_at' => now()]);
        $baris = $this->barisSorting($p1, $this->barang('Baju Seragam', 'BAJU L'), 4);
        DB::table('pengeluaran_barangs')->where('id', $baris)->update(['deleted_at' => now()]);
        // Varian sorting: induk 4 dengan anak 1 + 2, jadi 3.
        $indukSorting = $this->barisSorting($p1, $topi, 4);
        $this->barisSorting($p1, $topi, 1, $indukSorting);
        $this->barisSorting($p1, $topi, 2, $indukSorting);

        // Order yang dihapus tidak ikut sama sekali.
        $terhapus = $this->buatOrder('SMKN TERHAPUS', ['Baju Seragam' => ['BAJU M' => 100]]);
        $this->sorting($terhapus, ['Baju Seragam' => ['BAJU M' => 100]]);
        DB::table('customer_orders')->where('id', $terhapus['order_id'])->update(['deleted_at' => now()]);

        $baris = $this->semuaSekolah();
        $this->assertSame(['SMKN 1'], $baris->pluck('sekolah')->all());
        $kategori = $baris->first()['kategori'];
        $this->assertSame([16, 12, 4], [$kategori['Baju Seragam']['order'], $kategori['Baju Seragam']['sudah'], $kategori['Baju Seragam']['sisa']]);
        $this->assertSame([4, 3, 1], [$kategori['Topi']['order'], $kategori['Topi']['sudah'], $kategori['Topi']['sisa']]);
        $this->assertSame([2, 0, 2], [$kategori['Dasi']['order'], $kategori['Dasi']['sudah'], $kategori['Dasi']['sisa']]);
        $this->assertSame([5, 5, 0], [$kategori['Sepatu']['order'], $kategori['Sepatu']['sudah'], $kategori['Sepatu']['sisa']]);
        $this->assertSame([8, 0, 8], [$kategori['Tas Sekolah']['order'], $kategori['Tas Sekolah']['sudah'], $kategori['Tas Sekolah']['sisa']]);
        $this->assertSame(['order' => 35, 'sudah' => 20, 'sisa' => 15], app(LaporanSortingService::class)->total($baris));
    }

    public function test_order_sekolah_yang_sama_digabung_dan_diurut_dengan_angka_sebagai_angka(): void
    {
        $sepuluh = $this->buatOrder('SMPN 10', ['Sepatu' => ['SEPATU 40' => 3]], siswa: 3);
        $this->buatOrder('SMPN 2', ['Sepatu' => ['SEPATU 40' => 4]], siswa: 4);
        // Order kedua untuk sekolah yang sama dijumlahkan, termasuk siswanya.
        $this->buatOrder('SMPN 10', ['Sepatu' => ['SEPATU 40' => 5]], customerId: $sepuluh['customer_id'], siswa: 5);

        $baris = $this->semuaSekolah();
        $this->assertSame(['SMPN 2', 'SMPN 10'], $baris->pluck('sekolah')->all());
        $this->assertSame([8, 8], [$baris[1]['siswa'], $baris[1]['paket']['sepatu']['order']]);
    }

    public function test_per_kategori_menghitung_sekolah_per_status_dan_urut_dari_yang_paling_lengkap(): void
    {
        $this->dataTigaSekolah();
        $layanan = app(LaporanSortingService::class);
        $paket = $layanan->perKategori($this->semuaSekolah());

        $this->assertSame([20, 13, 7], [$paket['seragam']['order'], $paket['seragam']['sudah'], $paket['seragam']['sisa']]);
        $this->assertSame(['lengkap' => 0, 'sebagian' => 2, 'belum' => 0, 'tidak' => 1], $paket['seragam']['sekolah']);
        $this->assertSame(['Baju Seragam', 'Topi'], array_keys($paket['seragam']['kategori']));
        $this->assertSame(['lengkap' => 1, 'sebagian' => 1, 'belum' => 0, 'tidak' => 1], $paket['seragam']['kategori']['Baju Seragam']['sekolah']);
        $this->assertSame(['lengkap' => 0, 'sebagian' => 0, 'belum' => 1, 'tidak' => 2], $paket['seragam']['kategori']['Topi']['sekolah']);
        $this->assertSame([5, 2, 3], [$paket['tas']['order'], $paket['tas']['sudah'], $paket['tas']['sisa']]);
        $this->assertSame(['lengkap' => 1, 'sebagian' => 0, 'belum' => 1, 'tidak' => 1], $paket['tas']['sekolah']);
        $this->assertSame([9, 5, 4], [$paket['sepatu']['order'], $paket['sepatu']['sudah'], $paket['sepatu']['sisa']]);
        $this->assertSame(['lengkap' => 1, 'sebagian' => 0, 'belum' => 1, 'tidak' => 1], $paket['sepatu']['sekolah']);
        $this->assertSame([0, ['lengkap' => 0, 'sebagian' => 0, 'belum' => 0, 'tidak' => 3], []], [$paket['alat_tulis']['order'], $paket['alat_tulis']['sekolah'], $paket['alat_tulis']['kategori']]);
        // Jumlah sekolah di setiap paket dan kategori selalu sama dengan jumlah sekolah.
        foreach ($paket as $data) {
            $this->assertSame(3, array_sum($data['sekolah']));
            foreach ($data['kategori'] as $kategori) {
                $this->assertSame(3, array_sum($kategori['sekolah']));
            }
        }
        $this->assertSame(['order' => 34, 'sudah' => 20, 'sisa' => 14], $layanan->total($this->semuaSekolah()));
    }

    public function test_teks_persen_mengikuti_aturan_kartu_status(): void
    {
        $this->assertSame('0', LaporanSortingService::teksPersen(0, 100));
        $this->assertSame('0', LaporanSortingService::teksPersen(5, 0));
        $this->assertSame('100', LaporanSortingService::teksPersen(4771, 4771));
        $this->assertSame('>99,9', LaporanSortingService::teksPersen(9538, 9542));
        $this->assertSame('<0,1', LaporanSortingService::teksPersen(1, 2000));
        $this->assertSame('33,1', LaporanSortingService::teksPersen(22055, 66565));
        $this->assertSame('7,9', LaporanSortingService::teksPersen(3758, 47665));
        $this->assertSame('86,9', LaporanSortingService::teksPersen(3988, 4587));
        $this->assertSame(100.0, LaporanSortingService::lebar(12, 10));
        $this->assertSame(0.0, LaporanSortingService::lebar(3, 0));
    }

    // ---------------------------------------------------------------------
    // Halaman Kategori Barang
    // ---------------------------------------------------------------------

    public function test_halaman_kategori_menampilkan_kartu_tabel_dan_tautan_sekolah(): void
    {
        $this->dataTigaSekolah();
        $halaman = $this->halaman('laporan_sorting.kategori');
        $html = $halaman->getContent();

        $this->assertSame(['order' => 34, 'sudah' => 20, 'sisa' => 14], $halaman->viewData('total'));
        $this->assertStringContainsString('20 dari 34 pcs sudah disortir', $html);

        // Kartu seperti Dashboard: angka besar = sudah disortir, lalu order, sisa, dan persen.
        $kartuSepatu = $this->kartuPaket($halaman, 'sepatu');
        $this->assertStringContainsString('href="' . e(route('laporan_sorting.sekolah', ['barang' => 'paket:sepatu'])) . '"', $kartuSepatu);
        $this->assertStringContainsString('class="kartu-status warna-paket-sepatu"', $kartuSepatu);
        $this->assertMatchesRegularExpression('~<span class="angka">5</span>.*<span class="judul">Sepatu</span>\s*<span class="jumlah-sekolah">disortir dari 9 pcs</span>.*<span>Sisa 4</span>\s*<span class="persen">55,6%</span>.*<span class="isi" style="width: 55\.5\d*%"></span>~s', $kartuSepatu);
        $this->assertStringContainsString('title="5 dari 9 pcs Sepatu sudah disortir, sisa 4 pcs. Sekolah: 1 lengkap, 0 sebagian, 1 belum. Klik untuk melihat sekolahnya."', $kartuSepatu);
        $this->assertStringContainsString('<span class="angka">13</span>', $this->kartuPaket($halaman, 'seragam'));
        $alatTulis = $this->kartuPaket($halaman, 'alat_tulis');
        $this->assertStringContainsString('<span class="angka">–</span>', $alatTulis);
        $this->assertStringContainsString('<span class="jumlah-sekolah">tidak dipesan</span>', $alatTulis);

        // Baris paket dan kategori: angka, persen, dan jumlah sekolah yang bisa diklik.
        $sepatu = $this->barisKategori($halaman, 'Sepatu');
        $this->assertSame(['9', '5', '4', '55,6%'], $this->angkaBaris($sepatu));
        $this->assertStringContainsString('href="' . e(route('laporan_sorting.sekolah', ['barang' => 'kategori:Sepatu', 'status' => 'lengkap'])) . '"', $sepatu);
        $this->assertStringContainsString('href="' . e(route('laporan_sorting.sekolah', ['barang' => 'kategori:Sepatu', 'status' => 'belum'])) . '"', $sepatu);
        $this->assertStringContainsString('<span class="chip-sekolah chip-sebagian nol">0 sebagian</span>', $sepatu);
        $this->assertSame(['20', '13', '7', '65,0%'], $this->angkaBaris($this->barisPaket($halaman, 'seragam')));
        $this->assertSame(['2', '0', '2', '0%'], $this->angkaBaris($this->barisKategori($halaman, 'Topi')));
        preg_match_all('~<tr data-kategori="([^"]+)">~', $html, $urutan);
        $this->assertSame(['Baju Seragam', 'Topi', 'Tas Sekolah', 'Sepatu'], $urutan[1]);
        $this->assertMatchesRegularExpression('~<tfoot>.*data-kolom="order">34</td>\s*<td class="angka" data-kolom="sudah">20</td>\s*<td class="angka" data-kolom="sisa">14</td>.*58,8%~s', $html);
    }

    public function test_kategori_yang_disortir_tapi_tidak_dipesan_tidak_diberi_persen(): void
    {
        $order = $this->buatOrder('SMKN 1', ['Baju Seragam' => ['BAJU M' => 10]]);
        $this->sorting($order, ['Baju Seragam' => ['BAJU M' => 10], 'Dasi' => ['DASI' => 1]]);

        $dasi = $this->barisKategori($this->halaman('laporan_sorting.kategori'), 'Dasi');
        $this->assertSame(['0', '0', '0'], array_slice($this->angkaBaris($dasi), 0, 3));
        $this->assertStringContainsString('– tidak ada di order', $dasi);
        $this->assertStringContainsString('sorting lebih 1', $dasi);
        // Dasi tidak dipesan, jadi bukan pilihan filter; nilai itu diabaikan.
        $this->assertSame('', $this->halaman('laporan_sorting.sekolah', ['barang' => 'kategori:Dasi'])->viewData('barang'));
    }

    public function test_filter_kota_di_halaman_kategori(): void
    {
        $this->buatOrder('SMKN SAMARINDA', ['Sepatu' => ['SEPATU 40' => 4]], kota: 'Kota Samarinda');
        $this->buatOrder('SMKN BALIKPAPAN', ['Sepatu' => ['SEPATU 40' => 6]], kota: 'Kota Balikpapan');
        $this->buatOrder('SMKN TANPA KOTA', ['Sepatu' => ['SEPATU 40' => 1]]);

        $semua = $this->halaman('laporan_sorting.kategori');
        $this->assertSame(['Kota Balikpapan', 'Kota Samarinda'], $semua->viewData('kotas')->pluck('nama_kota')->all());
        $this->assertSame(11, $semua->viewData('total')['order']);

        $samarinda = $this->halaman('laporan_sorting.kategori', ['kota_id' => $this->kotaIds['Kota Samarinda']]);
        $this->assertSame([1, 4], [$samarinda->viewData('jumlahSekolah'), $samarinda->viewData('total')['order']]);
        // Tautan ke halaman Sekolah membawa filter kota.
        $samarinda->assertSee(e(route('laporan_sorting.sekolah', ['barang' => 'paket:sepatu', 'kota_id' => $this->kotaIds['Kota Samarinda']])), false);
    }

    // ---------------------------------------------------------------------
    // Halaman Sekolah
    // ---------------------------------------------------------------------

    public function test_halaman_sekolah_tanpa_filter_menampilkan_semua_sekolah_dan_jumlahnya(): void
    {
        $this->dataTigaSekolah();
        $halaman = $this->halaman('laporan_sorting.sekolah');

        $this->assertSame(['SEKOLAH A', 'SEKOLAH B', 'SEKOLAH C'], $this->namaSekolah($halaman));
        $this->assertSame(['lengkap' => 1, 'sebagian' => 2, 'belum' => 0, 'tidak' => 0], $halaman->viewData('jumlahStatus'));
        $halaman->assertSee('Menampilkan 3 dari 3 sekolah');
        $halaman->assertDontSee('data-status="tidak"', false);

        $this->assertStringContainsString('<b>10</b> / 12', $this->sel($halaman, 'SEKOLAH A', 'seragam'));
        $this->assertStringContainsString('<i class="fas fa-check"></i> Lengkap', $this->sel($halaman, 'SEKOLAH A', 'sepatu'));
        $this->assertStringContainsString('Tidak memesan', $this->sel($halaman, 'SEKOLAH A', 'tas'));
        $this->assertMatchesRegularExpression('~88,2%\s*<div class="small text-danger">sisa 2 pcs</div>~', $this->sel($halaman, 'SEKOLAH A', 'total'));
        $this->assertMatchesRegularExpression('~100%\s*<div class="small text-success">lengkap</div>~', $this->sel($halaman, 'SEKOLAH C', 'total'));
        $this->assertMatchesRegularExpression('~<tfoot>.*data-kolom="seragam">13 / 20<div class="small">sisa 7</div>.*data-kolom="tas">2 / 5<div class="small">sisa 3</div>.*data-kolom="sepatu">5 / 9<div class="small">sisa 4</div>.*data-kolom="total">58,8%<div class="small">sisa 14</div>~s', $halaman->getContent());
    }

    public function test_filter_paket_dan_status_seperti_tautan_dari_halaman_kategori(): void
    {
        $this->dataTigaSekolah();
        $halaman = $this->halaman('laporan_sorting.sekolah', ['barang' => 'paket:sepatu', 'status' => 'belum']);

        $this->assertSame(['SEKOLAH B'], $this->namaSekolah($halaman));
        $this->assertSame(['lengkap' => 1, 'sebagian' => 0, 'belum' => 1, 'tidak' => 1], $halaman->viewData('jumlahStatus'));
        $halaman->assertSee('Menampilkan 1 dari 3 sekolah');
        $this->assertMatchesRegularExpression('~<a href="[^"]*" class="aktif " data-status="belum">~', $halaman->getContent());
        $this->assertMatchesRegularExpression('~<th class="kolom-pilih"><i class="fas fa-shoe-prints mr-1"></i>Sepatu</th>~', $halaman->getContent());
        $this->assertMatchesRegularExpression('~<option value="paket:sepatu" selected>~', $halaman->getContent());

        $this->assertSame(['SEKOLAH C'], $this->namaSekolah($this->halaman('laporan_sorting.sekolah', ['barang' => 'paket:sepatu', 'status' => 'tidak'])));
        $this->assertSame(['SEKOLAH A', 'SEKOLAH B'], $this->namaSekolah($this->halaman('laporan_sorting.sekolah', ['barang' => 'paket:seragam', 'status' => 'sebagian'])));
    }

    public function test_filter_kategori_menambah_kolom_kategori_itu(): void
    {
        $this->dataTigaSekolah();
        $halaman = $this->halaman('laporan_sorting.sekolah', ['barang' => 'kategori:Topi']);

        $this->assertSame(['lengkap' => 0, 'sebagian' => 0, 'belum' => 1, 'tidak' => 2], $halaman->viewData('jumlahStatus'));
        $halaman->assertSee('data-status="tidak"', false);
        $this->assertMatchesRegularExpression('~<th class="kolom-pilih"><i class="fas fa-filter mr-1"></i>Topi</th>~', $halaman->getContent());
        $this->assertStringContainsString('<b>0</b> / 2', $this->sel($halaman, 'SEKOLAH A', 'kategori'));
        $this->assertStringContainsString('Tidak memesan', $this->sel($halaman, 'SEKOLAH B', 'kategori'));
        $this->assertMatchesRegularExpression('~<tfoot>.*data-kolom="kategori">0 / 2<div class="small">sisa 2</div>~s', $halaman->getContent());
        $this->assertSame(['SEKOLAH B', 'SEKOLAH C'], $this->namaSekolah($this->halaman('laporan_sorting.sekolah', ['barang' => 'kategori:Topi', 'status' => 'tidak'])));
        // Pilihan barang: semua kategori yang dipesan, per paket.
        $this->assertSame(['seragam' => ['Baju Seragam', 'Topi'], 'tas' => ['Tas Sekolah'], 'sepatu' => ['Sepatu']], $halaman->viewData('pilihanKategori'));
    }

    public function test_cari_sekolah_dan_kota_di_halaman_sekolah(): void
    {
        $this->buatOrder('SMKN 1 SAMARINDA', ['Sepatu' => ['SEPATU 40' => 4]], kota: 'Kota Samarinda');
        $this->buatOrder('SMKN 2 SAMARINDA', ['Sepatu' => ['SEPATU 40' => 4]], kota: 'Kota Samarinda');
        $this->buatOrder('SMKN 1 BALIKPAPAN', ['Sepatu' => ['SEPATU 40' => 6]], kota: 'Kota Balikpapan');
        // Seperti data asli: nama sekolah hanya ada di data sekolah.
        DB::table('customer_orders')->update(['nama_customer' => null]);

        $this->assertSame(['SMKN 1 BALIKPAPAN', 'SMKN 1 SAMARINDA'], $this->namaSekolah($this->halaman('laporan_sorting.sekolah', ['search' => 'smkn 1'])));
        $kota = $this->halaman('laporan_sorting.sekolah', ['kota_id' => $this->kotaIds['Kota Samarinda']]);
        $this->assertSame(['SMKN 1 SAMARINDA', 'SMKN 2 SAMARINDA'], $this->namaSekolah($kota));
        $this->assertSame(2, $kota->viewData('jumlahSekolah'));
        $this->halaman('laporan_sorting.sekolah', ['search' => 'TIDAK ADA'])
            ->assertSee('Tidak ada sekolah yang cocok dengan filter.')
            ->assertDontSee('<tfoot>', false);
    }

    public function test_filter_aneh_di_url_diabaikan_tanpa_error(): void
    {
        $this->dataTigaSekolah();

        foreach ([
            ['barang' => ['x']],
            ['barang' => 'paket:tidak_ada'],
            ['barang' => 'kategori:Tidak Ada'],
            ['barang' => 'sembarang'],
            ['status' => 'hilang'],
            ['status' => ['belum']],
            ['kota_id' => ['1']],
            ['kota_id' => '-5'],
            ['search' => ['x']],
        ] as $query) {
            $halaman = $this->halaman('laporan_sorting.sekolah', $query);
            $this->assertSame([3, '', ''], [$halaman->viewData('baris')->count(), $halaman->viewData('barang'), $halaman->viewData('status')], json_encode($query));
            $this->assertSame(3, $this->halaman('laporan_sorting.kategori', $query)->viewData('jumlahSekolah'), json_encode($query));
        }
    }

    public function test_halaman_tanpa_order_tidak_error(): void
    {
        $kategori = $this->halaman('laporan_sorting.kategori');
        $this->assertSame(['order' => 0, 'sudah' => 0, 'sisa' => 0], $kategori->viewData('total'));
        $this->halaman('laporan_sorting.sekolah')->assertSee('Tidak ada sekolah yang cocok dengan filter.');
        $this->dashboard($this->admin)->assertSee('class="cincin-angka">0<small>%</small>', false);
    }

    // ---------------------------------------------------------------------
    // Dashboard
    // ---------------------------------------------------------------------

    public function test_dashboard_sama_dengan_total_laporan_dan_tabel_kategori_sudah_pindah(): void
    {
        $this->dataTigaSekolah();
        $dashboard = $this->dashboard($this->admin);
        $progres = $dashboard->viewData('progresSorting');

        $this->assertSame($this->halaman('laporan_sorting.kategori')->viewData('total'), array_diff_key($progres, ['sekolah' => true]));
        $html = $dashboard->getContent();
        $this->assertStringContainsString('class="cincin-angka">58,8<small>%</small>', $html);
        $this->assertMatchesRegularExpression('~Qty Order</span>\s*<span class="stat-angka">34</span>~', $html);
        $this->assertMatchesRegularExpression('~Sudah Disortir</span>\s*<span class="stat-angka">20</span>~', $html);
        $this->assertMatchesRegularExpression('~Belum Disortir</span>\s*<span class="stat-angka">14</span>~', $html);
        $this->assertStringContainsString('20 dari 34 pcs sudah disortir', $html);
        // Sekolah sorting 100% mengikuti kartu Sorting & Gudang Transit: hanya SEKOLAH C.
        $this->assertStringContainsString('<strong>1</strong> dari 3 sekolah sorting 100%', $html);

        $dashboard->assertDontSee('Progres per Kategori Barang');
        $dashboard->assertDontSee('data-kategori=', false);
        $dashboard->assertSee('href="' . route('laporan_sorting.kategori') . '"', false);
        $dashboard->assertSee('href="' . route('laporan_sorting.sekolah') . '"', false);
    }

    // ---------------------------------------------------------------------
    // Akses, menu, dan penyedia
    // ---------------------------------------------------------------------

    public function test_tanpa_permission_tidak_bisa_membuka_dan_menu_tidak_tampil(): void
    {
        $user = $this->user('tanpa_izin');
        $user->givePermissionTo(Permission::findOrCreate('view.dashboard', 'web'));

        $this->actingAs($user)->get(route('laporan_sorting.kategori'))->assertForbidden();
        $this->actingAs($user)->get(route('laporan_sorting.sekolah'))->assertForbidden();
        $dashboard = $this->dashboard($user);
        $dashboard->assertDontSee('nav-icon fas fa-boxes', false);
        $dashboard->assertDontSee('Lihat per Kategori Barang');
        $dashboard->assertDontSee('Lihat per Sekolah');
    }

    public function test_permission_kedua_submenu_terpisah(): void
    {
        $this->dataTigaSekolah();
        $user = $this->user('hanya_kategori');
        $user->givePermissionTo(Permission::findOrCreate('view.dashboard', 'web'), Permission::findOrCreate('view.laporan_sorting_kategori', 'web'));

        $kategori = $this->actingAs($user)->get(route('laporan_sorting.kategori'))->assertOk();
        $this->actingAs($user)->get(route('laporan_sorting.sekolah'))->assertForbidden();
        // Menu hanya memuat submenu yang boleh dibuka.
        $kategori->assertSee('nav-icon fas fa-boxes', false);
        $this->assertSame(1, preg_match('~href="[^"]*/reports/sorting/kategori-barang"~', $kategori->getContent()));
        $this->assertSame(0, preg_match('~href="[^"]*/reports/sorting/sekolah"~', $kategori->getContent()));
        // Tanpa izin halaman Sekolah, jumlah sekolah dan kartu paket bukan tautan.
        $this->assertStringNotContainsString(route('laporan_sorting.sekolah'), $kategori->getContent());
        $this->assertStringContainsString('<span class="chip-sekolah chip-lengkap">1 lengkap</span>', $this->barisKategori($kategori, 'Sepatu'));
        $kartu = $this->kartuPaket($kategori, 'sepatu');
        $this->assertStringStartsWith('<div ', $kartu);
        $this->assertStringNotContainsString('Klik untuk melihat sekolahnya', $kartu);

        $dashboard = $this->dashboard($user);
        $dashboard->assertSee('Lihat per Kategori Barang');
        $dashboard->assertDontSee('Lihat per Sekolah');

        $sekolahSaja = $this->user('hanya_sekolah');
        $sekolahSaja->givePermissionTo(Permission::findOrCreate('view.laporan_sorting_sekolah', 'web'));
        $this->actingAs($sekolahSaja)->get(route('laporan_sorting.sekolah'))->assertOk();
        $this->actingAs($sekolahSaja)->get(route('laporan_sorting.kategori'))->assertForbidden();
    }

    public function test_menu_laporan_sorting_terbuka_dan_submenu_aktif(): void
    {
        $kategori = $this->halaman('laporan_sorting.kategori')->getContent();
        $this->assertMatchesRegularExpression('~<li class="nav-item menu-open">\s*<a href="#" class="nav-link active">\s*<i class="nav-icon fas fa-boxes"></i>\s*<p>\s*Laporan Sorting~', $kategori);
        $this->assertMatchesRegularExpression('~href="[^"]*/reports/sorting/kategori-barang"\s*class="nav-link active"~', $kategori);
        $this->assertMatchesRegularExpression('~href="[^"]*/reports/sorting/sekolah"\s*class="nav-link "~', $kategori);
        // Menu lain tidak ikut terbuka.
        $this->assertMatchesRegularExpression('~<li class="nav-item ">\s*<a href="#" class="nav-link ">\s*<i class="nav-icon fas fa-arrow-down"></i>~', $kategori);

        $sekolah = $this->halaman('laporan_sorting.sekolah')->getContent();
        $this->assertMatchesRegularExpression('~href="[^"]*/reports/sorting/sekolah"\s*class="nav-link active"~', $sekolah);

        $dashboard = $this->dashboard($this->admin)->getContent();
        $this->assertMatchesRegularExpression('~<li class="nav-item ">\s*<a href="#" class="nav-link ">\s*<i class="nav-icon fas fa-boxes"></i>~', $dashboard);
    }

    public function test_pengguna_penyedia_hanya_melihat_order_penyedianya(): void
    {
        $penyediaA = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia A', 'jenis' => 'penyedia']);
        $penyediaB = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia B', 'jenis' => 'penyedia']);
        $milikA = $this->buatOrder('SEKOLAH A', ['Sepatu' => ['SEPATU 40' => 10]], kota: 'Kota A');
        $this->sorting($milikA, ['Sepatu' => ['SEPATU 40' => 4]]);
        $milikB = $this->buatOrder('SEKOLAH B', ['Sepatu' => ['SEPATU 40' => 90], 'Topi' => ['TOPI' => 5]], kota: 'Kota B');
        $this->sorting($milikB, ['Sepatu' => ['SEPATU 40' => 90]]);
        DB::table('customer_orders')->where('id', $milikA['order_id'])->update(['penyedia_id' => $penyediaA]);
        DB::table('customer_orders')->where('id', $milikB['order_id'])->update(['penyedia_id' => $penyediaB]);

        $user = $this->user('penyedia_a', ['penyedia_id' => $penyediaA]);
        foreach (['view.dashboard', 'view.laporan_sorting_kategori', 'view.laporan_sorting_sekolah'] as $nama) {
            $user->givePermissionTo(Permission::findOrCreate($nama, 'web'));
        }

        $kategori = $this->actingAs($user)->get(route('laporan_sorting.kategori'))->assertOk();
        $this->assertSame(['order' => 10, 'sudah' => 4, 'sisa' => 6], $kategori->viewData('total'));
        $this->assertSame(['Kota A'], $kategori->viewData('kotas')->pluck('nama_kota')->all());
        $kategori->assertDontSee('data-kategori="Topi"', false);

        $sekolah = $this->actingAs($user)->get(route('laporan_sorting.sekolah'))->assertOk();
        $this->assertSame(['SEKOLAH A'], $this->namaSekolah($sekolah));
        $this->assertSame(['sepatu' => ['Sepatu']], $sekolah->viewData('pilihanKategori'));

        $this->assertSame(['order' => 10, 'sudah' => 4, 'sisa' => 6], array_diff_key($this->dashboard($user)->viewData('progresSorting'), ['sekolah' => true]));
    }

    public function test_migrasi_memberi_permission_ke_yang_sudah_boleh_membuka_laporan_progres(): void
    {
        $progres = Permission::findOrCreate('view.laporan_progres', 'web');
        $gudang = Role::findOrCreate('gudang', 'web');
        $gudang->givePermissionTo($progres);
        $lain = Role::findOrCreate('lain', 'web');
        $langsung = $this->user('langsung');
        $langsung->givePermissionTo($progres);
        Permission::query()->whereIn('name', ['view.laporan_sorting_kategori', 'view.laporan_sorting_sekolah'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        (require base_path('database/migrations/2026_11_28_000001_add_laporan_sorting_permissions.php'))->up();

        foreach (['view.laporan_sorting_kategori', 'view.laporan_sorting_sekolah'] as $nama) {
            $this->assertTrue($gudang->fresh()->hasPermissionTo($nama), $nama);
            $this->assertTrue($langsung->fresh()->hasDirectPermission($nama), $nama);
            $this->assertFalse($lain->fresh()->hasPermissionTo($nama), $nama);
            $this->assertNotNull(DB::table('permissions')->where('name', $nama)->value('task_id'), $nama);
        }
    }

    // ---------------------------------------------------------------------
    // Bantuan
    // ---------------------------------------------------------------------

    /**
     * SEKOLAH A: Baju 10/10, Topi 0/2, Sepatu 5/5.
     * SEKOLAH B: Baju 3/8, Sepatu 0/4, Tas 0/3.
     * SEKOLAH C: Tas 2/2.
     */
    private function dataTigaSekolah(): void
    {
        $a = $this->buatOrder('SEKOLAH A', ['Baju Seragam' => ['BAJU M' => 10], 'Topi' => ['TOPI' => 2], 'Sepatu' => ['SEPATU 40' => 5]]);
        $this->sorting($a, ['Baju Seragam' => ['BAJU M' => 10], 'Sepatu' => ['SEPATU 40' => 5]]);
        $b = $this->buatOrder('SEKOLAH B', ['Baju Seragam' => ['BAJU M' => 8], 'Sepatu' => ['SEPATU 40' => 4], 'Tas Sekolah' => ['TAS' => 3]]);
        $this->sorting($b, ['Baju Seragam' => ['BAJU M' => 3]]);
        $c = $this->buatOrder('SEKOLAH C', ['Tas Sekolah' => ['TAS' => 2]]);
        $this->sorting($c, ['Tas Sekolah' => ['TAS' => 2]]);
    }

    private function semuaSekolah()
    {
        return app(LaporanSortingService::class)->perSekolah(CustomerOrder::query());
    }

    private function sekolah(string $nama): array
    {
        return $this->semuaSekolah()->firstWhere('sekolah', $nama);
    }

    private function halaman(string $route, array $query = []): TestResponse
    {
        return $this->actingAs($this->admin)->get(route($route, $query))->assertOk();
    }

    private function dashboard(User $user): TestResponse
    {
        return $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    private function namaSekolah(TestResponse $halaman): array
    {
        return $halaman->viewData('baris')->pluck('sekolah')->all();
    }

    /** Isi satu sel di tabel Sekolah. */
    private function sel(TestResponse $halaman, string $sekolah, string $kolom): string
    {
        $this->assertSame(1, preg_match('~<tr data-sekolah="' . preg_quote(e($sekolah), '~') . '">(?:(?!</tr>).)*</tr>~s', $halaman->getContent(), $baris), $sekolah);
        $this->assertSame(1, preg_match('~<td[^>]*data-kolom="' . preg_quote($kolom, '~') . '">(.*?)</td>~s', $baris[0], $sel), "{$sekolah} {$kolom}");

        return $sel[1];
    }

    private function kartuPaket(TestResponse $halaman, string $paket): string
    {
        $this->assertSame(1, preg_match('~<(a|div)\b[^>]*data-paket="' . $paket . '">.*?</\1>\s*</div>~s', $halaman->getContent(), $kartu), $paket);

        return $kartu[0];
    }

    private function barisKategori(TestResponse $halaman, string $kategori): string
    {
        $this->assertSame(1, preg_match('~<tr data-kategori="' . preg_quote(e($kategori), '~') . '">(?:(?!</tr>).)*</tr>~s', $halaman->getContent(), $baris), $kategori);

        return $baris[0];
    }

    private function barisPaket(TestResponse $halaman, string $paket): string
    {
        $this->assertSame(1, preg_match('~<tr class="baris-paket[^"]*" data-baris-paket="' . $paket . '">(?:(?!</tr>).)*</tr>~s', $halaman->getContent(), $baris), $paket);

        return $baris[0];
    }

    /** Angka order, sudah, sisa, dan persen di satu baris tabel Kategori Barang. */
    private function angkaBaris(string $baris): array
    {
        $hasil = [];
        foreach (['order', 'sudah', 'sisa', 'persen'] as $kolom) {
            if (preg_match('~data-kolom="' . $kolom . '">\s*([^<\s]+)~', $baris, $cocok)) {
                $hasil[] = $cocok[1];
            }
        }

        return $hasil;
    }

    private function user(string $username, array $tambahan = []): User
    {
        return User::forceCreate([
            'name' => $username,
            'username' => $username,
            'email' => $username . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ] + $tambahan);
    }

    /** @param  array<string, array<string, int>>  $isi  kategori ('' = tanpa kategori) => [nama barang => qty] */
    private function buatOrder(string $namaSekolah, array $isi, ?string $kota = null, ?int $customerId = null, ?int $siswa = null): array
    {
        $customerId ??= DB::table('customers')->insertGetId([
            'nama_customer' => $namaSekolah,
            'kota_id' => $kota === null ? null : ($this->kotaIds[$kota] ??= DB::table('kotas')->insertGetId(['nama_kota' => $kota, 'created_at' => now(), 'updated_at' => now()])),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $order = [
            'customer_id' => $customerId,
            'nama' => $namaSekolah,
            'order_id' => DB::table('customer_orders')->insertGetId([
                'nomor' => 'CO-UJI-' . (++$this->urut),
                'tanggal' => '2026-09-01',
                'customer_id' => $customerId,
                'nama_customer' => $namaSekolah,
                'jumlah_qty' => array_sum(array_map('array_sum', $isi)),
                'jumlah_siswa' => $siswa,
                'is_verified' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ];
        foreach ($isi as $kategori => $barang) {
            foreach ($barang as $nama => $qty) {
                $this->barisOrder($order, $this->barang($kategori === '' ? null : $kategori, $nama), $qty);
            }
        }

        return $order;
    }

    private function barisOrder(array $order, int $barangId, int $qty, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('customer_order_barangs')->insertGetId([
            'customer_order_id' => $order['order_id'],
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param  array<string, array<string, int>>  $isi */
    private function sorting(array $order, array $isi): int
    {
        $pengeluaranId = $this->pengeluaran($order);
        foreach ($isi as $kategori => $barang) {
            foreach ($barang as $nama => $qty) {
                $this->barisSorting($pengeluaranId, $this->barang($kategori === '' ? null : $kategori, $nama), $qty);
            }
        }

        return $pengeluaranId;
    }

    private function pengeluaran(array $order): int
    {
        return DB::table('pengeluarans')->insertGetId([
            'nomor' => 'OUT-UJI-' . (++$this->urut),
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => '2026-09-10',
            'is_verified' => 1,
            'jumlah_koli' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barisSorting(int $pengeluaranId, int $barangId, int $qty, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $pengeluaranId,
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barang(?string $kategori, string $nama): int
    {
        $kategoriId = $kategori === null ? null : ($this->kategoriIds[$kategori] ??= DB::table('kategori_barangs')->insertGetId([
            'nama_kategori_barang' => $kategori,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return $this->barangIds[$nama] ??= DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-' . (count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'kategori_barang_id' => $kategoriId,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function varian(int $barangId, string $nama): int
    {
        return DB::table('barang_varians')->insertGetId([
            'barang_id' => $barangId, 'nama_varian' => $nama, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
