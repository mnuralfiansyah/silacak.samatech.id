<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\User;
use App\Services\LaporanSortingService;
use App\Services\RincianOrderSekolahService;
use App\Support\KelompokBarang;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Detail Laporan Order Sekolah dan exportnya: angka order, disortir, dikirim, dan
 * diterima per barang, export Excel/PDF satu sekolah, serta Download semua.
 */
class RincianOrderSekolahTest extends TestCase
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

    // ---------------------------------------------------------------------
    // Angka per barang
    // ---------------------------------------------------------------------

    public function test_angka_bertingkat_dan_keterangan_per_barang(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10, 'CELANA' => 5, 'DASI' => 4]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 6, 'DASI' => 4])], diterima: true);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 3])]);
        $this->sorting($order, ['CELANA' => 2, 'TOPI' => 1]);
        // Kurir sudah konfirmasi, tapi admin belum memverifikasi: masih dalam pengiriman.
        $this->suratJalan($order, [$this->sorting($order, ['CELANA' => 1])], diterima: false, kurirSelesai: true);

        $data = $this->rincian($order);

        $this->assertSame([
            'BAJU' => [10, 9, 9, 6, 4, 'Dalam pengiriman 3, belum disortir 1'],
            'CELANA' => [5, 3, 1, 0, 5, 'Dalam pengiriman 1, belum dikirim 2, belum disortir 2'],
            'DASI' => [4, 4, 4, 4, 0, 'Lengkap'],
            'TOPI' => [0, 1, 0, 0, 0, 'Tidak ada di order, belum dikirim 1'],
        ], $this->angka($data));
        $this->assertSame(
            ['order' => 19, 'disortir' => 17, 'dikirim' => 14, 'diterima' => 10, 'kurang' => 9, 'lebih' => 0, 'belum_disortir' => 3],
            $data['total']
        );
        $this->assertSame(['jumlah' => 3, 'diterima' => 1], $data['surat_jalan']);
        $this->assertSame('SD NEGERI UJI 1', $data['sekolah']);
        $this->assertSame('01/09/2026', $data['tanggal']);
        $this->assertSame('Antrian Sorting', $data['status_label']);
    }

    public function test_diterima_lebih_dari_order_ditandai_lebih(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 12])], diterima: true);

        $baju = $this->rincian($order)['barang'][0];

        $this->assertSame([10, 12, 12, 12, 0, 2], [$baju['order'], $baju['disortir'], $baju['dikirim'], $baju['diterima'], $baju['kurang'], $baju['lebih']]);
        $this->assertSame('Lebih 2', RincianOrderSekolahService::teksKeterangan($baju));
    }

    public function test_surat_jalan_lama_dihitung_dan_data_terhapus_diabaikan(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);
        // Surat jalan lama: tanpa id order dan tanpa pivot, menunjuk satu baris sorting.
        $lama = $this->sorting($order, ['BAJU' => 4]);
        $this->barisSuratJalan($order, [
            'customer_order_id' => null,
            'pengeluaran_barang_id' => DB::table('pengeluaran_barangs')->where('pengeluaran_id', $lama)->value('id'),
            'is_verifikasi' => 1,
            'is_terima' => 1,
        ]);
        $dihapus = $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 3])], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $dihapus)->update(['deleted_at' => now()]);
        $sortingDihapus = $this->sorting($order, ['BAJU' => 2]);
        DB::table('pengeluarans')->where('id', $sortingDihapus)->update(['deleted_at' => now()]);

        $this->assertSame(['BAJU' => [10, 7, 4, 4, 6, 'Belum dikirim 3, belum disortir 3']], $this->angka($this->rincian($order)));
    }

    public function test_varian_dihitung_di_level_terkecil_dan_urut_per_kategori_lalu_nama(): void
    {
        $seragam = $this->kategori('Seragam');
        $alatTulis = $this->kategori('Alat Tulis');
        $baju = $this->barang('BAJU', $seragam);
        $this->barang('PULPEN', $alatTulis);
        $this->barang('BUKU', $alatTulis);
        $this->barang('TAS');
        $uk9 = $this->varian($baju, 'UK. 9');
        $uk10 = $this->varian($baju, 'UK. 10');

        $order = $this->buatOrder('SD NEGERI UJI 1', ['TAS' => 1, 'PULPEN' => 3, 'BUKU' => 2]);
        $induk = $this->barisOrder($order, $baju, 5);
        $this->barisOrder($order, $baju, 3, $induk, $uk10);
        $this->barisOrder($order, $baju, 2, $induk, $uk9);

        $pengeluaran = $this->pengeluaran($order);
        $akar = $this->barisSorting($pengeluaran, $baju, 5, $induk);
        $this->barisSorting($pengeluaran, $baju, 3, null, $akar, $uk10);

        $data = $this->rincian($order);

        $this->assertSame(
            [['BUKU', 'Alat Tulis'], ['PULPEN', 'Alat Tulis'], ['BAJU (UK. 9)', 'Seragam'], ['BAJU (UK. 10)', 'Seragam'], ['TAS', null]],
            array_map(fn (array $b) => [$b['nama'], $b['kategori']], $data['barang'])
        );
        $this->assertSame([2, 0], [$data['barang'][2]['order'], $data['barang'][2]['disortir']]);
        $this->assertSame([3, 3], [$data['barang'][3]['order'], $data['barang'][3]['disortir']]);
        $this->assertSame(11, $data['total']['order']);
    }

    public function test_per_kategori_dikelompokkan_seperti_laporan_sorting(): void
    {
        $order = $this->orderSeragam();

        $kategori = $this->perKategori($order);

        $this->assertSame(['seragam', 'tas', 'alat_tulis'], array_column($kategori['kelompok'], 'kunci'));
        [$seragam, $tas, $alatTulis] = $kategori['kelompok'];
        $this->assertSame(['Seragam & Atribut', 'fas fa-tshirt'], [$seragam['judul'], $seragam['ikon']]);
        $this->assertSame(['Baju', 'Celana'], array_column($seragam['kategori'], 'nama'));
        $angka = fn (array $a) => [$a['order'], $a['disortir'], $a['dikirim'], $a['diterima'], $a['belum_diterima'], $a['diterima_sesuai']];
        // Baju: UK M diterima 7 dari 5 (lebih 2) tidak menutupi UK L yang kurang 2.
        $this->assertSame([10, 10, 10, 10, 2, 8], $angka($seragam['kategori'][0]));
        $this->assertSame([4, 2, 0, 0, 4, 0], $angka($seragam['kategori'][1]));
        $this->assertSame([14, 12, 10, 10, 6, 8], $angka($seragam));
        $this->assertSame([3, 3, 3, 0, 3, 0], $angka($tas));
        $this->assertSame(3, $tas['dikirim_sesuai']);
        $this->assertSame(['Tas'], array_column($tas['kategori'], 'nama'));
        $this->assertSame([2, 0, 0, 0, 2, 0], $angka($alatTulis));
        $this->assertSame([19, 15, 13, 10, 11, 8], $angka($kategori['total']));
        $this->assertSame(5, $kategori['total']['jumlah_barang']);
    }

    public function test_per_kategori_proyek_lain_memakai_kelompok_kategorinya_sendiri(): void
    {
        $meja = $this->kategori('Meja');
        $kursi = $this->kategori('Kursi');
        $this->barang('MEJA SISWA', $meja);
        $this->barang('KURSI SISWA', $kursi);
        $this->barang('PAPAN TULIS');
        $order = $this->buatOrder('SMP NEGERI UJI 1', ['MEJA SISWA' => 20, 'KURSI SISWA' => 20, 'PAPAN TULIS' => 1]);

        $kelompok = $this->perKategori($order)['kelompok'];

        $this->assertSame(['Kursi', 'Meja', 'Tanpa Kategori'], array_column($kelompok, 'judul'));
        // Kelompok bernama sama dengan satu-satunya kategorinya: baris kategori tidak diulang.
        $this->assertSame([[], [], []], array_column($kelompok, 'kategori'));
        $this->assertSame([20, 20, 1], array_column($kelompok, 'order'));
    }

    public function test_nama_sekolah_disingkat_untuk_sheet_dan_file(): void
    {
        $this->assertSame('SDN Pemurus BARU 1', RincianOrderSekolahService::singkatSekolah(' SD Negeri  Pemurus BARU 1'));
        $this->assertSame('SMPN 2 BANJARMASIN', RincianOrderSekolahService::singkatSekolah('SMP NEGERI 2 BANJARMASIN'));
        $this->assertSame('SMKN 1', RincianOrderSekolahService::singkatSekolah('smk negeri 1'));
        $this->assertSame('SD SWASTA NEGERI', RincianOrderSekolahService::singkatSekolah('SD SWASTA NEGERI'));
    }

    // ---------------------------------------------------------------------
    // Halaman Detail
    // ---------------------------------------------------------------------

    public function test_detail_menampilkan_rincian_dan_riwayat(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);
        $sorting = $this->sorting($order, ['BAJU' => 6]);
        $sj = $this->suratJalan($order, [$sorting], diterima: true);

        $this->actingAs($this->admin)
            ->get(route('reports.customer_order.show', $order['order_id']))
            ->assertOk()
            ->assertSee('SD NEGERI UJI 1')
            ->assertSee('BAJU')
            ->assertSee('Belum disortir 4')
            ->assertSee('Riwayat sorting &amp; pengiriman', false)
            ->assertSee(DB::table('pengeluarans')->where('id', $sorting)->value('nomor'))
            ->assertSee(route('surat_jalan_customers.show', $sj), false)
            ->assertSee(route('reports.customer_order.excel', $order['order_id']), false)
            ->assertSee(route('reports.customer_order.pdf', $order['order_id']), false)
            ->assertSee(route('reports.customer_order.kategori_excel', $order['order_id']), false)
            ->assertSee(route('reports.customer_order.kategori_pdf', $order['order_id']), false)
            ->assertSeeInOrder(['Export Excel Kategori Barang', 'Export PDF Kategori Barang', 'Export Excel Barang', 'Export PDF Barang']);
    }

    public function test_detail_menampilkan_kategori_di_atas_rincian_barang(): void
    {
        $order = $this->orderSeragam();

        $this->actingAs($this->admin)
            ->get(route('reports.customer_order.show', $order['order_id']))
            ->assertOk()
            ->assertSeeInOrder(['Rincian per kategori barang', 'Seragam &amp; Atribut', 'Baju', 'Celana', 'Tas', 'Alat Tulis', 'Rincian per barang', 'BAJU UK M'], false)
            ->assertSee('Belum Diterima')
            ->assertSee('Diterima 80,0%, dalam pengiriman 0%, disortir belum dikirim 0%')
            ->assertSee('class="seg seg-terima" style="width: 80%"', false);
    }

    public function test_index_punya_tombol_detail_dan_download_semua_sesuai_filter(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);

        $this->actingAs($this->admin)
            ->get(route('reports.customer_order', ['search' => 'UJI', 'page' => 1]))
            ->assertOk()
            ->assertSee(route('reports.customer_order.show', $order['order_id']), false)
            ->assertSee('Download semua')
            ->assertSee(e(route('reports.customer_order.download_excel', ['search' => 'UJI'])), false)
            ->assertSee(e(route('reports.customer_order.download_pdf', ['search' => 'UJI'])), false);
    }

    // ---------------------------------------------------------------------
    // Export satu sekolah
    // ---------------------------------------------------------------------

    public function test_excel_satu_sekolah_tanpa_riwayat(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10, 'CELANA' => 5]);
        $sorting = $this->sorting($order, ['BAJU' => 6]);
        $sj = $this->suratJalan($order, [$sorting], diterima: true);

        $response = $this->actingAs($this->admin)
            ->get(route('reports.customer_order.excel', $order['order_id']))
            ->assertOk();
        $this->assertStringContainsString('filename=Rincian_SDN-UJI-1_CO-UJI-1.xlsx', $response->headers->get('Content-Disposition'));

        $sheets = $this->bacaXlsx($response);
        $this->assertSame(['SDN UJI 1'], array_keys($sheets));
        $baris = $sheets['SDN UJI 1'];
        $this->assertSame([1, 'BAJU', '', 10, 6, 6, 6, 4, 'Belum disortir 4'], $this->barisBarang($baris, 'BAJU'));
        $this->assertSame([2, 'CELANA', '', 5, 0, 0, 0, 5, 'Belum disortir 5'], $this->barisBarang($baris, 'CELANA'));
        $this->assertSame('=SUM(D8:D9)', $this->barisBarang($baris, 'TOTAL (2 barang)')[3]);

        $teks = $this->semuaTeks($sheets);
        $this->assertStringNotContainsString('Riwayat', $teks);
        $this->assertStringNotContainsString(DB::table('pengeluarans')->where('id', $sorting)->value('nomor'), $teks);
        $this->assertStringNotContainsString(DB::table('surat_jalan_customers')->where('id', $sj)->value('nomor_surat_jalan'), $teks);
    }

    public function test_pdf_satu_sekolah_tanpa_riwayat(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);
        $sorting = $this->sorting($order, ['BAJU' => 6]);
        $sj = $this->suratJalan($order, [$sorting], diterima: true);

        $response = $this->actingAs($this->admin)
            ->get(route('reports.customer_order.pdf', $order['order_id']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('filename=Rincian_SDN-UJI-1_CO-UJI-1.pdf', $response->headers->get('Content-Disposition'));

        $teks = $this->teksPdf($response->getContent());
        $this->assertSame(1, $this->jumlahHalamanPdf($response->getContent()));
        $this->assertStringContainsString('SD NEGERI UJI 1', $teks);
        $this->assertStringContainsString('Belum disortir 4', $teks);
        $this->assertStringNotContainsString('Riwayat', $teks);
        $this->assertStringNotContainsString(DB::table('pengeluarans')->where('id', $sorting)->value('nomor'), $teks);
        $this->assertStringNotContainsString(DB::table('surat_jalan_customers')->where('id', $sj)->value('nomor_surat_jalan'), $teks);
    }

    public function test_excel_kategori_barang(): void
    {
        $order = $this->orderSeragam();

        $response = $this->actingAs($this->admin)
            ->get(route('reports.customer_order.kategori_excel', $order['order_id']))
            ->assertOk();
        $this->assertStringContainsString('filename=Kategori_SDN-UJI-1_CO-UJI-1.xlsx', $response->headers->get('Content-Disposition'));

        $sheets = $this->bacaXlsx($response);
        $this->assertSame(['SDN UJI 1'], array_keys($sheets));
        $baris = $sheets['SDN UJI 1'];
        $this->assertSame('RINCIAN KATEGORI BARANG ORDER SEKOLAH', $baris[0][0]);
        $tabel = array_slice($baris, array_search(['Kategori Barang', 'Qty Order', 'Disortir', 'Dikirim', 'Belum Diterima', 'Diterima (%)'], $baris, true));
        $this->assertEquals([
            ['Kategori Barang', 'Qty Order', 'Disortir', 'Dikirim', 'Belum Diterima', 'Diterima (%)'],
            ['Seragam & Atribut', 14, 12, 10, 6, 0.571],
            ['    Baju', 10, 10, 10, 2, 0.8],
            ['    Celana', 4, 2, 0, 4, 0],
            ['Tas', 3, 3, 3, 3, 0],
            ['    Tas', 3, 3, 3, 3, 0],
            ['Alat Tulis', 2, 0, 0, 2, 0],
            ['    Alat Tulis Sekolah', 2, 0, 0, 2, 0],
            ['TOTAL', 19, 15, 13, 11, 0.421],
        ], $tabel);
        $this->assertStringNotContainsString('BAJU UK', $this->semuaTeks($sheets));
    }

    public function test_pdf_kategori_barang(): void
    {
        $order = $this->orderSeragam();

        $response = $this->actingAs($this->admin)
            ->get(route('reports.customer_order.kategori_pdf', $order['order_id']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('filename=Kategori_SDN-UJI-1_CO-UJI-1.pdf', $response->headers->get('Content-Disposition'));

        $pdf = $response->getContent();
        $this->assertSame(1, $this->jumlahHalamanPdf($pdf));
        $teks = $this->teksPdf($pdf);
        foreach (['RINCIAN KATEGORI BARANG ORDER SEKOLAH', 'BELUM DITERIMA', 'Belum Diterima', 'Seragam & Atribut', 'Baju', 'Alat Tulis Sekolah', 'TOTAL 5 barang'] as $isi) {
            $this->assertStringContainsString($isi, $teks);
        }
        // Kolom Progres diterima hanya di halaman web, tidak di PDF.
        foreach (['Progres', '%', 'BAJU UK', 'Riwayat'] as $isi) {
            $this->assertStringNotContainsString($isi, $teks);
        }
    }

    // ---------------------------------------------------------------------
    // Download semua
    // ---------------------------------------------------------------------

    public function test_download_semua_excel_mengikuti_filter_dan_urutan_laporan(): void
    {
        $samarinda = $this->tigaSekolahDuaKota();

        $semua = $this->bacaXlsx($this->actingAs($this->admin)->get(route('reports.customer_order.download_excel'))->assertOk());
        // Ringkasan dulu, lalu sekolah urut per kab/kota seperti tabel laporan.
        $this->assertSame(['Ringkasan', '001 SDN BALIKPAPAN 1', '002 SDN SAMARINDA 1', '003 SDN SAMARINDA 2'], array_keys($semua));
        $ringkasan = $this->semuaTeks(['Ringkasan' => $semua['Ringkasan']]);
        $this->assertStringContainsString('Filter: semua kab/kota, semua status', $ringkasan);
        $this->assertStringContainsString('SD NEGERI SAMARINDA 2', $ringkasan);

        $perKota = $this->bacaXlsx($this->actingAs($this->admin)
            ->get(route('reports.customer_order.download_excel', ['kota_id' => $samarinda]))
            ->assertOk());
        $this->assertSame(['Ringkasan', '001 SDN SAMARINDA 1', '002 SDN SAMARINDA 2'], array_keys($perKota));
        $this->assertStringContainsString('Filter: Kota Samarinda, semua status', $this->semuaTeks(['Ringkasan' => $perKota['Ringkasan']]));

        // SAMARINDA 1 sudah disortir lengkap (status Sorting), yang lain masih antrian.
        $perStatus = $this->bacaXlsx($this->actingAs($this->admin)
            ->get(route('reports.customer_order.download_excel', ['status' => 'sorting']))
            ->assertOk());
        $this->assertSame(['Ringkasan', '001 SDN SAMARINDA 1'], array_keys($perStatus));

        $perCari = $this->bacaXlsx($this->actingAs($this->admin)
            ->get(route('reports.customer_order.download_excel', ['search' => 'BALIKPAPAN']))
            ->assertOk());
        $this->assertSame(['Ringkasan', '001 SDN BALIKPAPAN 1'], array_keys($perCari));
    }

    public function test_download_semua_pdf_satu_halaman_per_sekolah(): void
    {
        $this->tigaSekolahDuaKota();

        $response = $this->actingAs($this->admin)
            ->get(route('reports.customer_order.download_pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertMatchesRegularExpression('/filename=Laporan_Order_Sekolah_semua_\d{4}-\d{2}-\d{2}\.pdf/', $response->headers->get('Content-Disposition'));

        $pdf = $response->getContent();
        // Satu halaman ringkasan + satu halaman per sekolah.
        $this->assertSame(4, $this->jumlahHalamanPdf($pdf));
        $teks = $this->teksPdf($pdf);
        $this->assertStringContainsString('RINGKASAN ORDER SEKOLAH', $teks);
        $this->assertStringContainsString('Kota Balikpapan', $teks);
        $this->assertStringNotContainsString('Riwayat', $teks);
        // Bookmark: kab/kota lalu sekolah.
        foreach (['Ringkasan', 'Kota Samarinda', 'SD NEGERI SAMARINDA 1'] as $judul) {
            $this->assertStringContainsString('/Title (' . $judul . ')', $pdf);
        }
    }

    public function test_download_semua_tanpa_sekolah_tetap_menghasilkan_file(): void
    {
        $this->actingAs($this->admin);

        $sheets = $this->bacaXlsx($this->get(route('reports.customer_order.download_excel'))->assertOk());
        $this->assertSame(['Ringkasan'], array_keys($sheets));
        $this->assertSame(1, $this->jumlahHalamanPdf($this->get(route('reports.customer_order.download_pdf'))->assertOk()->getContent()));
    }

    // ---------------------------------------------------------------------
    // Hak akses
    // ---------------------------------------------------------------------

    public function test_hanya_izin_laporan_order_sekolah_yang_bisa_membuka_detail_dan_export(): void
    {
        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU' => 10]);
        $rute = [
            route('reports.customer_order.show', $order['order_id']),
            route('reports.customer_order.excel', $order['order_id']),
            route('reports.customer_order.pdf', $order['order_id']),
            route('reports.customer_order.kategori_excel', $order['order_id']),
            route('reports.customer_order.kategori_pdf', $order['order_id']),
            route('reports.customer_order.download_excel'),
            route('reports.customer_order.download_pdf'),
        ];

        $this->actingAs($this->userDenganIzin('view.laporan_progres'));
        foreach ($rute as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($this->userDenganIzin('view.laporan_order_sekolah'));
        foreach ($rute as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('reports.customer_order.show', 999999))->assertNotFound();
        $this->get(route('reports.customer_order.excel', 999999))->assertNotFound();
    }

    public function test_order_proyek_lain_atau_penyedia_lain_tidak_bisa_dibuka(): void
    {
        $proyekA = Proyek::query()->orderBy('id')->firstOrFail();
        $proyekB = Proyek::query()->create(['kode' => 'proyek_b', 'nama_aplikasi' => 'SILACAK BETA', 'nama_perusahaan' => 'CV. BETA',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01']);
        ProyekAktif::lupakanCache();

        $orderA = $this->buatOrder('SD NEGERI ALFA 1', ['BAJU' => 10], ['proyek_id' => $proyekA->id]);
        $orderB = $this->buatOrder('SD NEGERI BETA 1', ['BAJU' => 10], ['proyek_id' => $proyekB->id]);

        $pembacaA = $this->userDenganIzin('view.laporan_order_sekolah', ['proyek_id' => $proyekA->id]);
        $this->actingAs($pembacaA)->get(route('reports.customer_order.show', $orderA['order_id']))->assertOk();
        foreach (['show', 'excel', 'pdf', 'kategori_excel', 'kategori_pdf'] as $aksi) {
            $this->get(route('reports.customer_order.' . $aksi, $orderB['order_id']))->assertNotFound();
        }
        $this->assertSame(['Ringkasan', '001 SDN ALFA 1'], array_keys($this->bacaXlsx($this->get(route('reports.customer_order.download_excel')))));

        // Akun penyedia hanya melihat order penyedianya sendiri.
        $penyedia = fn (string $nama) => DB::table('penyedias')->insertGetId([
            'proyek_id' => $proyekA->id, 'nama_penyedia' => $nama, 'jenis' => 'penyedia', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $penyediaA = $penyedia('Penyedia A');
        $penyediaB = $penyedia('Penyedia B');
        DB::table('customer_orders')->where('id', $orderA['order_id'])->update(['penyedia_id' => $penyediaA]);
        $orderAPenyediaB = $this->buatOrder('SD NEGERI ALFA 2', ['BAJU' => 10], ['proyek_id' => $proyekA->id, 'penyedia_id' => $penyediaB]);

        $akunPenyediaA = $this->userDenganIzin('view.laporan_order_sekolah', ['proyek_id' => $proyekA->id, 'penyedia_id' => $penyediaA], 'penyedia_a');
        $this->actingAs($akunPenyediaA)->get(route('reports.customer_order.pdf', $orderA['order_id']))->assertOk();
        $this->get(route('reports.customer_order.show', $orderAPenyediaB['order_id']))->assertNotFound();
        $this->assertSame(['Ringkasan', '001 SDN ALFA 1'], array_keys($this->bacaXlsx($this->get(route('reports.customer_order.download_excel')))));
    }

    // ---------------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------------

    private function rincian(array $order): array
    {
        return app(RincianOrderSekolahService::class)->untuk([$order['order_id']])[$order['order_id']];
    }

    /** Kategori per kelompok satu order, dengan kelompok dari semua order (seperti controller). */
    private function perKategori(array $order): array
    {
        $kelompok = LaporanSortingService::kelompokDari(KelompokBarang::kategoriOrder(CustomerOrder::query()->select('customer_orders.id')));

        return RincianOrderSekolahService::perKategori($this->rincian($order), $kelompok);
    }

    /**
     * Order proyek seragam: Baju (UK M dan L), Celana, Tas, dan Alat Tulis Sekolah.
     * Baju M diterima lebih 2 dan Baju L kurang 2; Tas masih dalam pengiriman; Celana
     * baru disortir sebagian.
     */
    private function orderSeragam(): array
    {
        $baju = $this->kategori('Baju');
        $this->barang('BAJU UK M', $baju);
        $this->barang('BAJU UK L', $baju);
        $this->barang('CELANA UK M', $this->kategori('Celana'));
        $this->barang('TAS SEKOLAH', $this->kategori('Tas'));
        $this->barang('PULPEN', $this->kategori('Alat Tulis Sekolah'));

        $order = $this->buatOrder('SD NEGERI UJI 1', ['BAJU UK M' => 5, 'BAJU UK L' => 5, 'CELANA UK M' => 4, 'TAS SEKOLAH' => 3, 'PULPEN' => 2]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU UK M' => 7, 'BAJU UK L' => 3])], diterima: true);
        $this->suratJalan($order, [$this->sorting($order, ['TAS SEKOLAH' => 3])]);
        $this->sorting($order, ['CELANA UK M' => 2]);

        return $order;
    }

    /** [nama => [order, disortir, dikirim, diterima, kurang, keterangan]] */
    private function angka(array $data): array
    {
        $hasil = [];
        foreach ($data['barang'] as $b) {
            $hasil[$b['nama']] = [$b['order'], $b['disortir'], $b['dikirim'], $b['diterima'], $b['kurang'], RincianOrderSekolahService::teksKeterangan($b)];
        }

        return $hasil;
    }

    /**
     * Tiga sekolah: satu di Balikpapan, dua di Samarinda (SAMARINDA 1 sudah disortir
     * lengkap). Mengembalikan id Kota Samarinda.
     */
    private function tigaSekolahDuaKota(): int
    {
        $kota = fn (string $nama) => DB::table('kotas')->insertGetId(['nama_kota' => $nama, 'created_at' => now(), 'updated_at' => now()]);
        $samarinda = $kota('Kota Samarinda');
        $balikpapan = $kota('Kota Balikpapan');

        $smd1 = $this->buatOrder('SD NEGERI SAMARINDA 1', ['BAJU' => 10]);
        $smd2 = $this->buatOrder('SD NEGERI SAMARINDA 2', ['BAJU' => 8]);
        $bpp = $this->buatOrder('SD NEGERI BALIKPAPAN 1', ['BAJU' => 6]);
        DB::table('customers')->whereIn('id', [$smd1['customer_id'], $smd2['customer_id']])->update(['kota_id' => $samarinda]);
        DB::table('customers')->where('id', $bpp['customer_id'])->update(['kota_id' => $balikpapan]);
        $this->sorting($smd1, ['BAJU' => 10]);

        return $samarinda;
    }

    /** Isi semua sheet: [nama sheet => list baris]. File sementara dihapus setelah dibaca. */
    private function bacaXlsx(TestResponse $response): array
    {
        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertUrutanSheetSesuaiSkema($path);

        $reader = new Reader();
        $reader->open($path);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();
        @unlink($path);

        return $sheets;
    }

    /**
     * Microsoft Excel menolak file ("We found a problem with some content") bila elemen di
     * <worksheet> tidak mengikuti urutan skema, walau reader OpenSpout dan LibreOffice tetap
     * bisa membacanya. Contoh: OpenSpout menulis <hyperlinks> sesudah <pageMargins>.
     */
    private function assertUrutanSheetSesuaiSkema(string $path): void
    {
        $urutan = array_flip([
            'sheetPr', 'dimension', 'sheetViews', 'sheetFormatPr', 'cols', 'sheetData', 'sheetCalcPr',
            'sheetProtection', 'protectedRanges', 'scenarios', 'autoFilter', 'sortState', 'dataConsolidate',
            'customSheetViews', 'mergeCells', 'phoneticPr', 'conditionalFormatting', 'dataValidations',
            'hyperlinks', 'printOptions', 'pageMargins', 'pageSetup', 'headerFooter', 'rowBreaks', 'colBreaks',
            'customProperties', 'cellWatches', 'ignoredErrors', 'smartTags', 'drawing', 'legacyDrawing',
            'legacyDrawingHF', 'drawingHF', 'picture', 'oleObjects', 'controls', 'webPublishItems', 'tableParts',
            'extLst',
        ]);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path));
        $jumlahSheet = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string) $zip->getNameIndex($i);
            if (! preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nama)) {
                continue;
            }
            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadXML((string) $zip->getFromIndex($i)), $nama);
            $elemen = [];
            foreach ($dom->documentElement->childNodes as $node) {
                if ($node instanceof \DOMElement) {
                    $this->assertArrayHasKey($node->localName, $urutan, $nama);
                    $elemen[] = $node->localName;
                }
            }
            $sesuaiSkema = $elemen;
            usort($sesuaiSkema, fn (string $a, string $b) => $urutan[$a] <=> $urutan[$b]);
            $this->assertSame($sesuaiSkema, $elemen, 'Urutan elemen ' . $nama);
            $jumlahSheet++;
        }
        $zip->close();
        $this->assertGreaterThan(0, $jumlahSheet);
    }

    private function barisBarang(array $baris, string $nama): array
    {
        foreach ($baris as $isi) {
            if (($isi[1] ?? null) === $nama) {
                return array_slice($isi, 0, 9);
            }
        }
        $this->fail('Baris ' . $nama . ' tidak ada di sheet.');
    }

    private function semuaTeks(array $sheets): string
    {
        $teks = [];
        foreach ($sheets as $baris) {
            foreach ($baris as $isi) {
                $teks[] = implode(' | ', array_map(fn ($sel) => is_scalar($sel) ? (string) $sel : '', $isi));
            }
        }

        return implode("\n", $teks);
    }

    /** Teks di semua halaman PDF (stream halaman dibuka kompresinya). */
    private function teksPdf(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $stream);
        $teks = '';
        foreach ($stream[1] as $isi) {
            $buka = @gzuncompress($isi);
            $isi = $buka === false ? $isi : $buka;
            preg_match_all('/\((.*?)(?<!\\\\)\) Tj/s', $isi, $potongan);
            $teks .= implode("\n", $potongan[1]) . "\n";
        }

        return $teks;
    }

    private function jumlahHalamanPdf(string $pdf): int
    {
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match('/\/Type \/Pages\s*\/Kids \[[^\]]*\]\s*\/Count (\d+)/', $pdf, $cocok));

        return (int) $cocok[1];
    }

    private function userDenganIzin(string $izin, array $kolom = [], ?string $nama = null): User
    {
        $nama ??= 'penguji_' . str_replace('.', '_', $izin) . '_' . (++$this->urut);
        $user = User::forceCreate($kolom + [
            'name' => 'Penguji Laporan',
            'username' => $nama,
            'email' => $nama . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $user->givePermissionTo(Permission::findOrCreate($izin, 'web'));

        return $user;
    }

    private function buatOrder(string $namaSekolah, array $qtyOrder, array $kolom = []): array
    {
        $customerId = DB::table('customers')->insertGetId(array_intersect_key($kolom, ['proyek_id' => true]) + [
            'nama_customer' => $namaSekolah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_orders')->insertGetId($kolom + [
            'nomor' => 'CO-UJI-' . (++$this->urut),
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $namaSekolah,
            'jumlah_siswa' => 10,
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

    private function barang(string $nama, ?int $kategoriId = null): int
    {
        return $this->barangIds[$nama] ??= DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-' . (count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'kategori_barang_id' => $kategoriId,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Kategori barang; beberapa (misalnya Alat Tulis Sekolah) sudah dibuat migrasi. */
    private function kategori(string $nama): int
    {
        return (int) (DB::table('kategori_barangs')->where('nama_kategori_barang', $nama)->whereNull('deleted_at')->value('id')
            ?? DB::table('kategori_barangs')->insertGetId(['nama_kategori_barang' => $nama, 'created_at' => now(), 'updated_at' => now()]));
    }

    private function varian(int $barangId, string $nama): int
    {
        return DB::table('barang_varians')->insertGetId(['barang_id' => $barangId, 'nama_varian' => $nama, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Satu sorting untuk order; barang di luar order tidak punya baris order. */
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

    private function barisSorting(int $pengeluaranId, int $barangId, int $qty, ?int $customerOrderBarangId, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $pengeluaranId,
            'customer_order_barang_id' => $customerOrderBarangId,
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Surat jalan lewat pivot. Diterima = sudah dikonfirmasi kurir dan diverifikasi admin. */
    private function suratJalan(array $order, array $pengeluaranIds, bool $diterima = false, bool $kurirSelesai = false): int
    {
        $id = $this->barisSuratJalan($order, [
            'customer_order_id' => $order['order_id'],
            'is_verifikasi' => $diterima ? 1 : 0,
            'is_terima' => $diterima || $kurirSelesai ? 1 : 0,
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

    private function barisSuratJalan(array $order, array $kolom): int
    {
        return DB::table('surat_jalan_customers')->insertGetId(array_merge([
            'nomor_surat_jalan' => 'SJC-UJI-' . str_pad((string) (++$this->urut), 4, '0', STR_PAD_LEFT),
            'tanggal' => '2026-09-10',
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO-UJI',
            'kurir_id' => $this->kurirId,
            'nama_kurir' => 'Kurir Uji',
            'status_pengiriman' => 'verified',
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ], $kolom));
    }
}
