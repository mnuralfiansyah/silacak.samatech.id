<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\User;
use App\Services\RingkasanOrderSekolahService;
use App\Services\CustomerOrderKoliService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Status ringkasan Dashboard dan Laporan Order Sekolah dihitung per order.
 * Kedua halaman menggabungkan selesai klop dan belum klop pada kartu Selesai.
 */
class RingkasanOrderSekolahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $kurirId;

    private array $barangIds = [];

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

    public function test_sekolah_dengan_beberapa_surat_jalan_dihitung_satu(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 10])], diterima: true);
        $this->suratJalan($order, [$this->sorting($order, ['TAS SEKOLAH' => 5])], diterima: true);

        $ringkasan = $this->ringkasan();

        $this->assertSame(1, $ringkasan['jumlah_sekolah']);
        $this->assertSame(1, $ringkasan['selesai']);
        $this->assertSame(0, $ringkasan['selesai_belum_klop']);
    }

    public function test_selesai_hanya_menghitung_order_yang_qty_nya_klop(): void
    {
        $klop = $this->buatOrder('SMKN KLOP', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])], diterima: true);

        $kurang = $this->buatOrder('SMKN KURANG', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 7])], diterima: true);

        $lebih = $this->buatOrder('SMKN LEBIH', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($lebih, [$this->sorting($lebih, ['BAJU SMK - UK. M' => 12])], diterima: true);

        // Jumlahnya sama tapi ukurannya tertukar.
        $tertukar = $this->buatOrder('SMKN TERTUKAR', ['BAJU SMK - UK. M' => 5, 'BAJU SMK - UK. L' => 5]);
        $this->suratJalan($tertukar, [$this->sorting($tertukar, ['BAJU SMK - UK. M' => 7, 'BAJU SMK - UK. L' => 3])], diterima: true);

        // Satu surat jalan sudah diterima, yang lain masih dikirim: order sudah selesai tapi belum klop.
        $sebagian = $this->buatOrder('SMKN SEBAGIAN', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($sebagian, [$this->sorting($sebagian, ['BAJU SMK - UK. M' => 6])], diterima: true);
        $this->suratJalan($sebagian, [$this->sorting($sebagian, ['BAJU SMK - UK. M' => 4])]);

        $ringkasan = $this->ringkasan();

        $this->assertSame(5, $ringkasan['jumlah_sekolah']);
        $this->assertSame(1, $ringkasan['selesai']);
        $this->assertSame(4, $ringkasan['selesai_belum_klop']);
        $periksa = app(RingkasanOrderSekolahService::class)->periksaQty(DB::table('customer_orders')->pluck('id'));
        $this->assertSame([$klop['order_id']], array_keys(array_filter($periksa, fn (array $hasil) => $hasil['klop'])));
        $this->assertSame(['order' => 10, 'diterima' => 7, 'masih_dikirim' => false, 'klop' => false], $periksa[$kurang['order_id']]);
        $this->assertSame(['order' => 10, 'diterima' => 12, 'masih_dikirim' => false, 'klop' => false], $periksa[$lebih['order_id']]);
        $this->assertSame(['order' => 10, 'diterima' => 10, 'masih_dikirim' => false, 'klop' => false], $periksa[$tertukar['order_id']]);
        $this->assertSame(['order' => 10, 'diterima' => 6, 'masih_dikirim' => true, 'klop' => false], $periksa[$sebagian['order_id']]);
    }

    public function test_rincian_barang_yang_belum_sama_beserta_posisinya(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5, 'SEPATU - UK. 40' => 3, 'TOPI SMK' => 2]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 6, 'TOPI SMK' => 2, 'DASI SMK' => 1])], diterima: true);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 2])]);
        $this->sorting($order, ['TAS SEKOLAH' => 3]);

        $service = app(RingkasanOrderSekolahService::class);
        $service->tandaiOrderDiterima();
        $rincian = $service->rincianBarang([$order['order_id']])[$order['order_id']];

        // Topi sudah sama jadi tidak ikut; dasi diterima padahal tidak dipesan.
        $this->assertSame([
            ['nama' => 'BAJU SMK - UK. M', 'order' => 10, 'diterima' => 6, 'kurang' => 4, 'lebih' => 0, 'dikirim' => 2, 'disortir' => 0, 'belum_disortir' => 2],
            ['nama' => 'DASI SMK', 'order' => 0, 'diterima' => 1, 'kurang' => 0, 'lebih' => 1, 'dikirim' => 0, 'disortir' => 0, 'belum_disortir' => 0],
            ['nama' => 'SEPATU - UK. 40', 'order' => 3, 'diterima' => 0, 'kurang' => 3, 'lebih' => 0, 'dikirim' => 0, 'disortir' => 0, 'belum_disortir' => 3],
            ['nama' => 'TAS SEKOLAH', 'order' => 5, 'diterima' => 0, 'kurang' => 5, 'lebih' => 0, 'dikirim' => 0, 'disortir' => 3, 'belum_disortir' => 2],
        ], $rincian);

        // Sorting baru 11 dari 20, jadi order yang sudah diterima ini masih di Antrian Sorting.
        $response = $this->halaman(['status' => 'menunggu_sorting']);
        $response->assertSee('Lihat barang (4)');
        $response->assertSee('id="rincian-barang-' . $order['order_id'] . '"', false);
        $response->assertSeeInOrder(['BAJU SMK - UK. M', '10', '6', '4', 'DASI SMK', 'tidak ada di order', 'SEPATU - UK. 40', 'TAS SEKOLAH']);
        $response->assertDontSee('<td>TOPI SMK</td>', false);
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
        $this->suratJalan($order, [$pengeluaranId], diterima: true);

        $this->assertSame(1, $this->ringkasan()['selesai']);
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
        $this->suratJalan($order, [$pengeluaranId], diterima: true);

        $this->ringkasan();
        $hasil = app(RingkasanOrderSekolahService::class)->periksaQty([$order['order_id']]);
        $this->assertSame(
            ['order' => 10, 'diterima' => 10, 'masih_dikirim' => false, 'klop' => true],
            $hasil[$order['order_id']]
        );
    }

    public function test_campuran_anak_aktif_terhapus_dan_tiga_tingkat_tetap_klop(): void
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
        $this->suratJalan($order, [$pengeluaranId], diterima: true);

        $service = app(RingkasanOrderSekolahService::class);
        $service->tandaiOrderDiterima();
        $periksa = fn () => $service->periksaQty([$order['order_id']])[$order['order_id']];
        $this->assertSame(['order' => 8, 'diterima' => 8, 'masih_dikirim' => false, 'klop' => true], $periksa());

        DB::table('customer_order_barangs')->where('id', $daunOrder)->update(['deleted_at' => now()]);
        DB::table('pengeluaran_barangs')->where('id', $daunSorting)->update(['deleted_at' => now()]);
        $this->assertSame(['order' => 13, 'diterima' => 13, 'masih_dikirim' => false, 'klop' => true], $periksa());

        DB::table('customer_order_barangs')->where('id', $tengahOrder)->update(['deleted_at' => now()]);
        DB::table('pengeluaran_barangs')->where('id', $tengahSorting)->update(['deleted_at' => now()]);
        $this->assertSame(['order' => 5, 'diterima' => 5, 'masih_dikirim' => false, 'klop' => true], $periksa());
    }

    public function test_varian_tertukar_tetap_belum_klop_walau_total_qty_sama(): void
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
        $this->suratJalan($order, [$pengeluaranId], diterima: true);

        $ringkasan = $this->ringkasan();
        $hasil = app(RingkasanOrderSekolahService::class)->periksaQty([$order['order_id']]);
        $this->assertSame(0, $ringkasan['selesai']);
        $this->assertSame(1, $ringkasan['selesai_belum_klop']);
        $this->assertSame(
            ['order' => 10, 'diterima' => 10, 'masih_dikirim' => false, 'klop' => false],
            $hasil[$order['order_id']]
        );
    }

    public function test_surat_jalan_terhapus_dan_belum_diterima_tidak_dihitung_selesai(): void
    {
        $dihapus = $this->buatOrder('SMKN DIHAPUS', ['BAJU SMK - UK. M' => 10]);
        $sjDihapus = $this->suratJalan($dihapus, [$this->sorting($dihapus, ['BAJU SMK - UK. M' => 10])], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $sjDihapus)->update(['deleted_at' => now()]);

        $dikirim = $this->buatOrder('SMKN DIKIRIM', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($dikirim, [$this->sorting($dikirim, ['BAJU SMK - UK. M' => 10])]);

        $ringkasan = $this->ringkasan();

        $this->assertSame(0, $ringkasan['selesai']);
        $this->assertSame(0, $ringkasan['selesai_belum_klop']);
        $this->assertSame(1, $ringkasan['proses_kirim']);
    }

    public function test_jumlah_semua_status_sama_dengan_jumlah_sekolah(): void
    {
        $this->buatOrder('SMKN MENUNGGU', ['BAJU SMK - UK. M' => 10]);

        $sorting = $this->buatOrder('SMKN SORTING', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($sorting, ['BAJU SMK - UK. M' => 4]);

        $kirim = $this->buatOrder('SMKN KIRIM', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 10])]);

        $klop = $this->buatOrder('SMKN KLOP', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])], diterima: true);

        $kurang = $this->buatOrder('SMKN KURANG', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 3])], diterima: true);

        $ringkasan = $this->ringkasan();

        $this->assertSame([
            'jumlah_sekolah' => 5,
            'menunggu_sorting' => 1,
            'sorting' => 1,
            'proses_kirim' => 1,
            'selesai' => 1,
            'selesai_belum_klop' => 1,
        ], $ringkasan);
    }

    public function test_halaman_laporan_menampilkan_kartu_dan_filter_selesai(): void
    {
        $klop = $this->buatOrder('SMKN KLOP', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])], diterima: true);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 0])], diterima: true);

        $kurang = $this->buatOrder('SMKN KURANG', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 3])], diterima: true);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 7])]);

        $this->buatOrder('SMKN MENUNGGU', ['BAJU SMK - UK. M' => 10]);

        // Halaman menandai order yang surat jalannya sudah diterima sebagai selesai.
        $response = $this->halaman();
        $this->assertSame(
            ['jumlah_sekolah' => 3, 'menunggu_sorting' => 1, 'sorting' => 0, 'proses_kirim' => 0, 'selesai' => 1, 'selesai_belum_klop' => 1],
            $response->viewData('ringkasan')
        );
        // Kartu Selesai mencakup order klop dan belum klop, sehingga keempat
        // kartu status tetap berjumlah sama dengan jumlah sekolah di kartu Jumlah Siswa.
        $this->assertSame(
            ['' => 3, 'menunggu_sorting' => 1, 'sorting' => 0, 'proses_kirim' => 0, 'selesai' => 2],
            $this->sekolahKartu($response)
        );
        $response->assertDontSee('data-status="selesai_belum_klop"', false);
        $response->assertDontSee('<option value="selesai_belum_klop"', false);
        $response->assertSee('Qty SJ belum sama');

        $this->assertSame(['SMKN KLOP'], $this->namaSekolah($this->halaman(['status' => 'selesai_klop'])));

        // Filter sekolah belum klop beserta keterangan selisihnya.
        $belumKlop = $this->halaman(['status' => 'selesai_belum_klop']);
        $this->assertSame(['SMKN KURANG'], $this->namaSekolah($belumKlop));
        $belumKlop->assertSeeInOrder(['Qty SJ belum sama', 'Diterima 3 dari 10', '(kurang 7)']);
        $belumKlop->assertSee('Tampilkan semua');
        $this->assertEqualsCanonicalizing(['SMKN KLOP', 'SMKN KURANG'], $this->namaSekolah($this->halaman(['status' => 'selesai'])));

        // Kartu mengikuti pencarian.
        $this->assertSame(1, $this->halaman(['search' => 'KURANG'])->viewData('ringkasan')['jumlah_sekolah']);
    }

    public function test_dashboard_hanya_menampilkan_lima_kartu_dengan_angka_yang_sama_seperti_laporan(): void
    {
        $order = $this->buatOrder('SMKN SORTING', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($order, ['BAJU SMK - UK. M' => 10]);
        DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_siswa' => 40]);
        $this->buatOrder('SMKN MENUNGGU', ['BAJU SMK - UK. M' => 10]);

        $laporan = $this->halaman();
        $dashboard = $this->actingAs($this->admin)->get('/dashboard')->assertOk();

        // Dashboard juga menampilkan jumlah siswa sebagai angka besar.
        $this->assertSame(['' => 40, 'menunggu_sorting' => 0, 'sorting' => 40, 'proses_kirim' => 0, 'selesai' => 0], $this->angkaKartu($dashboard));
        $this->assertSame($this->angkaKartu($laporan), $this->angkaKartu($dashboard));
        $this->assertSame($this->sekolahKartu($laporan), $this->sekolahKartu($dashboard));
        $this->assertStringContainsString('>100%</span>', $this->kartuStatus($dashboard, 'sorting'));
        $this->assertSame(5, substr_count($dashboard->getContent(), 'data-status='));
        $this->assertSame($laporan->viewData('siswaPerStatus'), $dashboard->viewData('siswaPerStatus'));
        $dashboard->assertDontSee('Proses Pengiriman ke Sekolah');
        $dashboard->assertDontSee('Stok Barang Ready');
        $dashboard->assertSee(route('reports.customer_order', ['status' => 'sorting']));
    }

    public function test_angka_dan_persentase_kartu_dihitung_dari_jumlah_siswa(): void
    {
        $menunggu = $this->buatOrder('SMKN MENUNGGU', ['BAJU SMK - UK. M' => 10]);
        DB::table('customer_orders')->where('id', $menunggu['order_id'])->update(['jumlah_siswa' => 30]);
        for ($i = 2; $i <= 20; $i++) {
            $order = $this->buatOrder("SMKN SORTING {$i}", ['BAJU SMK - UK. M' => 10]);
            $this->sorting($order, ['BAJU SMK - UK. M' => 10]);
            DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_siswa' => 10]);
        }

        $response = $this->halaman(['status' => 'menunggu_sorting']);
        $this->assertSame(20, $response->viewData('ringkasan')['jumlah_sekolah']);
        $this->assertSame(1, $response->viewData('ringkasan')['menunggu_sorting']);
        $this->assertSame(['SMKN MENUNGGU'], $this->namaSekolah($response));

        // 30 dari 220 siswa = 13,6%. Kalau dihitung dari sekolah (1 dari 20) hasilnya 5%.
        $kartu = $this->kartuStatus($response, 'menunggu_sorting');
        $this->assertStringContainsString('<span class="angka">30</span>', $kartu);
        $this->assertStringContainsString('>1 sekolah</span>', $kartu);
        $this->assertStringContainsString('Antrian Sorting', $kartu);
        $this->assertStringContainsString('>13,6%</span>', $kartu);
        $this->assertSame(1, preg_match('~<span class="isi" style="width: ([\d.]+)%"></span>~', $kartu, $batang));
        $this->assertEqualsWithDelta(30 / 220 * 100, (float) $batang[1], 0.01);

        // Kartu pertama berisi total siswa, dan segmennya menunjukkan bagian siswa yang menunggu.
        $semua = $this->kartuStatus($response, '');
        $this->assertStringContainsString('<span class="angka">220</span>', $semua);
        $this->assertStringContainsString('Jumlah Siswa', $semua);
        $this->assertStringContainsString('>20 sekolah</span>', $semua);
        $this->assertSame(1, preg_match('~<span class="segmen warna-menunggu" style="width: ([\d.]+)%" title="Antrian Sorting: 30 siswa"></span>~', $semua, $segmen));
        $this->assertEqualsWithDelta(30 / 220 * 100, (float) $segmen[1], 0.01);

        // 190 dari 220 siswa = 86,4%, jadi keduanya berjumlah 100%.
        $sorting = $this->kartuStatus($response, 'sorting');
        $this->assertStringContainsString('<span class="angka">190</span>', $sorting);
        $this->assertStringContainsString('>19 sekolah</span>', $sorting);
        $this->assertStringContainsString('>86,4%</span>', $sorting);
    }

    public function test_persentase_kartu_pada_kondisi_kosong_dan_batas(): void
    {
        $this->assertStringContainsString('>0%</span>', $this->kartuStatus($this->halaman(), 'menunggu_sorting'));

        $order = $this->buatOrder('SMKN MENUNGGU', ['BAJU SMK - UK. M' => 10]);
        DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_siswa' => 12]);
        $semuaMenunggu = $this->kartuStatus($this->halaman(), 'menunggu_sorting');
        $this->assertStringContainsString('>100%</span>', $semuaMenunggu);
        $this->assertStringContainsString('style="width: 100%"', $semuaMenunggu);

        // 12 dari 24.000 siswa (0,05%) tidak tampil 0%, dan sisanya (99,95%) tidak tampil 100%.
        $besar = $this->buatOrder('SMKN BESAR', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($besar, ['BAJU SMK - UK. M' => 10]);
        DB::table('customer_orders')->where('id', $besar['order_id'])->update(['jumlah_siswa' => 23988]);
        $halaman = $this->halaman();
        $this->assertStringContainsString('>&lt;0,1%</span>', $this->kartuStatus($halaman, 'menunggu_sorting'));
        $this->assertStringContainsString('<span class="angka">23.988</span>', $this->kartuStatus($halaman, 'sorting'));
        $this->assertStringContainsString('>&gt;99,9%</span>', $this->kartuStatus($halaman, 'sorting'));

        // Sorting sebagian belum mengeluarkan order dari Antrian Sorting; baru setelah lengkap.
        $this->sorting($order, ['BAJU SMK - UK. M' => 5]);
        $this->assertStringContainsString('>&lt;0,1%</span>', $this->kartuStatus($this->halaman(), 'menunggu_sorting'));
        $this->sorting($order, ['BAJU SMK - UK. M' => 5]);
        $tidakAdaMenunggu = $this->kartuStatus($this->halaman(), 'menunggu_sorting');
        $this->assertStringContainsString('>0%</span>', $tidakAdaMenunggu);
        $this->assertStringContainsString('style="width: 0%"', $tidakAdaMenunggu);
    }

    /**
     * Sorting & Gudang Transit hanya untuk order yang total qty sortingnya sudah sama
     * dengan total qty order. Sorting sebagian, lebih, atau yang sebagian dihapus tetap
     * di Antrian Sorting, walau sudah ada surat jalan atau sudah diterima.
     */
    public function test_sorting_gudang_transit_hanya_untuk_order_yang_total_qty_sortingnya_sama_dengan_order(): void
    {
        $this->buatOrder('MENUNGGU', ['BAJU SMK - UK. M' => 10]);

        $tanpaSj = $this->buatOrder('SORTING TANPA SJ', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($tanpaSj, ['BAJU SMK - UK. M' => 10]);

        $kurang = $this->buatOrder('SORTING KURANG', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 4])]);

        $lebih = $this->buatOrder('SORTING LEBIH', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($lebih, [$this->sorting($lebih, ['BAJU SMK - UK. M' => 11])]);

        $diterimaBelumKlop = $this->buatOrder('DITERIMA SORTING KURANG', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($diterimaBelumKlop, [$this->sorting($diterimaBelumKlop, ['BAJU SMK - UK. M' => 3])], diterima: true);

        $sortirTerhapus = $this->buatOrder('SORTING TERHAPUS', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($sortirTerhapus, [$this->sorting($sortirTerhapus, ['BAJU SMK - UK. M' => 4])]);
        $hapusId = $this->sorting($sortirTerhapus, ['BAJU SMK - UK. M' => 6]);
        DB::table('pengeluarans')->where('id', $hapusId)->update(['deleted_at' => now()]);

        $distribusi = $this->buatOrder('DISTRIBUSI GABUNGAN', ['BAJU SMK - UK. M' => 10]);
        $belumVerifikasi = $this->sorting($distribusi, ['BAJU SMK - UK. M' => 4]);
        DB::table('pengeluarans')->where('id', $belumVerifikasi)->update(['is_verified' => 0]);
        $this->sorting($distribusi, ['BAJU SMK - UK. M' => 6]);
        $this->suratJalan($distribusi, [$belumVerifikasi]);

        // Sesuai aturan laporan: cukup total qty, meski jenis barang berbeda.
        $bedaBarang = $this->buatOrder('DISTRIBUSI TOTAL SAMA', ['BAJU SMK - UK. M' => 5, 'TAS SEKOLAH' => 5]);
        $this->suratJalan($bedaBarang, [$this->sorting($bedaBarang, ['BAJU SMK - UK. M' => 10])]);

        $selesai = $this->buatOrder('SELESAI KLOP', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($selesai, [$this->sorting($selesai, ['BAJU SMK - UK. M' => 10])], diterima: true);

        $kota = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Uji', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('customers')->whereIn('id', [
            $kurang['customer_id'], $diterimaBelumKlop['customer_id'], $distribusi['customer_id'],
        ])->update(['kota_id' => $kota]);

        $response = $this->halaman(['per_page' => 'all']);
        $this->assertSame([
            'jumlah_sekolah' => 9,
            'menunggu_sorting' => 5,
            'sorting' => 2,
            'proses_kirim' => 1,
            'selesai' => 1,
            'selesai_belum_klop' => 0,
        ], $response->viewData('ringkasan'));
        $this->assertSame([
            '' => 9, 'menunggu_sorting' => 5, 'sorting' => 2, 'proses_kirim' => 1, 'selesai' => 1,
        ], $this->sekolahKartu($response));
        $statusPerOrder = $response->viewData('statusPerOrder');
        foreach ([$kurang, $lebih, $diterimaBelumKlop, $sortirTerhapus] as $order) {
            $this->assertSame('menunggu_sorting', $statusPerOrder[$order['order_id']], $order['nama']);
        }
        foreach ([$tanpaSj, $distribusi] as $order) {
            $this->assertSame('sorting', $statusPerOrder[$order['order_id']], $order['nama']);
        }
        $this->assertMatchesRegularExpression(
            '~<tr>(?:(?!</tr>).)*<td>DITERIMA SORTING KURANG</td>(?:(?!</tr>).)*<span class="badge badge-warning">(?:(?!</span>).)*Antrian Sorting~s',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '~<tr>(?:(?!</tr>).)*<td>DISTRIBUSI GABUNGAN</td>(?:(?!</tr>).)*<span class="badge badge-info">(?:(?!</span>).)*Sorting &amp; Gudang Transit~s',
            $response->getContent()
        );
        $this->assertSame(1, preg_match('~<tr>(?:(?!</tr>).)*<td>DITERIMA SORTING KURANG</td>(?:(?!</tr>).)*</tr>~s', $response->getContent(), $barisBelumDikirim));
        $this->assertMatchesRegularExpression('~<td class="text-right">7</td>\s*<td class="text-center">~', $barisBelumDikirim[0]);
        Excel::fake();
        $this->actingAs($this->admin)->get(route('reports.customer_order.export', ['status' => 'menunggu_sorting']))->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) use ($diterimaBelumKlop) {
            $order = $export->query()->where('customer_orders.id', $diterimaBelumKlop['order_id'])->firstOrFail();
            $this->assertSame(7, $export->map($order)[6]);
            $this->assertSame('Antrian Sorting', $export->map($order)[7]);

            return true;
        });
        // Kota Uji: SORTING KURANG dan DITERIMA SORTING KURANG di antrian, DISTRIBUSI GABUNGAN di sorting.
        $this->assertSame([
            ['kota_id' => $kota, 'nama_kota' => 'Kota Uji', 'jumlah' => 2],
            ['kota_id' => null, 'nama_kota' => 'Tanpa kota', 'jumlah' => 3],
        ], $response->viewData('ringkasanKota')['menunggu_sorting']);
        $this->assertSame([
            ['kota_id' => $kota, 'nama_kota' => 'Kota Uji', 'jumlah' => 1],
            ['kota_id' => null, 'nama_kota' => 'Tanpa kota', 'jumlah' => 1],
        ], $response->viewData('ringkasanKota')['sorting']);
        $this->assertSame(['kota_id' => null, 'nama_kota' => 'Tanpa kota', 'jumlah' => 1], $response->viewData('ringkasanKota')['proses_kirim'][0]);
        $this->assertEqualsCanonicalizing(
            ['SORTING TANPA SJ', 'DISTRIBUSI GABUNGAN'],
            $this->namaSekolah($this->halaman(['status' => 'sorting', 'per_page' => 'all']))
        );
        $this->assertEqualsCanonicalizing(
            ['MENUNGGU', 'SORTING KURANG', 'SORTING LEBIH', 'DITERIMA SORTING KURANG', 'SORTING TERHAPUS'],
            $this->namaSekolah($this->halaman(['status' => 'menunggu_sorting', 'per_page' => 'all']))
        );
        $this->assertSame(['DISTRIBUSI TOTAL SAMA'], $this->namaSekolah($this->halaman(['status' => 'proses_kirim'])));
        $this->assertSame(['SELESAI KLOP'], $this->namaSekolah($this->halaman(['status' => 'selesai'])));

        // Status model dan ringkasan bersama (dashboard) tetap mengikuti alur lamanya.
        $this->assertSame('selesai', CustomerOrder::findOrFail($diterimaBelumKlop['order_id'])->status_order);
        $this->assertSame(1, $this->ringkasan()['selesai_belum_klop']);
    }

    /**
     * Kasus pinggir aturan "Sorting & Gudang Transit = sorting 100%": kurang satu pcs,
     * sorting di beberapa dokumen, baris sorting terhapus, varian, dan order tanpa barang.
     * Dashboard dan Laporan Order Sekolah harus menampilkan angka yang sama.
     */
    public function test_kasus_pinggir_sorting_100_persen_dan_kartu_dashboard_sama_dengan_laporan(): void
    {
        $siswa = fn (array $order, int $jumlah) => DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_siswa' => $jumlah]);

        // Kurang satu pcs di satu barang: total 14 dari 15.
        $kurangSatu = $this->buatOrder('KURANG SATU', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->sorting($kurangSatu, ['BAJU SMK - UK. M' => 10]);
        $this->sorting($kurangSatu, ['TAS SEKOLAH' => 4]);
        $siswa($kurangSatu, 10);

        // Lengkap lewat dua dokumen sorting.
        $duaDokumen = $this->buatOrder('DUA DOKUMEN LENGKAP', ['BAJU SMK - UK. M' => 10, 'TAS SEKOLAH' => 5]);
        $this->sorting($duaDokumen, ['BAJU SMK - UK. M' => 10]);
        $this->sorting($duaDokumen, ['TAS SEKOLAH' => 5]);
        $siswa($duaDokumen, 5);

        // Baris sorting yang dihapus tidak ikut dihitung: tinggal 7 dari 10.
        $barisTerhapus = $this->buatOrder('BARIS SORTING TERHAPUS', ['BAJU SMK - UK. M' => 10]);
        $pengeluaranId = $this->sorting($barisTerhapus, ['BAJU SMK - UK. M' => 7]);
        $hapus = $this->barisSorting($pengeluaranId, $this->barang('BAJU SMK - UK. M'), 3, $barisTerhapus['lines']['BAJU SMK - UK. M']);
        DB::table('pengeluaran_barangs')->where('id', $hapus)->update(['deleted_at' => now()]);
        $siswa($barisTerhapus, 20);

        // Varian: baris induk tidak ikut dihitung, hanya anaknya.
        $varian = function (string $nama, array $anakSorting, int $jumlahSiswa) use ($siswa): array {
            $order = $this->buatOrder($nama, []);
            $barangId = $this->barang('BAJU SMK');
            $indukOrder = $this->barisOrder($order, $barangId, 10);
            $this->barisOrder($order, $barangId, 4, $indukOrder);
            $this->barisOrder($order, $barangId, 6, $indukOrder);
            DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_qty' => 10]);
            $pengeluaranId = $this->pengeluaran($order);
            $indukSorting = $this->barisSorting($pengeluaranId, $barangId, 10, $indukOrder);
            foreach ($anakSorting as $qty) {
                $this->barisSorting($pengeluaranId, $barangId, $qty, null, $indukSorting);
            }
            $siswa($order, $jumlahSiswa);

            return $order;
        };
        $varianLengkap = $varian('VARIAN LENGKAP', [4, 6], 15);
        $varianKurang = $varian('VARIAN KURANG', [4, 5], 30);

        // Order tanpa baris barang: 0 = 0 tidak dianggap sorting selesai.
        $tanpaBarang = $this->buatOrder('TANPA BARANG', []);
        $siswa($tanpaBarang, 40);

        $laporan = $this->halaman(['per_page' => 'all']);
        $status = $laporan->viewData('statusPerOrder');
        foreach ([$kurangSatu, $barisTerhapus, $varianKurang, $tanpaBarang] as $order) {
            $this->assertSame('menunggu_sorting', $status[$order['order_id']], $order['nama']);
        }
        foreach ([$duaDokumen, $varianLengkap] as $order) {
            $this->assertSame('sorting', $status[$order['order_id']], $order['nama']);
        }

        $this->assertSame(
            ['jumlah_sekolah' => 6, 'menunggu_sorting' => 4, 'sorting' => 2, 'proses_kirim' => 0, 'selesai' => 0, 'selesai_belum_klop' => 0],
            $laporan->viewData('ringkasan')
        );
        $this->assertSame(['' => 120, 'menunggu_sorting' => 100, 'sorting' => 20, 'proses_kirim' => 0, 'selesai' => 0], $this->angkaKartu($laporan));
        $this->assertSame(['' => 6, 'menunggu_sorting' => 4, 'sorting' => 2, 'proses_kirim' => 0, 'selesai' => 0], $this->sekolahKartu($laporan));

        $dashboard = $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $this->assertSame($this->angkaKartu($laporan), $this->angkaKartu($dashboard));
        $this->assertSame($this->sekolahKartu($laporan), $this->sekolahKartu($dashboard));

        // 100 dari 120 siswa = 83,3%; 20 dari 120 = 16,7%.
        $antrian = $this->kartuStatus($dashboard, 'menunggu_sorting');
        $this->assertStringContainsString('>83,3%</span>', $antrian);
        $this->assertStringContainsString('<span>Belum 100%</span>', $antrian);
        $this->assertStringContainsString('title="Total qty sorting belum sama dengan total qty order', $antrian);
        $sorting = $this->kartuStatus($dashboard, 'sorting');
        $this->assertStringContainsString('>16,7%</span>', $sorting);
        $this->assertStringContainsString('<span>Sorting 100%</span>', $sorting);
        $this->assertStringContainsString('title="Total qty sorting sudah sama dengan total qty order', $sorting);
        $this->assertStringContainsString('Sorting &amp; Gudang Transit', $sorting);

        // Melengkapi satu pcs yang kurang langsung memindahkan sekolah ke Sorting & Gudang Transit.
        $this->sorting($kurangSatu, ['TAS SEKOLAH' => 1]);
        $setelah = $this->halaman();
        $this->assertSame('sorting', $setelah->viewData('statusPerOrder')[$kurangSatu['order_id']]);
        $this->assertSame(['' => 6, 'menunggu_sorting' => 3, 'sorting' => 3, 'proses_kirim' => 0, 'selesai' => 0], $this->sekolahKartu($setelah));
    }

    public function test_qty_belum_dikirim_menahan_order_di_sorting_meski_total_sorting_sudah_klop(): void
    {
        $kota = DB::table('kotas')->insertGetId([
            'nama_kota' => 'Kutai Barat', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $belumMasukSuratJalan = [];
        foreach ([['SMK KESEHATAN BUDI BAKTI', 40, 20], ['SMK KESEHATAN KARTINI', 240, 120]] as [$nama, $qtyOrder, $qtyDikirim]) {
            $order = $this->buatOrder($nama, ['BAJU SMK - UK. M' => $qtyOrder]);
            DB::table('customers')->where('id', $order['customer_id'])->update(['kota_id' => $kota]);
            $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => $qtyDikirim])]);
            $belumMasukSuratJalan[] = [$order, $this->sorting($order, ['BAJU SMK - UK. M' => $qtyOrder - $qtyDikirim])];
        }

        $terkirim = $this->halaman(['kota_id' => $kota, 'status' => 'proses_kirim']);
        $this->assertSame([], $this->namaSekolah($terkirim));
        $this->assertSame(['sorting' => 2, 'proses_kirim' => 0], array_intersect_key(
            $terkirim->viewData('ringkasan'), array_flip(['sorting', 'proses_kirim'])
        ));

        $sorting = $this->halaman(['kota_id' => $kota, 'status' => 'sorting']);
        $this->assertSame(['SMK KESEHATAN BUDI BAKTI', 'SMK KESEHATAN KARTINI'], $this->namaSekolah($sorting));
        $this->assertSame([20, 120], $sorting->viewData('orders')->pluck('shipped_qty')->map(fn ($qty) => (int) $qty)->all());
        foreach (['SMK KESEHATAN BUDI BAKTI' => 20, 'SMK KESEHATAN KARTINI' => 120] as $nama => $belumDikirim) {
            $this->assertSame(1, preg_match('~<tr>(?:(?!</tr>).)*<td>' . preg_quote($nama, '~') . '</td>(?:(?!</tr>).)*</tr>~s', $sorting->getContent(), $baris));
            $this->assertMatchesRegularExpression('~<td class="text-right">' . $belumDikirim . '</td>\s*<td class="text-center">~', $baris[0]);
            $this->assertStringContainsString('Sorting &amp; Gudang Transit', $baris[0]);
        }
        $this->assertSame(2, $this->halaman(['status' => 'sorting'])->viewData('ringkasanKota')['sorting'][0]['jumlah']);

        Excel::fake();
        $this->actingAs($this->admin)
            ->get(route('reports.customer_order.export', ['kota_id' => $kota, 'status' => 'sorting']))
            ->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) {
            $hasil = $export->query()->get()->map(fn ($order) => $export->map($order))->all();
            $this->assertSame([20, 120], array_column($hasil, 6));
            $this->assertSame(['Sorting & Gudang Transit', 'Sorting & Gudang Transit'], array_column($hasil, 7));

            return true;
        });

        foreach ($belumMasukSuratJalan as [$order, $pengeluaranId]) {
            $this->suratJalan($order, [$pengeluaranId]);
        }
        $lengkap = $this->halaman(['kota_id' => $kota, 'status' => 'proses_kirim']);
        $this->assertSame(['SMK KESEHATAN BUDI BAKTI', 'SMK KESEHATAN KARTINI'], $this->namaSekolah($lengkap));
        $this->assertSame([40, 240], $lengkap->viewData('orders')->pluck('shipped_qty')->map(fn ($qty) => (int) $qty)->all());
        $this->assertSame(0, $lengkap->viewData('ringkasan')['sorting']);
    }

    public function test_export_memakai_status_dan_filter_yang_sama_dengan_laporan(): void
    {
        $antrian = $this->buatOrder('EXPORT ANTRIAN', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($antrian, [$this->sorting($antrian, ['BAJU SMK - UK. M' => 4])]);
        $sorting = $this->buatOrder('EXPORT SORTING', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($sorting, [$this->sorting($sorting, ['BAJU SMK - UK. M' => 4])]);
        $this->sorting($sorting, ['BAJU SMK - UK. M' => 6]);
        $klop = $this->buatOrder('EXPORT DISTRIBUSI', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])]);

        foreach ([
            'sorting' => [$sorting, 'Sorting & Gudang Transit'],
            'menunggu_sorting' => [$antrian, 'Antrian Sorting'],
        ] as $status => [$order, $label]) {
            Excel::fake();
            $this->actingAs($this->admin)
                ->get(route('reports.customer_order.export', ['status' => $status]))
                ->assertOk();
            Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) use ($order, $label) {
                $rows = $export->query()->get();
                $this->assertSame([$order['order_id']], $rows->pluck('id')->all());
                $this->assertSame($label, $export->map($rows->first())[7]);

                return true;
            });
        }
    }

    public function test_status_laporan_menghitung_baris_anak_aktif_satu_kali(): void
    {
        $order = $this->buatOrder('ORDER VARIAN', []);
        DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_qty' => 10]);
        $barangId = $this->barang('BAJU SMK - UK. M');
        $indukOrder = $this->barisOrder($order, $barangId, 10);
        $this->barisOrder($order, $barangId, 4, $indukOrder);
        $this->barisOrder($order, $barangId, 6, $indukOrder);

        $pengeluaranId = $this->pengeluaran($order);
        $indukSortir = $this->barisSorting($pengeluaranId, $barangId, 10, $indukOrder);
        $this->barisSorting($pengeluaranId, $barangId, 4, null, $indukSortir);
        $this->barisSorting($pengeluaranId, $barangId, 6, null, $indukSortir);
        $this->suratJalan($order, [$pengeluaranId]);

        $response = $this->halaman();
        $this->assertSame('proses_kirim', $response->viewData('statusPerOrder')[$order['order_id']]);
        $this->assertSame(1, $response->viewData('ringkasan')['proses_kirim']);
    }

    public function test_qty_pengiriman_tetap_sama_untuk_anak_aktif_terhapus_null_dan_bertingkat(): void
    {
        $barangId = $this->barang('BAJU SMK');

        $dikirim = $this->buatOrder('SMKN ANAK AKTIF', ['BAJU SMK' => 10]);
        $pengeluaran = $this->pengeluaran($dikirim);
        $induk = $this->barisSorting($pengeluaran, $barangId, 50, $dikirim['lines']['BAJU SMK']);
        $this->barisSorting($pengeluaran, $barangId, 4, null, $induk);
        $this->barisSorting($pengeluaran, $barangId, 6, null, $induk);
        $anakTerhapus = $this->barisSorting($pengeluaran, $barangId, 99, null, $induk);
        DB::table('pengeluaran_barangs')->where('id', $anakTerhapus)->update(['deleted_at' => now()]);
        $this->suratJalan($dikirim, [$pengeluaran]);

        $diterima = $this->buatOrder('SMKN ANAK TERHAPUS', ['BAJU SMK' => 7]);
        $pengeluaran = $this->pengeluaran($diterima);
        $induk = $this->barisSorting($pengeluaran, $barangId, 7, $diterima['lines']['BAJU SMK']);
        $anakTerhapus = $this->barisSorting($pengeluaran, $barangId, 99, null, $induk);
        DB::table('pengeluaran_barangs')->where('id', $anakTerhapus)->update(['deleted_at' => now()]);
        $this->suratJalan($diterima, [$pengeluaran], diterima: true);

        $anakNull = $this->buatOrder('SMKN ANAK NULL', ['BAJU SMK' => 9]);
        $pengeluaran = $this->pengeluaran($anakNull);
        $induk = $this->barisSorting($pengeluaran, $barangId, 9, $anakNull['lines']['BAJU SMK']);
        $anak = $this->barisSorting($pengeluaran, $barangId, 1, null, $induk);
        DB::table('pengeluaran_barangs')->where('id', $anak)->update(['qty' => null]);
        $this->suratJalan($anakNull, [$pengeluaran]);

        $bertingkat = $this->buatOrder('SMKN TIGA TINGKAT', ['BAJU SMK' => 15]);
        $pengeluaran = $this->pengeluaran($bertingkat);
        $akar = $this->barisSorting($pengeluaran, $barangId, 15, $bertingkat['lines']['BAJU SMK']);
        $tengah = $this->barisSorting($pengeluaran, $barangId, 6, null, $akar);
        $this->barisSorting($pengeluaran, $barangId, 2, null, $tengah);
        $this->barisSorting($pengeluaran, $barangId, 5, null, $akar);
        $this->suratJalan($bertingkat, [$pengeluaran]);

        $orders = $this->halaman()->viewData('orders')->keyBy('id');
        $this->assertSame([10, 0], [(int) $orders[$dikirim['order_id']]->shipped_qty, (int) $orders[$dikirim['order_id']]->received_qty]);
        $this->assertSame([7, 7], [(int) $orders[$diterima['order_id']]->shipped_qty, (int) $orders[$diterima['order_id']]->received_qty]);
        $this->assertSame([0, 0], [(int) $orders[$anakNull['order_id']]->shipped_qty, (int) $orders[$anakNull['order_id']]->received_qty]);
        $this->assertSame([11, 0], [(int) $orders[$bertingkat['order_id']]->shipped_qty, (int) $orders[$bertingkat['order_id']]->received_qty]);
    }

    public function test_filter_kabupaten_kota_menyaring_tabel_dan_kartu(): void
    {
        $kota = fn (string $nama) => DB::table('kotas')->insertGetId(['nama_kota' => $nama, 'created_at' => now(), 'updated_at' => now()]);
        $samarinda = $kota('Kota Samarinda');
        $balikpapan = $kota('Kota Balikpapan');
        $kota('Kutai Barat');

        $klop = $this->buatOrder('SMKN 1 SAMARINDA', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])], diterima: true);
        $menunggu = $this->buatOrder('SMKN 2 SAMARINDA', ['BAJU SMK - UK. M' => 10]);
        $lain = $this->buatOrder('SMKN 1 BALIKPAPAN', ['BAJU SMK - UK. M' => 10]);
        DB::table('customers')->whereIn('id', [$klop['customer_id'], $menunggu['customer_id']])->update(['kota_id' => $samarinda]);
        DB::table('customers')->where('id', $lain['customer_id'])->update(['kota_id' => $balikpapan]);

        $response = $this->halaman(['kota_id' => $samarinda])
            ->assertSee('name="kota_id"', false)
            ->assertSee('Kota Balikpapan')
            // Kota yang sekolahnya tidak punya order tidak jadi pilihan.
            ->assertDontSee('Kutai Barat')
            // Kartu tetap membawa filter kota.
            ->assertSee(route('reports.customer_order', ['kota_id' => $samarinda, 'status' => 'selesai']));

        $this->assertEqualsCanonicalizing(['SMKN 1 SAMARINDA', 'SMKN 2 SAMARINDA'], $this->namaSekolah($response));
        $this->assertSame(
            ['jumlah_sekolah' => 2, 'menunggu_sorting' => 1, 'sorting' => 0, 'proses_kirim' => 0, 'selesai' => 1, 'selesai_belum_klop' => 0],
            $response->viewData('ringkasan')
        );
        $this->assertSame(['SMKN 1 BALIKPAPAN'], $this->namaSekolah($this->halaman(['kota_id' => $balikpapan])));
        $this->assertSame(['SMKN 1 SAMARINDA'], $this->namaSekolah($this->halaman(['kota_id' => $samarinda, 'status' => 'selesai_klop'])));
    }

    public function test_ringkasan_kota_memuat_empat_tahap_dan_menggabungkan_semua_order_selesai(): void
    {
        $samarinda = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);
        $balikpapan = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Balikpapan', 'created_at' => now(), 'updated_at' => now()]);
        $diKota = function (string $nama, int $kotaId): array {
            $order = $this->buatOrder($nama, ['BAJU SMK - UK. M' => 10]);
            DB::table('customers')->where('id', $order['customer_id'])->update(['kota_id' => $kotaId]);

            return $order;
        };

        $diKota('MENUNGGU SAMARINDA A', $samarinda);
        $diKota('MENUNGGU SAMARINDA B', $samarinda);
        $this->buatOrder('MENUNGGU TANPA KOTA', ['BAJU SMK - UK. M' => 10]);
        $sorting = $diKota('SORTING BALIKPAPAN', $balikpapan);
        $this->sorting($sorting, ['BAJU SMK - UK. M' => 10]);
        $kirim = $diKota('KIRIM SAMARINDA', $samarinda);
        $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 5])]);
        $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 5])]);
        $selesaiKlop = $diKota('SELESAI KLOP BALIKPAPAN', $balikpapan);
        $this->suratJalan($selesaiKlop, [$this->sorting($selesaiKlop, ['BAJU SMK - UK. M' => 10])], diterima: true);
        $selesaiBelumKlop = $diKota('SELESAI BELUM KLOP SAMARINDA', $samarinda);
        $this->suratJalan($selesaiBelumKlop, [$this->sorting($selesaiBelumKlop, ['BAJU SMK - UK. M' => 3])], diterima: true);
        $this->suratJalan($selesaiBelumKlop, [$this->sorting($selesaiBelumKlop, ['BAJU SMK - UK. M' => 7])]);

        $response = $this->halaman();
        $this->assertSame([
            'menunggu_sorting' => [
                ['kota_id' => $samarinda, 'nama_kota' => 'Kota Samarinda', 'jumlah' => 2],
                ['kota_id' => null, 'nama_kota' => 'Tanpa kota', 'jumlah' => 1],
            ],
            'sorting' => [['kota_id' => $balikpapan, 'nama_kota' => 'Kota Balikpapan', 'jumlah' => 1]],
            'proses_kirim' => [['kota_id' => $samarinda, 'nama_kota' => 'Kota Samarinda', 'jumlah' => 1]],
            'selesai' => [
                ['kota_id' => $balikpapan, 'nama_kota' => 'Kota Balikpapan', 'jumlah' => 1],
                ['kota_id' => $samarinda, 'nama_kota' => 'Kota Samarinda', 'jumlah' => 1],
            ],
        ], $response->viewData('ringkasanKota'));
        $response->assertSee('data-ringkasan-kota', false)
            ->assertSee('Sorting & Gudang Transit')
            ->assertSee('Distribusi & Checklist');
        $this->assertSame(7, $response->viewData('ringkasan')['jumlah_sekolah']);
        $this->assertSame([], $this->halaman(['kota_id' => $samarinda])->viewData('ringkasanKota'));
        $this->halaman(['kota_id' => $samarinda])->assertDontSee('data-ringkasan-kota', false);
    }

    public function test_ringkasan_kota_mengikuti_pencarian_dan_tanggal_tetapi_mengabaikan_filter_status(): void
    {
        $kotaId = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);
        $pertama = $this->buatOrder('TARGET MENUNGGU', ['BAJU SMK - UK. M' => 10]);
        $kedua = $this->buatOrder('TARGET SORTING', ['BAJU SMK - UK. M' => 10]);
        $lain = $this->buatOrder('LAIN', ['BAJU SMK - UK. M' => 10]);
        DB::table('customers')->whereIn('id', [$pertama['customer_id'], $kedua['customer_id'], $lain['customer_id']])->update(['kota_id' => $kotaId]);
        $this->sorting($kedua, ['BAJU SMK - UK. M' => 10]);
        DB::table('customer_orders')->where('id', $lain['order_id'])->update(['tanggal' => '2025-01-01']);

        $filter = ['search' => 'TARGET', 'tanggal_from' => '2026-01-01', 'status' => 'sorting'];
        $response = $this->halaman($filter);

        $this->assertSame([$kedua['order_id']], $response->viewData('orders')->pluck('id')->all());
        $this->assertSame([
            ['kota_id' => $kotaId, 'nama_kota' => 'Kota Samarinda', 'jumlah' => 1],
        ], $response->viewData('ringkasanKota')['menunggu_sorting']);
        $this->assertSame([
            ['kota_id' => $kotaId, 'nama_kota' => 'Kota Samarinda', 'jumlah' => 1],
        ], $response->viewData('ringkasanKota')['sorting']);
        $this->assertSame([], $response->viewData('ringkasanKota')['proses_kirim']);
        $this->assertSame([], $response->viewData('ringkasanKota')['selesai']);
    }

    public function test_label_baru_tampil_di_filter_kartu_dan_baris_tanpa_mengubah_nilai_status(): void
    {
        $sorting = $this->buatOrder('SMKN SORTING', ['BAJU SMK - UK. M' => 10]);
        $this->sorting($sorting, ['BAJU SMK - UK. M' => 10]);
        $kirim = $this->buatOrder('SMKN KIRIM', ['BAJU SMK - UK. M' => 10]);
        $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 5])]);
        $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 5])]);

        $response = $this->halaman();

        $this->assertMatchesRegularExpression('~<option value="sorting"\s*>Sorting &amp; Gudang Transit</option>~', $response->getContent());
        $this->assertMatchesRegularExpression('~<option value="proses_kirim"\s*>Distribusi &amp; Checklist</option>~', $response->getContent());
        $response->assertSee('data-status="sorting"', false)
            ->assertSee('data-status="proses_kirim"', false)
            ->assertSee('Sorting & Gudang Transit')
            ->assertSee('Distribusi & Checklist');
        $this->assertSame([$sorting['order_id']], $this->halaman(['status' => 'sorting'])->viewData('orders')->pluck('id')->all());
        $this->assertSame([$kirim['order_id']], $this->halaman(['status' => 'proses_kirim'])->viewData('orders')->pluck('id')->all());
    }

    public function test_cari_nama_sekolah_dari_data_sekolah(): void
    {
        $balikpapan = $this->buatOrder('SMKN 8 BALIKPAPAN', ['BAJU SMK - UK. M' => 10]);
        $this->buatOrder('SMKN 1 SAMARINDA', ['BAJU SMK - UK. M' => 10]);
        // Seperti data asli: nama sekolah hanya ada di data sekolah, nama_customer di order kosong.
        DB::table('customer_orders')->update(['nama_customer' => null]);

        $response = $this->halaman(['search' => 'balikpapan']);

        $this->assertSame([$balikpapan['order_id']], $response->viewData('orders')->pluck('id')->all());
        $this->assertSame(1, $response->viewData('ringkasan')['jumlah_sekolah']);
        $response->assertSee('SMKN 8 BALIKPAPAN');
        // Nomor order tetap bisa dicari.
        $this->assertCount(2, $this->halaman(['search' => 'CO-UJI'])->viewData('orders'));
    }

    public function test_jumlah_siswa_di_laporan_mengikuti_nilai_order_dan_tidak_mengubah_qty(): void
    {
        $berisi = $this->buatOrder('SMKN JUMLAH SISWA', ['BAJU SMK - UK. M' => 100]);
        DB::table('customer_orders')->where('id', $berisi['order_id'])->update(['jumlah_siswa' => 27]);
        $kosong = $this->buatOrder('SMKN SISWA KOSONG', ['BAJU SMK - UK. M' => 5]);
        DB::table('customer_orders')->where('id', $kosong['order_id'])->update(['jumlah_siswa' => null]);

        $response = $this->halaman(['search' => 'SMKN JUMLAH SISWA']);
        $response->assertSeeInOrder(['<th>Sekolah</th>', '<th class="text-right" style="width: 125px">Jumlah Siswa</th>', '<th class="text-right" style="width: 120px">Qty Order</th>'], false);
        $this->assertMatchesRegularExpression('~<td>SMKN JUMLAH SISWA</td>\s*<td class="text-right">27</td>\s*<td class="text-right">100</td>~', $response->getContent());
        $this->assertSame(100, (int) $response->viewData('orders')->first()->jumlah_qty);

        $responseKosong = $this->halaman(['search' => 'SMKN SISWA KOSONG']);
        $this->assertMatchesRegularExpression('~<td>SMKN SISWA KOSONG</td>\s*<td class="text-right">0</td>\s*<td class="text-right">5</td>~', $responseKosong->getContent());
        $this->assertStringContainsString('<span class="angka">27</span>', $this->kartuStatus($response, ''));
        $this->assertStringContainsString('<span class="angka">27</span>', $this->kartuStatus($response, 'menunggu_sorting'));
        $this->assertStringContainsString('<span class="angka">0</span>', $this->kartuStatus($responseKosong, 'menunggu_sorting'));
        $this->assertStringContainsString('>1 sekolah</span>', $this->kartuStatus($responseKosong, 'menunggu_sorting'));
        $this->halaman(['search' => 'SEKOLAH TIDAK ADA'])
            ->assertSee('<td colspan="11" class="text-center text-muted">Tidak ada data</td>', false);
    }

    public function test_jumlah_siswa_kartu_mengikuti_status_dan_filter_tanpa_terbatas_paginasi(): void
    {
        $menunggu = $this->buatOrder('MENUNGGU SISWA', ['BAJU' => 10]);
        $sorting = $this->buatOrder('SORTING SISWA', ['BAJU' => 10]);
        $this->sorting($sorting, ['BAJU' => 10]);
        $distribusi = $this->buatOrder('DISTRIBUSI SISWA', ['BAJU' => 10]);
        $this->suratJalan($distribusi, [$this->sorting($distribusi, ['BAJU' => 10])]);
        $selesai = $this->buatOrder('SELESAI SISWA', ['BAJU' => 10]);
        $this->suratJalan($selesai, [$this->sorting($selesai, ['BAJU' => 10])], diterima: true);
        $belumKlop = $this->buatOrder('SELESAI BELUM KLOP SISWA', ['BAJU' => 5, 'TAS' => 5]);
        $this->suratJalan($belumKlop, [$this->sorting($belumKlop, ['BAJU' => 10])], diterima: true);

        foreach ([[$menunggu, 11], [$sorting, 22], [$distribusi, 33], [$selesai, 44], [$belumKlop, 55]] as [$order, $jumlahSiswa]) {
            DB::table('customer_orders')->where('id', $order['order_id'])->update(['jumlah_siswa' => $jumlahSiswa]);
        }
        foreach (range(1, 6) as $nomor) {
            $this->buatOrder("MENUNGGU TANPA JUMLAH SISWA {$nomor}", ['BAJU' => 10]);
        }

        $response = $this->halaman(['per_page' => '10']);
        $this->assertCount(10, $response->viewData('orders'));
        $this->assertSame([
            'menunggu_sorting' => 11,
            'sorting' => 22,
            'proses_kirim' => 33,
            'selesai' => 99,
            'jumlah_sekolah' => 165,
        ], $response->viewData('siswaPerStatus'));
        foreach (['' => 165, 'menunggu_sorting' => 11, 'sorting' => 22, 'proses_kirim' => 33, 'selesai' => 99] as $status => $jumlahSiswa) {
            $this->assertStringContainsString("<span class=\"angka\">{$jumlahSiswa}</span>", $this->kartuStatus($response, $status));
        }

        $filterStatus = $this->halaman(['status' => 'sorting', 'per_page' => '10']);
        $this->assertSame($response->viewData('siswaPerStatus'), $filterStatus->viewData('siswaPerStatus'));

        $kota = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Siswa', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('customers')->whereIn('id', [$menunggu['customer_id'], $selesai['customer_id']])->update(['kota_id' => $kota]);
        $filterKota = $this->halaman(['kota_id' => $kota, 'per_page' => '10']);
        $this->assertSame([
            'menunggu_sorting' => 11,
            'sorting' => 0,
            'proses_kirim' => 0,
            'selesai' => 44,
            'jumlah_sekolah' => 55,
        ], $filterKota->viewData('siswaPerStatus'));
    }

    public function test_filter_aneh_di_url_tidak_membuat_error(): void
    {
        $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 10]);

        foreach ([
            ['search' => ['x']],
            ['status' => ['sorting']],
            ['status' => 'tidak_dikenal'],
            ['tanggal_from' => ['2026-01-01'], 'tanggal_to' => 'bukan-tanggal'],
            ['kota_id' => ['1']],
            ['sort_order' => ['asc'], 'sort_by' => ['nomor']],
            ['per_page' => '-5'],
        ] as $query) {
            // Filter yang tidak bisa dipakai diabaikan, jadi sekolahnya tetap tampil.
            $this->assertSame(1, $this->halaman($query)->viewData('ringkasan')['jumlah_sekolah'], json_encode($query));
            $this->actingAs($this->admin)->get(route('reports.customer_order.export', $query))->assertOk();
        }
    }

    public function test_pilihan_per_page_termasuk_semua(): void
    {
        foreach (range(1, 12) as $nomor) {
            $this->buatOrder("SMKN {$nomor}", ['BAJU SMK - UK. M' => 10]);
        }

        $this->assertCount(10, $this->halaman()->viewData('orders'));
        $this->assertCount(12, $this->halaman(['per_page' => '25'])->viewData('orders'));

        $semua = $this->halaman(['per_page' => 'all'])->viewData('orders');
        $this->assertCount(12, $semua);
        $this->assertSame(1, $semua->lastPage());
        // Kartu status tetap membawa pilihan "Semua".
        $this->halaman(['per_page' => 'all'])
            ->assertSee(route('reports.customer_order', ['per_page' => 'all', 'status' => 'sorting']));

        // Nilai di luar pilihan kembali ke 10.
        $this->assertCount(10, $this->halaman(['per_page' => '7'])->viewData('orders'));
        $this->assertSame('10', $this->halaman(['per_page' => '7'])->viewData('filter')['per_page']);
    }

    public function test_jumlah_kueri_halaman_tidak_bertambah_per_baris(): void
    {
        $buatSemuaStatus = function (string $akhiran): void {
            $this->buatOrder("SMKN MENUNGGU {$akhiran}", ['BAJU SMK - UK. M' => 10]);
            $sorting = $this->buatOrder("SMKN SORTING {$akhiran}", ['BAJU SMK - UK. M' => 10]);
            $this->sorting($sorting, ['BAJU SMK - UK. M' => 4]);
            $kirim = $this->buatOrder("SMKN KIRIM {$akhiran}", ['BAJU SMK - UK. M' => 10]);
            $this->suratJalan($kirim, [$this->sorting($kirim, ['BAJU SMK - UK. M' => 10])]);
            $klop = $this->buatOrder("SMKN KLOP {$akhiran}", ['BAJU SMK - UK. M' => 10]);
            $this->suratJalan($klop, [$this->sorting($klop, ['BAJU SMK - UK. M' => 10])], diterima: true);
            $kurang = $this->buatOrder("SMKN KURANG {$akhiran}", ['BAJU SMK - UK. M' => 10]);
            $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU SMK - UK. M' => 3])], diterima: true);
        };
        $jumlahKueri = function (array $query = []): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->halaman($query);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $buatSemuaStatus('A');
        // Request pertama memuat role admin dan menandai order selesai; tidak ikut diukur.
        $this->halaman();
        $kueriSemua = $jumlahKueri();
        $kueriSorting = $jumlahKueri(['status' => 'sorting']);

        // Baris jadi tiga kali lipat, jumlah kuerinya harus tetap.
        $buatSemuaStatus('B');
        $buatSemuaStatus('C');

        $this->assertSame($kueriSemua, $jumlahKueri());
        $this->assertSame($kueriSorting, $jumlahKueri(['status' => 'sorting']));
    }

    public function test_koli_dikirim_mencakup_surat_jalan_belum_diverifikasi_dan_diterima_hanya_yang_sudah_diterima(): void
    {
        $order = $this->buatOrder('SMKN KOLI', ['BAJU SMK - UK. M' => 100]);
        $belumVerifikasi = $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 10])]);
        $sudahVerifikasi = $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 20])]);
        $diterima = $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 30])], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $belumVerifikasi)->update(['jumlah_koli' => 2, 'is_verifikasi' => 0]);
        DB::table('surat_jalan_customers')->where('id', $sudahVerifikasi)->update(['jumlah_koli' => 3]);
        DB::table('surat_jalan_customers')->where('id', $diterima)->update(['jumlah_koli' => 4]);

        $tanpaSuratJalan = $this->buatOrder('SMKN TANPA SJ', ['BAJU SMK - UK. M' => 5]);
        $hasil = app(CustomerOrderKoliService::class)->totalsForOrders([$order['order_id'], $tanpaSuratJalan['order_id']]);
        $this->assertSame(['dikirim' => 9, 'diterima' => 4], $hasil[$order['order_id']]);
        $this->assertArrayNotHasKey($tanpaSuratJalan['order_id'], $hasil);

        $halaman = $this->halaman();
        $this->assertSame($hasil, $halaman->viewData('koliPerOrder'));
        $halaman->assertSee('9 koli')->assertSee('4 koli')->assertSee('0 koli');
        $this->assertSame(60, (int) $halaman->viewData('orders')->firstWhere('id', $order['order_id'])->shipped_qty);
        // Alur lama menandai order selesai saat satu SJ terverifikasi diterima; Qty tampil tetap mengikuti alur itu.
        $this->assertSame(60, (int) $halaman->viewData('orders')->firstWhere('id', $order['order_id'])->received_qty);
    }

    public function test_surat_jalan_lama_dan_beberapa_sorting_tidak_menggandakan_koli(): void
    {
        $order = $this->buatOrder('SMKN LAMA', ['BAJU SMK - UK. M' => 100]);
        $sortingPertama = $this->sorting($order, ['BAJU SMK - UK. M' => 10]);
        $sortingKedua = $this->sorting($order, ['BAJU SMK - UK. M' => 20]);
        $baris = DB::table('pengeluaran_barangs')->where('pengeluaran_id', $sortingPertama)->value('id');

        $gabungan = $this->suratJalan($order, [$sortingPertama, $sortingKedua], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $gabungan)->update([
            'customer_order_id' => null, 'pengeluaran_barang_id' => $baris, 'jumlah_koli' => 6,
        ]);
        $hanyaBaris = $this->suratJalan($order, [], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $hanyaBaris)->update([
            'customer_order_id' => null, 'pengeluaran_barang_id' => $baris, 'jumlah_koli' => 3,
        ]);
        $langsung = $this->suratJalan($order, [$sortingPertama, $sortingKedua]);
        DB::table('surat_jalan_customers')->where('id', $langsung)->update(['jumlah_koli' => 2]);

        $hasil = app(CustomerOrderKoliService::class)->totalsForOrders([$order['order_id']]);
        $this->assertSame(['dikirim' => 11, 'diterima' => 9], $hasil[$order['order_id']]);
    }

    public function test_koli_diterima_mengikuti_is_terima_walau_surat_jalan_belum_diverifikasi(): void
    {
        $order = $this->buatOrder('SMKN BELUM VERIFIKASI', ['BAJU SMK - UK. M' => 10]);
        $suratJalan = $this->suratJalan($order, [], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $suratJalan)->update([
            'is_verifikasi' => 0,
            'jumlah_koli' => 5,
        ]);

        $this->assertSame(['dikirim' => 5, 'diterima' => 5], app(CustomerOrderKoliService::class)
            ->totalsForOrders([$order['order_id']])[$order['order_id']]);
    }

    public function test_surat_jalan_yang_digabung_tetap_menghitung_koli_setiap_surat_jalan_sekali(): void
    {
        $order = $this->buatOrder('SMKN GABUNG', ['BAJU SMK - UK. M' => 20]);
        $induk = $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 5])]);
        $anggota = $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 7])], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $induk)->update(['jumlah_koli' => 2]);
        DB::table('surat_jalan_customers')->where('id', $anggota)->update([
            'jumlah_koli' => 3,
            'gabung_ke_id' => $induk,
        ]);

        $this->assertSame(['dikirim' => 5, 'diterima' => 3], app(CustomerOrderKoliService::class)
            ->totalsForOrders([$order['order_id']])[$order['order_id']]);
    }

    public function test_surat_jalan_terhapus_sorting_terhapus_dan_koli_null_tidak_menambah_total(): void
    {
        $order = $this->buatOrder('SMKN HAPUS', ['BAJU SMK - UK. M' => 100]);
        $sorting = $this->sorting($order, ['BAJU SMK - UK. M' => 10]);
        $baris = DB::table('pengeluaran_barangs')->where('pengeluaran_id', $sorting)->value('id');
        $terhapus = $this->suratJalan($order, [$sorting], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $terhapus)->update(['jumlah_koli' => 99, 'deleted_at' => now()]);
        $null = $this->suratJalan($order, [$sorting]);
        DB::table('surat_jalan_customers')->where('id', $null)->update(['jumlah_koli' => null]);

        $legacyBaris = $this->suratJalan($order, [], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $legacyBaris)->update([
            'customer_order_id' => null, 'pengeluaran_barang_id' => $baris, 'jumlah_koli' => 8,
        ]);
        DB::table('pengeluaran_barangs')->where('id', $baris)->update(['deleted_at' => now()]);
        $legacyPivot = $this->suratJalan($order, [$sorting], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $legacyPivot)->update(['customer_order_id' => null, 'jumlah_koli' => 7]);
        DB::table('pengeluarans')->where('id', $sorting)->update(['deleted_at' => now()]);

        $this->assertSame(['dikirim' => 0, 'diterima' => 0], app(CustomerOrderKoliService::class)
            ->totalsForOrders([$order['order_id']])[$order['order_id']]);
    }

    public function test_koli_tiap_order_terpisah_dan_filter_hanya_menghitung_order_yang_tampil(): void
    {
        $pertama = $this->buatOrder('SMKN PERTAMA', ['BAJU SMK - UK. M' => 20]);
        $kedua = $this->buatOrder('SMKN KEDUA', ['BAJU SMK - UK. M' => 20]);
        $sjPertama = $this->suratJalan($pertama, [$this->sorting($pertama, ['BAJU SMK - UK. M' => 5])]);
        $sjKedua = $this->suratJalan($kedua, [$this->sorting($kedua, ['BAJU SMK - UK. M' => 7])], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $sjPertama)->update(['jumlah_koli' => 2]);
        DB::table('surat_jalan_customers')->where('id', $sjKedua)->update(['jumlah_koli' => 4]);

        $hasil = app(CustomerOrderKoliService::class)->totalsForOrders([$pertama['order_id'], $kedua['order_id']]);
        $this->assertSame(['dikirim' => 2, 'diterima' => 0], $hasil[$pertama['order_id']]);
        $this->assertSame(['dikirim' => 4, 'diterima' => 4], $hasil[$kedua['order_id']]);

        $filtered = $this->halaman(['search' => 'PERTAMA']);
        $this->assertSame([$pertama['order_id'] => ['dikirim' => 2, 'diterima' => 0]], $filtered->viewData('koliPerOrder'));
        $filtered->assertSee('2 koli')->assertDontSee('4 koli');
    }

    public function test_kecamatan_tampil_di_bawah_kota(): void
    {
        $kotaId = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);
        $kecamatanId = DB::table('kecamatans')->insertGetId(['nama_kecamatan' => 'Sungai Kunjang', 'created_at' => now(), 'updated_at' => now()]);
        $berkecamatan = $this->buatOrder('SMKN BERKECAMATAN', ['BAJU SMK - UK. M' => 1]);
        DB::table('customers')->where('id', $berkecamatan['customer_id'])->update(['kota_id' => $kotaId, 'kecamatan_id' => $kecamatanId]);
        $tanpaKecamatan = $this->buatOrder('SMKN TANPA KECAMATAN', ['BAJU SMK - UK. M' => 1]);
        DB::table('customers')->where('id', $tanpaKecamatan['customer_id'])->update(['kota_id' => $kotaId]);

        $konten = $this->halaman()->getContent();
        // Nama kecamatan langsung, tanpa awalan "Kec."; sekolah tanpa kecamatan hanya menampilkan kota.
        $this->assertMatchesRegularExpression('~<td>Kota Samarinda<div class="small text-muted">Sungai Kunjang</div></td>\s*<td>SMKN BERKECAMATAN</td>~', $konten);
        $this->assertMatchesRegularExpression('~<td>Kota Samarinda</td>\s*<td>SMKN TANPA KECAMATAN</td>~', $konten);
    }

    public function test_nomor_urut_meneruskan_paginasi_dan_kota_sebelum_sekolah(): void
    {
        $kotaId = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);
        for ($i = 1; $i <= 12; $i++) {
            $order = $this->buatOrder("SMKN {$i}", ['BAJU SMK - UK. M' => 1]);
            DB::table('customers')->where('id', $order['customer_id'])->update(['kota_id' => $kotaId]);
        }

        $halamanDua = $this->halaman(['page' => 2]);
        $this->assertSame(11, $halamanDua->viewData('orders')->firstItem());
        $halamanDua->assertSee('<th style="width: 65px">No.</th>', false)
            ->assertSeeInOrder(['<th>Kabupaten/Kota</th>', '<th>Sekolah</th>'], false);
        $this->assertMatchesRegularExpression('~<tr>\s*<td>11</td>\s*<td>2026-09-01</td>\s*<td>Kota Samarinda</td>\s*<td>SMKN~', $halamanDua->getContent());
        $this->assertMatchesRegularExpression('~<tr>\s*<td>12</td>\s*<td>2026-09-01</td>\s*<td>Kota Samarinda</td>\s*<td>SMKN~', $halamanDua->getContent());

        $filtered = $this->halaman(['search' => 'SMKN 12']);
        $this->assertMatchesRegularExpression('~<tr>\s*<td>1</td>\s*<td>2026-09-01</td>\s*<td>Kota Samarinda</td>\s*<td>SMKN 12</td>~', $filtered->getContent());
    }

    public function test_order_diurutkan_berdasarkan_nama_kota_dengan_kota_kosong_terakhir(): void
    {
        $samarinda = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);
        $balikpapan = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Balikpapan', 'created_at' => now(), 'updated_at' => now()]);

        $orderSamarinda = $this->buatOrder('SMKN SAMARINDA', ['BAJU SMK - UK. M' => 1]);
        DB::table('customers')->where('id', $orderSamarinda['customer_id'])->update(['kota_id' => $samarinda]);
        DB::table('customer_orders')->where('id', $orderSamarinda['order_id'])->update(['tanggal' => '2026-12-01']);
        $tanpaKota = $this->buatOrder('SMKN TANPA KOTA', ['BAJU SMK - UK. M' => 1]);
        $balikpapanIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $order = $this->buatOrder("SMKN BALIKPAPAN {$i}", ['BAJU SMK - UK. M' => 1]);
            DB::table('customers')->where('id', $order['customer_id'])->update(['kota_id' => $balikpapan]);
            $balikpapanIds[] = $order['order_id'];
        }

        $this->assertSame($balikpapanIds, $this->halaman()->viewData('orders')->pluck('id')->all());
        $this->assertSame([$orderSamarinda['order_id'], $tanpaKota['order_id']],
            $this->halaman(['page' => 2])->viewData('orders')->pluck('id')->all());
        $this->assertSame([...$balikpapanIds, $orderSamarinda['order_id'], $tanpaKota['order_id']],
            $this->halaman(['per_page' => 'all', 'sort_by' => 'tanggal', 'sort_order' => 'desc'])
                ->viewData('orders')->pluck('id')->all());
        $this->assertSame($balikpapanIds, $this->halaman(['kota_id' => $balikpapan])->viewData('orders')->pluck('id')->all());
    }

    public function test_urutan_kota_tetap_membatasi_order_milik_penyedia_yang_login(): void
    {
        $penyedia = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia Uji', 'jenis' => 'penyedia', 'created_at' => now(), 'updated_at' => now()]);
        $penyediaLain = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia Lain', 'jenis' => 'penyedia', 'created_at' => now(), 'updated_at' => now()]);
        $this->admin->forceFill(['penyedia_id' => $penyedia])->save();
        $kotaId = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Samarinda', 'created_at' => now(), 'updated_at' => now()]);

        $milikSendiri = $this->buatOrder('SMKN MILIK SENDIRI', ['BAJU SMK - UK. M' => 1]);
        $milikLain = $this->buatOrder('SMKN MILIK LAIN', ['BAJU SMK - UK. M' => 1]);
        DB::table('customer_orders')->where('id', $milikSendiri['order_id'])->update(['penyedia_id' => $penyedia]);
        DB::table('customer_orders')->where('id', $milikLain['order_id'])->update(['penyedia_id' => $penyediaLain]);
        DB::table('customers')->whereIn('id', [$milikSendiri['customer_id'], $milikLain['customer_id']])->update(['kota_id' => $kotaId]);

        $response = $this->halaman();
        $this->assertSame([$milikSendiri['order_id']], $response->viewData('orders')->pluck('id')->all());
        $this->assertSame(1, $response->viewData('ringkasan')['jumlah_sekolah']);
        $this->assertSame(1, $response->viewData('ringkasanKota')['menunggu_sorting'][0]['jumlah']);
    }

    // ---------------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------------

    private function ringkasan(): array
    {
        $service = app(RingkasanOrderSekolahService::class);
        $service->tandaiOrderDiterima();

        return $service->ringkasan(CustomerOrder::query());
    }

    private function halaman(array $query = [])
    {
        return $this->actingAs($this->admin)
            ->get(route('reports.customer_order', $query))
            ->assertOk();
    }

    private function namaSekolah($response): array
    {
        return $response->viewData('orders')->pluck('nama_customer')->all();
    }

    /** Angka besar (jumlah siswa) di setiap kartu ringkasan, per status kartunya ('' = Jumlah Siswa). */
    private function angkaKartu($response): array
    {
        preg_match_all('~data-status="([a-z_]*)".*?<span class="angka">([\d.]+)</span>~s', $response->getContent(), $kartu, PREG_SET_ORDER);

        return collect($kartu)->mapWithKeys(fn (array $cocok) => [$cocok[1] => (int) str_replace('.', '', $cocok[2])])->all();
    }

    /** Jumlah sekolah di bawah judul setiap kartu ringkasan, per status kartunya ('' = Jumlah Siswa). */
    private function sekolahKartu($response): array
    {
        preg_match_all('~data-status="([a-z_]*)".*?>([\d.]+) sekolah</span>~s', $response->getContent(), $kartu, PREG_SET_ORDER);

        return collect($kartu)->mapWithKeys(fn (array $cocok) => [$cocok[1] => (int) str_replace('.', '', $cocok[2])])->all();
    }

    private function kartuStatus($response, string $status): string
    {
        $this->assertSame(1, preg_match(
            '~<a\b[^>]*data-status="' . preg_quote($status, '~') . '"(?:(?!</a>).)*</a>~s',
            $response->getContent(),
            $kartu
        ));

        return $kartu[0];
    }

    private function buatOrder(string $namaSekolah, array $qtyOrder): array
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => $namaSekolah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_orders')->insertGetId([
            'nomor' => 'CO-UJI-' . (++$this->urut),
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $namaSekolah,
            'jumlah_qty' => array_sum($qtyOrder),
            'is_verified' => 1,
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
            'kode_barang' => 'BRG-' . (count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function sorting(array $order, array $qty): int
    {
        $pengeluaranId = $this->pengeluaran($order);
        foreach ($qty as $nama => $jumlah) {
            $this->barisSorting($pengeluaranId, $this->barang($nama), $jumlah, $order['lines'][$nama] ?? null);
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

    /** Surat jalan terverifikasi; $diterima menandai pengirimannya sudah selesai. */
    private function suratJalan(array $order, array $pengeluaranIds, bool $diterima = false): int
    {
        $id = DB::table('surat_jalan_customers')->insertGetId([
            'nomor_surat_jalan' => 'SJC-UJI-' . str_pad((string) (++$this->urut), 4, '0', STR_PAD_LEFT),
            'tanggal' => '2026-09-10',
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO-UJI',
            'kurir_id' => $this->kurirId,
            'nama_kurir' => 'Kurir Uji',
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'status_pengiriman' => 'verified',
            'is_verifikasi' => 1,
            'is_terima' => $diterima ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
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
}
