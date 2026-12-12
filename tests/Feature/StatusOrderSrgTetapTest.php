<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Proyek;
use App\Models\User;
use App\Services\CustomerOrderReportStatusService;
use App\Services\RincianOrderSekolahService;
use App\Services\RingkasanOrderSekolahService;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\Concerns\OrderSekolahProyek;
use Tests\TestCase;

/**
 * Pengaman proyek standar (srg) setelah ada tipe proyek rakitan (kubar): aturan status,
 * label, kartu, Progres Sorting, badge order, tombol Selesaikan Order, export, dan kartu
 * proyek srg harus tetap seperti sebelumnya, walau di database yang sama ada order kubar.
 */
class StatusOrderSrgTetapTest extends TestCase
{
    use OrderSekolahProyek;
    use RefreshDatabase;

    private const LABEL_SRG = ['Antrian Sorting', 'Sorting & Gudang Transit', 'Distribusi & Checklist', 'Selesai'];

    private Proyek $srg;

    private Proyek $kubar;

    private User $admin;

    /** @var array<string, array> order srg per nama skenario */
    private array $order = [];

    protected function setUp(): void
    {
        parent::setUp();

        [$this->srg, $this->kubar] = $this->proyekSrgDanKubar();
        $this->admin = $this->superadminUji();

        // Satu order srg untuk setiap keadaan.
        $this->order['antrian'] = $this->orderUji($this->srg, 'SRG ANTRIAN', ['SERAGAM' => 10], siswa: 10);
        $this->order['sebagian'] = $this->orderUji($this->srg, 'SRG SEBAGIAN', ['SERAGAM' => 10], siswa: 11);
        $this->sortingUji($this->order['sebagian'], ['SERAGAM' => 6]);
        $this->order['sortir'] = $this->orderUji($this->srg, 'SRG SORTIR', ['SERAGAM' => 10], siswa: 12);
        $this->sortingUji($this->order['sortir'], ['SERAGAM' => 10]);
        $this->order['kirim'] = $this->orderUji($this->srg, 'SRG KIRIM', ['SERAGAM' => 10], siswa: 13);
        $this->suratJalanUji($this->order['kirim'], [$this->sortingUji($this->order['kirim'], ['SERAGAM' => 10])]);
        // Standar: surat jalan yang belum diverifikasi pun sudah Distribusi (beda dengan rakitan).
        $this->order['sj_belum_verif'] = $this->orderUji($this->srg, 'SRG SJ BELUM VERIF', ['SERAGAM' => 10], siswa: 14);
        $this->suratJalanUji($this->order['sj_belum_verif'], [$this->sortingUji($this->order['sj_belum_verif'], ['SERAGAM' => 10])], verifikasi: false);
        $this->order['selesai'] = $this->orderUji($this->srg, 'SRG SELESAI', ['SERAGAM' => 10], siswa: 15);
        $this->suratJalanUji($this->order['selesai'], [$this->sortingUji($this->order['selesai'], ['SERAGAM' => 10])], diterima: true);
        // Satu SJ diterima, satu masih di jalan: Selesai tapi qty belum klop.
        $this->order['belum_klop'] = $this->orderUji($this->srg, 'SRG BELUM KLOP', ['SERAGAM' => 10, 'TAS' => 5], siswa: 16);
        $this->suratJalanUji($this->order['belum_klop'], [$this->sortingUji($this->order['belum_klop'], ['SERAGAM' => 10])], diterima: true);
        $this->suratJalanUji($this->order['belum_klop'], [$this->sortingUji($this->order['belum_klop'], ['TAS' => 5])]);
        // Berita acara tidak berpengaruh ke status proyek standar.
        $this->order['berita_acara'] = $this->orderUji($this->srg, 'SRG BERITA ACARA', ['SERAGAM' => 10], siswa: 17);
        $this->beritaAcaraUji($this->order['berita_acara']);

        // Order kubar di database yang sama: Selesai menurut aturan rakitan, tidak boleh ikut ke srg.
        $kubar = $this->orderUji($this->kubar, 'KUBAR SELESAI', ['MEJA' => 5], siswa: 100);
        $this->suratJalanUji($kubar, [$this->sortingUji($kubar, ['MEJA' => 5])], diterima: true);
        $this->beritaAcaraUji($kubar);
        $this->orderUji($this->kubar, 'KUBAR ANTRIAN', ['MEJA' => 5], siswa: 200);

        app(RingkasanOrderSekolahService::class)->tandaiOrderDiterima();
    }

    public function test_migrasi_memberi_srg_tipe_standar_dan_hanya_kubar_yang_rakitan(): void
    {
        // Proyek yang sudah ada dan proyek baru: kolom tipe bawaan standar.
        $intergate = Proyek::query()->create(['kode' => 'intergate', 'status' => 'aktif', 'tanggal_mulai' => '2026-01-01']);
        $kubarLama = Proyek::query()->create(['kode' => 'kubar_baru', 'status' => 'aktif', 'tanggal_mulai' => '2026-01-01']);
        DB::table('proyeks')->where('id', $this->kubar->id)->update(['tipe' => Proyek::TIPE_STANDAR]);
        $this->assertSame(Proyek::TIPE_STANDAR, $intergate->fresh()->tipe);

        // Migrasi dijalankan ulang (kolomnya sudah ada): hanya kode kubar yang jadi rakitan.
        $migrasi = require database_path('migrations/2026_12_11_000001_add_tipe_to_proyeks_table.php');
        $migrasi->up();
        $migrasi->up();

        $this->assertSame(
            ['intergate' => 'standar', 'kubar' => 'rakitan', 'kubar_baru' => 'standar', 'srg' => 'standar'],
            DB::table('proyeks')->orderBy('kode')->pluck('tipe', 'kode')->all()
        );
        $this->assertSame(Proyek::TIPE_STANDAR, $kubarLama->fresh()->tipe);

        // Tipe tidak bisa diubah lewat isian form (tidak ada di $fillable).
        $intergate->fresh()->update(['tipe' => Proyek::TIPE_RAKITAN]);
        $this->assertSame(Proyek::TIPE_STANDAR, $intergate->fresh()->tipe);
    }

    public function test_klasifikasi_srg_tetap_memakai_aturan_sorting(): void
    {
        $harapan = [
            'antrian' => 'menunggu_sorting',
            'sebagian' => 'menunggu_sorting',
            'sortir' => 'sorting',
            'kirim' => 'proses_kirim',
            'sj_belum_verif' => 'proses_kirim',
            'selesai' => 'selesai',
            'belum_klop' => 'selesai',
            'berita_acara' => 'menunggu_sorting',
        ];

        $hasil = $this->sebagaiSrg(fn () => app(CustomerOrderReportStatusService::class)->klasifikasi(CustomerOrder::query()));
        $this->assertSame($this->statusMenurutNama($harapan), $hasil['status']);
        $this->assertSame([
            'jumlah_sekolah' => 8,
            'menunggu_sorting' => 3,
            'sorting' => 1,
            'proses_kirim' => 2,
            'selesai' => 1,
            'selesai_belum_klop' => 1,
        ], $hasil['ringkasan']);
        $this->assertSame([$this->order['selesai']['id']], $hasil['ids']['selesai_klop']);
        $this->assertSame([$this->order['belum_klop']['id']], $hasil['ids']['selesai_belum_klop']);
        $this->assertSame(10 + 11 + 17, $hasil['siswaPerStatus']['menunggu_sorting']);

        // Order srg dan kubar dalam satu kueri (tanpa saringan proyek): status srg tetap sama.
        $campur = ProyekAktif::pakai(null, fn () => app(CustomerOrderReportStatusService::class)->klasifikasi(CustomerOrder::query()));
        foreach ($this->statusMenurutNama($harapan) as $id => $status) {
            $this->assertSame($status, $campur['status'][$id]);
        }
    }

    public function test_laporan_srg_memakai_label_dan_filter_lama(): void
    {
        $response = $this->halaman()
            ->assertSeeInOrder(['Antrian Sorting', 'Sorting &amp; Gudang Transit', 'Distribusi &amp; Checklist', 'Selesai', 'Selesai - Qty Klop'], false)
            ->assertSee('Selesai (diterima siswa)')
            ->assertSee('Total qty sorting belum sama dengan total qty order')
            ->assertSee('Selesai mencakup sekolah dengan qty klop maupun belum klop.')
            ->assertSee('Qty SJ belum sama')
            ->assertDontSee('Tiba di Sekolah')
            ->assertDontSee('Selesai (dirakit)')
            ->assertDontSee('KUBAR SELESAI')
            ->assertDontSee('KUBAR ANTRIAN');

        $this->assertSame(
            ['SRG ANTRIAN', 'SRG SEBAGIAN', 'SRG SORTIR', 'SRG KIRIM', 'SRG SJ BELUM VERIF', 'SRG SELESAI', 'SRG BELUM KLOP', 'SRG BERITA ACARA'],
            $response->viewData('orders')->pluck('nama_customer')->all()
        );

        foreach ([
            'menunggu_sorting' => ['SRG ANTRIAN', 'SRG SEBAGIAN', 'SRG BERITA ACARA'],
            'sorting' => ['SRG SORTIR'],
            'proses_kirim' => ['SRG KIRIM', 'SRG SJ BELUM VERIF'],
            'selesai' => ['SRG SELESAI', 'SRG BELUM KLOP'],
            'selesai_klop' => ['SRG SELESAI'],
            'selesai_belum_klop' => ['SRG BELUM KLOP'],
        ] as $status => $sekolah) {
            $this->assertSame($sekolah, $this->halaman(['status' => $status])->viewData('orders')->pluck('nama_customer')->all(), $status);
        }
    }

    public function test_cetak_laporan_srg_tetap_tanpa_kolom_selesai(): void
    {
        $sesi = $this->sesiProyek($this->srg);

        Excel::fake();
        $this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.export'))->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) {
            $this->assertSame(['Nomor', 'Tanggal', 'Customer', 'Qty Order', 'Qty Dikirim', 'Qty Diterima Sekolah', 'Qty Belum Dikirim', 'Status'], $export->headings());
            foreach ($export->query()->get() as $order) {
                $this->assertCount(8, $export->map($order));
            }

            return true;
        });

        $sheets = $this->bacaUnduhanXlsx($this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.download_excel')));
        $this->assertSame(['No', 'Kab/Kota', 'Kecamatan', 'Sekolah', 'Siswa', 'Order', 'Disortir', 'Dikirim', 'Diterima', 'Kurang', 'Status'], $sheets['Ringkasan'][3]);
        foreach (array_slice($sheets, 1) as $sheetSekolah) {
            $this->assertSame(['No', 'Barang', 'Kategori', 'Order', 'Disortir', 'Dikirim', 'Diterima', 'Kurang', 'Keterangan'], $sheetSekolah[6]);
            $this->assertSame('← Ringkasan', $sheetSekolah[0][8]);
        }

        $teks = $this->teksPdf($this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.download_pdf'))->assertOk()->getContent());
        $this->assertStringContainsString("Siswa\nOrder\nDisortir\nDikirim\nDiterima\nKurang\nStatus", $teks);
        $this->assertSame(8, substr_count($teks, "Barang\nKategori\nOrder\nDisortir\nDikirim\nDiterima\nKurang\nKeterangan"));
        // Tanpa kotak SELESAI (baris teks utuh; nama sekolah uji juga memuat kata SELESAI).
        $this->assertSame(8, preg_match_all('/^DITERIMA$/m', $teks));
        $this->assertSame(0, preg_match_all('/^SELESAI$/m', $teks));
    }

    public function test_export_dan_rincian_srg_memakai_label_lama(): void
    {
        Excel::fake();
        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->srg))
            ->get(route('reports.customer_order.export'))->assertOk();
        Excel::assertDownloaded('laporan_order_customer.xlsx', function ($export) {
            $label = $export->query()->get()->mapWithKeys(fn ($order) => [$order->nama_customer => $export->map($order)[7]])->all();
            $this->assertSame('Antrian Sorting', $label['SRG ANTRIAN']);
            $this->assertSame('Sorting & Gudang Transit', $label['SRG SORTIR']);
            $this->assertSame('Distribusi & Checklist', $label['SRG KIRIM']);
            $this->assertSame('Selesai', $label['SRG SELESAI']);

            return true;
        });

        $rincian = $this->sebagaiSrg(fn () => app(RincianOrderSekolahService::class)->untuk([
            $this->order['sortir']['id'], $this->order['kirim']['id'],
        ]));
        $this->assertSame('Sorting & Gudang Transit', $rincian[$this->order['sortir']['id']]['status_label']);
        $this->assertSame('Distribusi & Checklist', $rincian[$this->order['kirim']['id']]['status_label']);
        $this->assertFalse($rincian[$this->order['kirim']['id']]['rakitan']);
        // Angka Selesai hanya untuk proyek rakitan (kubar).
        $this->assertArrayNotHasKey('selesai', $rincian[$this->order['kirim']['id']]['total']);
        $this->assertArrayNotHasKey('selesai', $rincian[$this->order['kirim']['id']]['barang'][0]);

        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->srg))
            ->get(route('reports.customer_order.show', $this->order['kirim']['id']))->assertOk()
            ->assertSee('fa-truck', false)
            ->assertSee('Distribusi &amp; Checklist', false);
    }

    public function test_dashboard_srg_tetap_progres_sorting(): void
    {
        $response = $this->actingAs($this->admin)->withSession($this->sesiProyek($this->srg))
            ->get(route('dashboard'))->assertOk()
            ->assertSee('Progres Sorting')
            ->assertSee('sekolah sorting 100%')
            ->assertDontSee('Progres Pengiriman')
            ->assertDontSee('Tiba di Sekolah')
            ->assertViewHas('progresSorting')
            ->assertViewMissing('progresPengiriman')
            ->assertViewHas('kartuBast');
        $this->assertKartuStatusSrgTetap($response->getContent());
        // Laporan Order Sekolah srg juga tetap, termasuk saat disaring ke satu status.
        $this->assertKartuStatusSrgTetap($this->halaman()->getContent());
        $this->assertKartuStatusSrgTetap($this->halaman(['status' => 'proses_kirim'])->getContent());

        // 8 order srg x 10 qty (+5 tas); yang sudah disortir: 6 + 10 x 4 + 15.
        $progres = $response->viewData('progresSorting');
        $this->assertSame([85, 61], [$progres['order'], $progres['sudah']]);
        $this->assertSame(['lengkap' => 5, 'semua' => 8], $progres['sekolah']);
        $this->assertSame(8, $response->viewData('ringkasan')['jumlah_sekolah']);
    }

    public function test_daftar_dan_detail_order_srg_tetap_bisa_diselesaikan_manual(): void
    {
        Storage::fake('public');
        $sesi = $this->sesiProyek($this->srg);

        $daftar = $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.index', ['per_page' => 50]))->assertOk()
            ->assertSee('Proses Kirim')
            ->assertSee('fa-box-open', false)
            ->assertDontSee('Tiba di Sekolah');
        $this->assertSame(2, substr_count($daftar->getContent(), 'Selesaikan Order'));
        $label = $daftar->viewData('customer_orders')->getCollection()
            ->mapWithKeys(fn (CustomerOrder $order) => [$order->nama_customer => $order->status_order_label])->all();
        // Urutan daftar mengikuti created_at (sama untuk semua order uji), jadi dibandingkan per sekolah.
        $this->assertEquals([
            'SRG BERITA ACARA' => 'Antrian Sorting',
            'SRG BELUM KLOP' => 'Selesai',
            'SRG SELESAI' => 'Selesai',
            'SRG SJ BELUM VERIF' => 'Proses Kirim',
            'SRG KIRIM' => 'Proses Kirim',
            'SRG SORTIR' => 'Sorting',
            'SRG SEBAGIAN' => 'Sorting',
            'SRG ANTRIAN' => 'Antrian Sorting',
        ], $label);

        $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.show', $this->order['kirim']['id']))->assertOk()
            ->assertSee('Selesaikan Order')
            ->assertSee('id="form-penyelesaian-order"', false)
            ->assertDontSee('data-berita-acara', false);
        $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.show', $this->order['selesai']['id']))->assertOk()
            ->assertSee('Detail Penyelesaian Order');

        $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('customer_orders.complete_delivery', $this->order['kirim']['id']), [
                'nama_penerima' => 'Kepala Sekolah',
                'jabatan_penerima' => 'Kepala',
                'nomor_hp_penerima' => '0812',
                'photos' => [UploadedFile::fake()->image('terima.jpg')],
                'pdfs' => [UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf')],
            ])
            ->assertRedirect(route('customer_orders.show', $this->order['kirim']['id']))
            ->assertSessionHas('success');
        $this->assertNotNull(CustomerOrder::query()->withoutGlobalScopes()->find($this->order['kirim']['id'])->diterima_at);
    }

    public function test_kartu_proyek_srg_tetap_sorting_dan_kubar_terpisah(): void
    {
        $response = $this->actingAs($this->admin)->withSession([ProyekAktif::SESSION_KEY => null])
            ->get(route('dashboard'))->assertOk();

        $kartu = $response->viewData('kartuProyek')->keyBy(fn ($baris) => $baris['proyek']->kode);
        $this->assertFalse($kartu['srg']['rakitan']);
        $this->assertNull($kartu['srg']['pengiriman']);
        $this->assertSame([85, 61], [$kartu['srg']['sorting']['order'], $kartu['srg']['sorting']['sudah']]);
        $this->assertSame('berjalan', $kartu['srg']['status']);
        $this->assertSame(8, $kartu['srg']['ringkasan']['jumlah_sekolah']);
        $this->assertSame(2, $kartu['kubar']['ringkasan']['jumlah_sekolah']);

        preg_match('~<article class="kartu-proyek[^"]*" data-kode="srg">.*?</article>~s', $response->getContent(), $srg);
        $this->assertStringContainsString('<span>Sorting</span>', $srg[0]);
        $this->assertStringContainsString('<span>Distribusi</span>', $srg[0]);
        $this->assertStringContainsString('<span>sortir</span>', $srg[0]);
        $this->assertStringContainsString('sekolah sorting 100%', $srg[0]);
        $this->assertStringNotContainsString('Pengiriman', $srg[0]);
    }

    /** Kartu status srg: Jumlah Siswa, empat status, dan BAST; angka di atas nama status. */
    private function assertKartuStatusSrgTetap(string $html): void
    {
        $this->assertStringContainsString('class="row kartu-ringkasan"', $html);
        $this->assertStringNotContainsString('kartu-judul-atas', $html);
        $this->assertStringContainsString('Jumlah Siswa', $html);
        $this->assertStringContainsString('class="kartu-status warna-bast"', $html);
        $this->assertStringContainsString('Diterima User', $html);
        // Jumlah Siswa + empat status + BAST.
        $this->assertSame(6, preg_match_all('~<span class="atas">\s*<span class="angka">~', $html));
        $this->assertSame(0, preg_match_all('~<span class="atas">\s*<span class="judul">~', $html));
    }

    private function halaman(array $query = [])
    {
        return $this->actingAs($this->admin)
            ->withSession($this->sesiProyek($this->srg))
            ->get(route('reports.customer_order', $query))
            ->assertOk();
    }

    private function sebagaiSrg(callable $callback): mixed
    {
        return ProyekAktif::pakai($this->srg->id, $callback);
    }

    /** @return array<int, string> id order => status */
    private function statusMenurutNama(array $statusPerNama): array
    {
        $hasil = [];
        foreach ($statusPerNama as $nama => $status) {
            $hasil[$this->order[$nama]['id']] = $status;
        }
        ksort($hasil);

        return $hasil;
    }
}
