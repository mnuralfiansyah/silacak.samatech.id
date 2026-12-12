<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Proyek;
use App\Models\User;
use App\Services\CustomerOrderReportStatusService;
use App\Services\RincianOrderSekolahService;
use App\Services\RingkasanOrderSekolahService;
use App\Services\StatusOrderRakitanService;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\Concerns\OrderSekolahProyek;
use Tests\TestCase;

/**
 * Alur status proyek rakitan (kubar, meja kursi dirakit di sekolah):
 * Antrian -> Pengiriman (semua qty di surat jalan terverifikasi) -> Tiba di Sekolah (semua qty
 * di surat jalan yang sudah diterima) -> Selesai (berita acara divalidasi admin).
 */
class StatusOrderRakitanKubarTest extends TestCase
{
    use OrderSekolahProyek;
    use RefreshDatabase;

    private const MEJA_KURSI = ['MEJA SISWA' => 10, 'KURSI SISWA' => 10];

    private Proyek $srg;

    private Proyek $kubar;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->srg, $this->kubar] = $this->proyekSrgDanKubar();
        $this->admin = $this->superadminUji();
    }

    public function test_matriks_status_setiap_keadaan_data(): void
    {
        $harapan = [];
        $buat = function (string $nama, string $status, array $qty = self::MEJA_KURSI) use (&$harapan): array {
            $order = $this->orderUji($this->kubar, $nama, $qty);
            $harapan[$order['id']] = $status;

            return $order;
        };

        // Antrian
        $buat('K01 BELUM APA-APA', 'menunggu_sorting');
        $o = $buat('K02 SORTIR TANPA SJ', 'menunggu_sorting');
        $this->sortingUji($o, self::MEJA_KURSI);
        $o = $buat('K03 SJ BELUM DIVERIFIKASI', 'menunggu_sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], verifikasi: false);
        $o = $buat('K04 BARU MEJA YANG DIKIRIM', 'menunggu_sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])]);
        $this->sortingUji($o, ['KURSI SISWA' => 10]);
        // Total qty sama (20) tapi kursinya belum ada: kelebihan meja tidak menutup kekurangan kursi.
        $o = $buat('K05 MEJA SEMUA TANPA KURSI', 'menunggu_sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 20])]);
        $o = $buat('K13 SJ DIHAPUS', 'menunggu_sorting');
        $sj = $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], diterima: true);
        DB::table('surat_jalan_customers')->where('id', $sj)->update(['deleted_at' => now()]);
        $o = $buat('K14 SORTIR DIHAPUS', 'menunggu_sorting');
        $pengeluaran = $this->sortingUji($o, self::MEJA_KURSI);
        $this->suratJalanUji($o, [$pengeluaran]);
        DB::table('pengeluarans')->where('id', $pengeluaran)->update(['deleted_at' => now()]);
        $buat('K18 TANPA BARANG', 'menunggu_sorting', []);
        // Data janggal: ditandai diterima padahal belum diverifikasi; tidak dihitung.
        $o = $buat('K19 DITERIMA TANPA VERIFIKASI', 'menunggu_sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], verifikasi: false, diterima: true);

        // Pengiriman
        $o = $buat('K06 SJ TERVERIFIKASI', 'sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)]);
        $o = $buat('K07 SJ1 TIBA SJ2 DI JALAN', 'sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])], diterima: true);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['KURSI SISWA' => 10])]);
        $o = $buat('K16 SURAT JALAN LAMA', 'sorting');
        $this->suratJalanLama($o, $this->sortingUji($o, self::MEJA_KURSI));
        $o = $buat('K17 KIRIM LEBIH', 'sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 12, 'KURSI SISWA' => 10])]);

        // Tiba di Sekolah
        $o = $buat('K08 SEMUA SJ TIBA', 'proses_kirim');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])], diterima: true);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['KURSI SISWA' => 10])], diterima: true);
        $o = $buat('K12 BERITA ACARA BELUM DIVALIDASI', 'proses_kirim');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], diterima: true);
        $this->beritaAcaraUji($o, divalidasi: false);

        // Selesai: berita acara divalidasi, apa pun keadaan surat jalannya.
        $o = $buat('K09 TIBA DAN BERITA ACARA', 'selesai');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], diterima: true);
        $this->beritaAcaraUji($o);
        $o = $buat('K10 BERITA ACARA SAAT SJ2 DI JALAN', 'selesai');
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])], diterima: true);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['KURSI SISWA' => 10])]);
        $this->beritaAcaraUji($o);
        $o = $buat('K11 BERITA ACARA TANPA SJ', 'selesai');
        $this->beritaAcaraUji($o);

        // diterima_at (penanda proyek standar) tidak memengaruhi status rakitan.
        app(RingkasanOrderSekolahService::class)->tandaiOrderDiterima();
        $this->assertNotNull(DB::table('customer_orders')->where('nama_customer', 'K07 SJ1 TIBA SJ2 DI JALAN')->value('diterima_at'));

        ksort($harapan);
        $this->assertSame($harapan, app(StatusOrderRakitanService::class)->statusPerOrder(array_keys($harapan)));

        // Klasifikasi laporan (dipakai kartu, filter, export, dashboard) memberi hasil yang sama.
        $klasifikasi = $this->sebagaiKubar(fn () => app(CustomerOrderReportStatusService::class)->klasifikasi(CustomerOrder::query()));
        $this->assertEquals($harapan, $klasifikasi['status']);
        $this->assertSame([
            'jumlah_sekolah' => 18,
            'menunggu_sorting' => 9,
            'sorting' => 4,
            'proses_kirim' => 2,
            'selesai' => 3,
            'selesai_belum_klop' => 0,
        ], $klasifikasi['ringkasan']);
        $this->assertSame([], $klasifikasi['ids']['selesai_belum_klop']);
        $this->assertEqualsCanonicalizing($klasifikasi['ids']['selesai'], $klasifikasi['ids']['selesai_klop']);
    }

    public function test_varian_dibandingkan_di_level_terkecil(): void
    {
        $mejaId = $this->barangUji($this->kubar, 'MEJA SISWA');
        $tinggi = $this->varianUji($mejaId, 'TINGGI');
        $rendah = $this->varianUji($mejaId, 'RENDAH');
        $pesan = function (string $nama) use ($mejaId, $tinggi, $rendah): array {
            $order = $this->orderUji($this->kubar, $nama, []);
            $induk = $this->barisOrderUji($order, $mejaId, 10);
            $this->barisOrderUji($order, $mejaId, 6, $induk, $tinggi);
            $this->barisOrderUji($order, $mejaId, 4, $induk, $rendah);

            return $order;
        };

        $sesuai = $pesan('VARIAN SESUAI');
        $p = $this->pengeluaranUji($sesuai);
        $akar = $this->barisSortingUji($p, $mejaId, 10);
        $this->barisSortingUji($p, $mejaId, 6, null, $akar, $tinggi);
        $this->barisSortingUji($p, $mejaId, 4, null, $akar, $rendah);
        $this->suratJalanUji($sesuai, [$p]);

        // Total 10 juga, tapi semuanya varian tinggi: varian rendah belum dikirim.
        $tertukar = $pesan('VARIAN TERTUKAR');
        $p = $this->pengeluaranUji($tertukar);
        $akar = $this->barisSortingUji($p, $mejaId, 10);
        $this->barisSortingUji($p, $mejaId, 10, null, $akar, $tinggi);
        $this->suratJalanUji($tertukar, [$p]);

        $this->assertSame(
            [$sesuai['id'] => 'sorting', $tertukar['id'] => 'menunggu_sorting'],
            app(StatusOrderRakitanService::class)->statusPerOrder([$sesuai['id'], $tertukar['id']])
        );
        $progres = $this->sebagaiKubar(fn () => app(StatusOrderRakitanService::class)->progresPengiriman(CustomerOrder::query()));
        $this->assertSame(['order' => 20, 'sudah' => 16, 'sisa' => 4, 'sekolah' => ['lengkap' => 1, 'semua' => 2]], $progres);
    }

    public function test_progres_pengiriman_per_barang_dan_tidak_melebihi_order(): void
    {
        $this->orderUji($this->kubar, 'P1 BELUM', self::MEJA_KURSI);
        $o = $this->orderUji($this->kubar, 'P2 SEBAGIAN', self::MEJA_KURSI);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])]);
        $o = $this->orderUji($this->kubar, 'P3 LEBIH', self::MEJA_KURSI);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 15, 'KURSI SISWA' => 10])]);
        $o = $this->orderUji($this->kubar, 'P4 BELUM DIVERIFIKASI', self::MEJA_KURSI);
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], verifikasi: false);
        // Order srg tidak ikut dihitung di progres kubar.
        $srg = $this->orderUji($this->srg, 'SRG LAIN', ['SERAGAM' => 50]);
        $this->suratJalanUji($srg, [$this->sortingUji($srg, ['SERAGAM' => 50])]);

        $progres = $this->sebagaiKubar(fn () => app(StatusOrderRakitanService::class)->progresPengiriman(CustomerOrder::query()));

        $this->assertSame(['order' => 80, 'sudah' => 30, 'sisa' => 50, 'sekolah' => ['lengkap' => 1, 'semua' => 4]], $progres);
    }

    public function test_laporan_kubar_memakai_label_filter_dan_export_rakitan(): void
    {
        $data = $this->satuOrderPerTahap();

        $response = $this->halaman()
            ->assertSeeInOrder(['Antrian', 'Pengiriman', 'Tiba di Sekolah', 'Selesai'])
            ->assertSee('Selesai (dirakit)')
            ->assertSee('Berita acara yang diunggah sekolah sudah divalidasi admin.')
            ->assertSee('fa-school', false)
            ->assertDontSee('Antrian Sorting')
            ->assertDontSee('Sorting &amp; Gudang Transit', false)
            ->assertDontSee('Distribusi &amp; Checklist', false)
            ->assertDontSee('Selesai - Qty Klop')
            ->assertDontSee('Qty SJ belum sama')
            ->assertDontSee('SRG LAIN');
        $this->assertSame(['KA ANTRIAN', 'KP PENGIRIMAN', 'KT TIBA', 'KS SELESAI'], $this->namaSekolah($response));
        $this->assertSame(
            ['menunggu_sorting' => 1, 'sorting' => 1, 'proses_kirim' => 1, 'selesai' => 1],
            array_intersect_key($response->viewData('ringkasan'), array_flip(['menunggu_sorting', 'sorting', 'proses_kirim', 'selesai']))
        );
        $this->assertSame([], $response->viewData('periksaQty'));

        foreach (['menunggu_sorting' => 'KA ANTRIAN', 'sorting' => 'KP PENGIRIMAN', 'proses_kirim' => 'KT TIBA', 'selesai' => 'KS SELESAI'] as $status => $sekolah) {
            $this->assertSame([$sekolah], $this->namaSekolah($this->halaman(['status' => $status])), $status);
        }
        // Subfilter klop milik proyek standar diabaikan: semua sekolah tampil.
        foreach (['selesai_klop', 'selesai_belum_klop'] as $status) {
            $this->assertCount(4, $this->namaSekolah($this->halaman(['status' => $status])->assertDontSee('callout-danger', false)));
        }

        Excel::fake();
        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->get(route('reports.customer_order.export'))->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) {
            $label = $export->query()->get()->mapWithKeys(fn ($order) => [$order->nama_customer => array_combine($export->headings(), $export->map($order))['Status']])->all();
            $this->assertSame(['KA ANTRIAN' => 'Antrian', 'KP PENGIRIMAN' => 'Pengiriman', 'KT TIBA' => 'Tiba di Sekolah', 'KS SELESAI' => 'Selesai'], $label);

            return true;
        });

        $rincian = $this->sebagaiKubar(fn () => app(RincianOrderSekolahService::class)->untuk([$data['tiba']['id']]));
        $this->assertSame('Tiba di Sekolah', $rincian[$data['tiba']['id']]['status_label']);
        $this->assertTrue($rincian[$data['tiba']['id']]['rakitan']);
        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->get(route('reports.customer_order.show', $data['tiba']['id']))->assertOk()
            ->assertSee('Tiba di Sekolah')
            ->assertSee('fa-school', false);
    }

    public function test_dashboard_kubar_menampilkan_progres_pengiriman(): void
    {
        $this->satuOrderPerTahap();

        $response = $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->get(route('dashboard'))->assertOk()
            ->assertSee('Progres Pengiriman')
            ->assertSee('sekolah terkirim 100%')
            ->assertSee('Tiba di Sekolah')
            ->assertSee('Selesai (dirakit)')
            ->assertDontSee('id="judul-progres-sorting"', false)
            ->assertDontSee('Sorting &amp; Gudang Transit', false)
            ->assertViewMissing('progresSorting');

        // 4 sekolah x 20; terkirim: KP, KT, KS (KA belum dikirim).
        $this->assertSame(
            ['order' => 80, 'sudah' => 60, 'sisa' => 20, 'sekolah' => ['lengkap' => 3, 'semua' => 4]],
            $response->viewData('progresPengiriman')
        );
        // Angka kartu sama dengan laporan.
        $this->assertSame($this->halaman()->viewData('ringkasan'), $response->viewData('ringkasan'));
    }

    public function test_kartu_status_kubar_hanya_empat_tahap_dengan_nama_tahap_di_atas_angka(): void
    {
        $this->satuOrderPerTahap();
        // Nama tahap lebih dulu, lalu jumlah siswa (1+2+3+4 = 10 siswa), lalu jumlah sekolah.
        $isiKartu = [
            'Antrian 1 siswa 1 sekolah Belum dikirim semua 10,0%',
            'Pengiriman 2 siswa 1 sekolah SJ terverifikasi 20,0%',
            'Tiba di Sekolah 3 siswa 1 sekolah SJ sudah diterima 30,0%',
            'Selesai (dirakit) 4 siswa 1 sekolah Berita acara valid 40,0%',
        ];

        $dashboard = $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->get(route('dashboard'))->assertOk()
            ->assertViewMissing('kartuBast')
            ->assertDontSee('Jumlah Siswa')
            ->getContent();
        $this->assertSame(
            [['warna-menunggu', 'warna-sorting', 'warna-kirim', 'warna-selesai'], $isiKartu],
            $this->kartuStatus($dashboard)
        );

        // Laporan Order Sekolah sama, juga saat tabel disaring ke satu tahap.
        $this->assertSame(
            [['warna-menunggu', 'warna-sorting', 'warna-kirim', 'warna-selesai'], $isiKartu],
            $this->kartuStatus($this->halaman()->getContent())
        );
        $tiba = $this->halaman(['status' => 'proses_kirim'])->assertSee('aria-current="true"', false)->getContent();
        $this->assertSame(
            [['warna-menunggu redup', 'warna-sorting redup', 'warna-kirim aktif', 'warna-selesai redup'], $isiKartu],
            $this->kartuStatus($tiba)
        );
        $this->assertMatchesRegularExpression('~<span class="judul"><i class="fas fa-check-circle mr-1"></i>Tiba di Sekolah</span>~', $tiba);
    }

    public function test_cetak_laporan_kubar_punya_kolom_selesai_di_excel_dan_pdf(): void
    {
        $this->satuOrderPerTahap();
        $sesi = $this->sesiProyek($this->kubar);
        // Selesai = berita acara divalidasi: seluruh qty order (20) untuk KS, nol untuk tahap lain.
        $harapan = ['KA ANTRIAN' => 0, 'KP PENGIRIMAN' => 0, 'KT TIBA' => 0, 'KS SELESAI' => 20];

        // Export Excel: Qty Selesai sesudah Qty Diterima Sekolah.
        Excel::fake();
        $this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.export'))->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) use ($harapan) {
            $this->assertSame(['Nomor', 'Tanggal', 'Customer', 'Qty Order', 'Qty Dikirim', 'Qty Diterima Sekolah', 'Qty Selesai', 'Qty Belum Dikirim', 'Status'], $export->headings());
            $selesai = $export->query()->get()->mapWithKeys(fn ($order) => [$order->nama_customer => array_combine($export->headings(), $export->map($order))['Qty Selesai']])->all();
            $this->assertEquals($harapan, $selesai);

            return true;
        });

        // Download semua Excel: sheet Ringkasan dan sheet sekolah.
        $sheets = $this->bacaUnduhanXlsx($this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.download_excel')));
        $ringkasan = $sheets['Ringkasan'];
        $judul = $ringkasan[3];
        $this->assertSame(['No', 'Kab/Kota', 'Kecamatan', 'Sekolah', 'Siswa', 'Order', 'Disortir', 'Dikirim', 'Diterima', 'Selesai', 'Kurang', 'Status'], $judul);
        $selesai = [];
        foreach (array_slice($ringkasan, 4, 4) as $baris) {
            $baris = array_combine($judul, $baris);
            $selesai[$baris['Sekolah']] = $baris['Selesai'];
        }
        $this->assertEquals($harapan, $selesai);
        $sheetSekolah = array_values($sheets)[1];
        $this->assertSame(['No', 'Barang', 'Kategori', 'Order', 'Disortir', 'Dikirim', 'Diterima', 'Selesai', 'Kurang', 'Keterangan'], $sheetSekolah[6]);
        $this->assertSame('← Ringkasan', $sheetSekolah[0][9]);

        // Download semua PDF: kolom Selesai di ringkasan dan halaman sekolah, kotak SELESAI di halaman sekolah.
        $teks = $this->teksPdf($this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.download_pdf'))->assertOk()->getContent());
        $this->assertStringContainsString("Siswa\nOrder\nDisortir\nDikirim\nDiterima\nSelesai\nKurang\nStatus", $teks);
        $this->assertSame(4, substr_count($teks, "Barang\nKategori\nOrder\nDisortir\nDikirim\nDiterima\nSelesai\nKurang\nKeterangan"));
        // Kotak di setiap halaman sekolah (baris teks utuh; nama sekolah uji juga memuat kata SELESAI).
        $this->assertSame(4, preg_match_all('/^DITERIMA$/m', $teks));
        $this->assertSame(4, preg_match_all('/^SELESAI$/m', $teks));
    }

    public function test_kartu_proyek_kubar_memakai_tahap_dan_progres_pengiriman(): void
    {
        $o = $this->orderUji($this->kubar, 'HANYA SORTIR', self::MEJA_KURSI);
        $this->sortingUji($o, self::MEJA_KURSI);
        $srg = $this->orderUji($this->srg, 'SRG DISORTIR', ['SERAGAM' => 10]);
        $this->sortingUji($srg, ['SERAGAM' => 10]);

        // Kubar baru disortir, belum ada surat jalan terverifikasi: Belum jalan. Srg sudah sortir: Berjalan.
        $kartu = $this->kartuProyek();
        $this->assertSame('belum_jalan', $kartu['kubar']['status']);
        $this->assertSame('Order 1 sekolah sudah masuk, pengiriman belum mulai', $kartu['kubar']['alasan']);
        $this->assertTrue($kartu['kubar']['rakitan']);
        $this->assertNull($kartu['kubar']['sorting']);
        $this->assertSame('berjalan', $kartu['srg']['status']);

        $this->suratJalanUji($o, [DB::table('pengeluarans')->where('customer_order_id', $o['id'])->value('id')]);
        $response = $this->actingAs($this->admin)->withSession([ProyekAktif::SESSION_KEY => null])->get(route('dashboard'))->assertOk();
        $kartu = $response->viewData('kartuProyek')->keyBy(fn ($baris) => $baris['proyek']->kode);
        $this->assertSame('berjalan', $kartu['kubar']['status']);
        $this->assertSame(['order' => 20, 'sudah' => 20, 'sisa' => 0, 'sekolah' => ['lengkap' => 1, 'semua' => 1]], $kartu['kubar']['pengiriman']);

        preg_match('~<article class="kartu-proyek[^"]*" data-kode="kubar">.*?</article>~s', $response->getContent(), $html);
        foreach (['<span>Antrian</span>', '<span>Pengiriman</span>', '<span>Tiba</span>', '<span>kirim</span>', '1 dari 1 sekolah terkirim 100%', '100%'] as $teks) {
            $this->assertStringContainsString($teks, $html[0]);
        }
        $this->assertStringNotContainsString('Distribusi', $html[0]);
        $this->assertStringNotContainsString('sortir', $html[0]);
    }

    public function test_kartu_proyek_berjalan_bila_ada_yang_selesai_lewat_berita_acara(): void
    {
        $this->beritaAcaraUji($this->orderUji($this->kubar, 'BA SAJA', self::MEJA_KURSI));

        $kartu = $this->kartuProyek();
        $this->assertSame('berjalan', $kartu['kubar']['status']);
        $this->assertSame(1, $kartu['kubar']['ringkasan']['selesai']);
        $this->assertSame(['Semua sekolah sudah Selesai. Tandai proyek Selesai?'], array_column($kartu['kubar']['pita'], 'teks'));
    }

    public function test_daftar_dan_detail_order_kubar_tanpa_selesaikan_order(): void
    {
        $data = $this->satuOrderPerTahap();
        $sesi = $this->sesiProyek($this->kubar);

        $daftar = $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.index', ['per_page' => 50]))->assertOk()
            ->assertSee('Tiba di Sekolah')
            ->assertSee('fa-school', false)
            ->assertDontSee('Selesaikan Order')
            ->assertDontSee('Proses Kirim')
            ->assertDontSee('Antrian Sorting');
        $this->assertEquals(
            ['KA ANTRIAN' => 'Antrian', 'KP PENGIRIMAN' => 'Pengiriman', 'KT TIBA' => 'Tiba di Sekolah', 'KS SELESAI' => 'Selesai'],
            $daftar->viewData('customer_orders')->getCollection()
                ->mapWithKeys(fn (CustomerOrder $order) => [$order->nama_customer => $order->status_order_label])->all()
        );

        $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.show', $data['tiba']['id']))->assertOk()
            ->assertSee('Tiba di Sekolah')
            ->assertSee('Berita acara: Belum Upload.')
            ->assertDontSee('Selesaikan Order')
            ->assertDontSee('id="form-penyelesaian-order"', false);
        $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.show', $data['selesai']['id']))->assertOk()
            ->assertSee('Berita acara: Sudah Validasi.')
            ->assertDontSee('Detail Penyelesaian Order');
    }

    public function test_badge_daftar_order_dihitung_sekaligus_bukan_per_baris(): void
    {
        $jumlahKueri = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
                ->get(route('customer_orders.index', ['per_page' => 50]))->assertOk();
            $jumlah = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $jumlah;
        };

        $this->satuOrderPerTahap();
        // Permintaan pertama memuat role, permission, dan cache proyek; baru dihitung sesudahnya.
        $jumlahKueri();
        $sedikit = $jumlahKueri();
        $this->satuOrderPerTahap('B');
        $this->satuOrderPerTahap('C');

        $this->assertSame($sedikit, $jumlahKueri());
    }

    public function test_selesaikan_order_manual_ditolak_untuk_rakitan(): void
    {
        Storage::fake('public');
        $data = $this->satuOrderPerTahap();

        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->from(route('customer_orders.show', $data['tiba']['id']))
            ->post(route('customer_orders.complete_delivery', $data['tiba']['id']), [
                'nama_penerima' => 'Kepala Sekolah',
                'jabatan_penerima' => 'Kepala',
                'nomor_hp_penerima' => '0812',
                'photos' => [UploadedFile::fake()->image('terima.jpg')],
                'pdfs' => [UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf')],
            ])
            ->assertRedirect(route('customer_orders.show', $data['tiba']['id']))
            ->assertSessionHas('error');

        $this->assertNull(DB::table('customer_orders')->where('id', $data['tiba']['id'])->value('nama_penerima'));
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame('proses_kirim', $this->statusOrder($data['tiba']));
    }

    /**
     * Alur lewat tombol aplikasi: verifikasi surat jalan, kurir menyelesaikan pengiriman,
     * sekolah mengunggah berita acara, admin memvalidasi, lalu berita acara diganti.
     */
    public function test_alur_lengkap_lewat_endpoint_aplikasi(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $sesi = $this->sesiProyek($this->kubar);
        $order = $this->orderUji($this->kubar, 'SD ALUR', self::MEJA_KURSI);
        $sjMeja = $this->suratJalanUji($order, [$this->sortingUji($order, ['MEJA SISWA' => 10])], verifikasi: false);
        $sjKursi = $this->suratJalanUji($order, [$this->sortingUji($order, ['KURSI SISWA' => 10])], verifikasi: false);
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));

        $verifikasi = fn (int $sj) => $this->actingAs($this->admin)->withSession($sesi)
            ->postJson(route('surat_jalan_customers.verify', $sj))->assertOk()->assertJson(['ok' => true]);
        $verifikasi($sjMeja);
        $this->assertSame('menunggu_sorting', $this->statusOrder($order), 'baru meja yang terverifikasi');
        $verifikasi($sjKursi);
        $this->assertSame('sorting', $this->statusOrder($order));

        $selesaikanKirim = fn (int $sj) => $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('surat_jalan_customers.complete', $sj), [
                'nama_penerima' => 'Kepala Sekolah',
                'jabatan_penerima' => 'Kepala',
                'nomor_hp_penerima' => '0812',
                'photos' => [UploadedFile::fake()->image('tiba.jpg')],
                'pdfs' => [UploadedFile::fake()->create('tiba.pdf', 10, 'application/pdf')],
            ])->assertSessionHas('success');
        $selesaikanKirim($sjMeja);
        $this->assertSame('sorting', $this->statusOrder($order), 'kursi masih di jalan');
        $selesaikanKirim($sjKursi);
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        $unggah = fn (string $nama) => $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('verifikasi_sekolah.bukti_terima.upload', $order['id']), [
                'bukti_terima' => [UploadedFile::fake()->create($nama, 50, 'application/pdf')],
            ])->assertSessionHas('success');
        $unggah('berita-acara.pdf');
        $this->assertSame('proses_kirim', $this->statusOrder($order), 'berita acara belum divalidasi');

        $validasi = fn () => $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('verifikasi_sekolah.bukti_terima.validate', $order['id']), [
                'bukti_terima_sesuai' => 1,
                'bukti_terima_media_id' => CustomerOrder::query()->withoutGlobalScopes()->findOrFail($order['id'])->buktiTerimaFiles()->reorder()->max('id'),
            ])->assertSessionHas('success');
        $validasi();
        $this->assertSame('selesai', $this->statusOrder($order));

        // Berita acara diganti: harus divalidasi lagi, status kembali ke Tiba di Sekolah.
        $unggah('berita-acara-revisi.pdf');
        $this->assertSame('proses_kirim', $this->statusOrder($order));
        $validasi();
        $this->assertSame('selesai', $this->statusOrder($order));
    }

    public function test_batal_verifikasi_surat_jalan_mengembalikan_ke_antrian(): void
    {
        $order = $this->orderUji($this->kubar, 'SD BATAL', self::MEJA_KURSI);
        $sj = $this->suratJalanUji($order, [$this->sortingUji($order, self::MEJA_KURSI)], diterima: true);
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->postJson(route('surat_jalan_customers.unverify', $sj))->assertOk()->assertJson(['ok' => true]);

        $this->assertSame('menunggu_sorting', $this->statusOrder($order));
    }

    public function test_order_tanpa_proyek_dan_proyek_standar_tidak_lewat_aturan_rakitan(): void
    {
        $tanpaProyek = CustomerOrder::unguarded(fn () => new CustomerOrder(['id' => 999, 'sorting_pengeluarans_count' => 1, 'active_surat_jalan_count' => 0]));
        $this->assertFalse($tanpaProyek->isRakitan());
        $this->assertSame('sorting', $tanpaProyek->status_order);

        $srg = $this->orderUji($this->srg, 'SRG BA', ['SERAGAM' => 10]);
        $this->beritaAcaraUji($srg);
        $model = CustomerOrder::query()->withoutGlobalScopes()->findOrFail($srg['id']);
        $this->assertFalse($model->isRakitan());
        $this->assertSame('menunggu_sorting', $model->status_order);
        $this->assertSame('Antrian Sorting', $model->status_order_label);

        // Proyek berubah jadi rakitan: aturan dan labelnya ikut (dihitung dari proyek_id order).
        $this->srg->forceFill(['tipe' => Proyek::TIPE_RAKITAN])->save();
        $model = CustomerOrder::query()->withoutGlobalScopes()->findOrFail($srg['id']);
        $this->assertTrue($model->isRakitan());
        $this->assertSame('selesai', $model->status_order);
        $this->assertSame('Selesai', $model->status_order_label);
    }

    /**
     * Satu order kubar di setiap tahap, plus satu order srg yang tidak boleh ikut tampil.
     *
     * @return array{antrian: array, pengiriman: array, tiba: array, selesai: array}
     */
    private function satuOrderPerTahap(string $akhiran = ''): array
    {
        $nama = fn (string $dasar) => $dasar . ($akhiran === '' ? '' : ' ' . $akhiran);
        $antrian = $this->orderUji($this->kubar, $nama('KA ANTRIAN'), self::MEJA_KURSI, siswa: 1);
        $this->sortingUji($antrian, self::MEJA_KURSI);
        $pengiriman = $this->orderUji($this->kubar, $nama('KP PENGIRIMAN'), self::MEJA_KURSI, siswa: 2);
        $this->suratJalanUji($pengiriman, [$this->sortingUji($pengiriman, self::MEJA_KURSI)]);
        $tiba = $this->orderUji($this->kubar, $nama('KT TIBA'), self::MEJA_KURSI, siswa: 3);
        $this->suratJalanUji($tiba, [$this->sortingUji($tiba, self::MEJA_KURSI)], diterima: true);
        $selesai = $this->orderUji($this->kubar, $nama('KS SELESAI'), self::MEJA_KURSI, siswa: 4);
        $this->suratJalanUji($selesai, [$this->sortingUji($selesai, self::MEJA_KURSI)], diterima: true);
        $this->beritaAcaraUji($selesai);
        if ($akhiran === '') {
            $this->orderUji($this->srg, 'SRG LAIN', ['SERAGAM' => 10]);
        }

        return compact('antrian', 'pengiriman', 'tiba', 'selesai');
    }

    /** Surat jalan lama: menunjuk satu baris sorting, tanpa id order dan tanpa pivot. */
    private function suratJalanLama(array $order, int $pengeluaranId): void
    {
        DB::table('surat_jalan_customers')->insert([
            'proyek_id' => $order['proyek_id'],
            'nomor_surat_jalan' => 'SJC-LAMA-' . $order['id'],
            'tanggal' => '2026-09-12',
            'customer_order_id' => null,
            'pengeluaran_barang_id' => DB::table('pengeluaran_barangs')->where('pengeluaran_id', $pengeluaranId)->value('id'),
            'customer_id' => $order['customer_id'],
            'status_pengiriman' => 'verified',
            'is_verifikasi' => 1,
            'is_terima' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function statusOrder(array $order): string
    {
        return app(StatusOrderRakitanService::class)->statusPerOrder([$order['id']])[$order['id']];
    }

    private function halaman(array $query = [])
    {
        return $this->actingAs($this->admin)
            ->withSession($this->sesiProyek($this->kubar))
            ->get(route('reports.customer_order', $query))
            ->assertOk();
    }

    /**
     * Kelas warna dan teks setiap kartu status kubar. Kartu Jumlah Siswa dan BAST tidak ada,
     * dan setiap kartu menaruh nama tahap di atas angka.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function kartuStatus(string $html): array
    {
        $this->assertStringContainsString('class="row kartu-ringkasan kartu-judul-atas"', $html);
        $this->assertStringContainsString('.kartu-judul-atas .kartu-status .judul', $html);
        $this->assertStringNotContainsString('class="kartu-status warna-semua', $html);
        $this->assertStringNotContainsString('class="kartu-status warna-bast', $html);
        $this->assertStringNotContainsString('Diterima User', $html);

        preg_match_all('~<a [^>]*class="kartu-status ([^"]*)"[^>]*>(.*?)</a>~s', $html, $kartu);
        foreach ($kartu[2] as $isi) {
            $this->assertMatchesRegularExpression('~^\s*<span class="atas">\s*<span class="judul">.*?</span>\s*<span class="ikon">.*?</span>\s*</span>\s*<span class="angka">~s', $isi);
        }

        return [$kartu[1], array_map(fn (string $isi) => trim(preg_replace('/\s+/', ' ', strip_tags($isi))), $kartu[2])];
    }

    private function namaSekolah($response): array
    {
        return $response->viewData('orders')->pluck('nama_customer')->all();
    }

    private function kartuProyek()
    {
        return $this->actingAs($this->admin)->withSession([ProyekAktif::SESSION_KEY => null])
            ->get(route('dashboard'))->assertOk()
            ->viewData('kartuProyek')
            ->keyBy(fn ($baris) => $baris['proyek']->kode);
    }

    private function sebagaiKubar(callable $callback): mixed
    {
        return ProyekAktif::pakai($this->kubar->id, $callback);
    }
}
