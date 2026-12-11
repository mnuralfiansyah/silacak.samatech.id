<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Proyek;
use App\Models\User;
use App\Services\CustomerOrderReportStatusService;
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
 * Proyek rakitan (kubar) saat pengguna bertindak di luar urutan: tombol diklik tidak berurutan
 * atau dua kali, id order proyek lain, parameter URL diutak-atik, payload form disisipi, dan
 * data yang janggal. Yang dijaga: tidak ada error, tahap order tidak bergeser karena tindakan
 * yang ditolak, dan tidak ada data yang ikut berubah.
 */
class StatusOrderRakitanTindakanJanggalTest extends TestCase
{
    use OrderSekolahProyek;
    use RefreshDatabase;

    private const MEJA_KURSI = ['MEJA SISWA' => 10, 'KURSI SISWA' => 10];

    private const PENERIMA = [
        'nama_penerima' => 'Kepala Sekolah',
        'jabatan_penerima' => 'Kepala',
        'nomor_hp_penerima' => '0812',
    ];

    private Proyek $srg;

    private Proyek $kubar;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        [$this->srg, $this->kubar] = $this->proyekSrgDanKubar();
        $this->admin = $this->superadminUji();
    }

    /** Berita acara: validasi sebelum upload, file salah, bukti lama, tanpa centang, klik dua kali. */
    public function test_validasi_berita_acara_tidak_berurutan_tidak_menggeser_tahap(): void
    {
        $order = $this->orderUji($this->kubar, 'SD BA', self::MEJA_KURSI);
        $this->suratJalanUji($order, [$this->sortingUji($order, self::MEJA_KURSI)], diterima: true);
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        // Validasi padahal belum ada yang diunggah.
        $this->validasiBa($order, 999999)->assertSessionHasErrors('bukti_terima');
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        // File yang bukan gambar/PDF ditolak; status berita acara tetap Belum Upload.
        $this->unggahBa($order, UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))
            ->assertSessionHasErrors();
        $this->assertNull($this->kolomOrder($order, 'bukti_terima_uploaded_at'));
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        // Sekolah mengganti berita acara; admin memvalidasi bukti yang lama: ditolak.
        $this->unggahBa($order, UploadedFile::fake()->create('ba-1.pdf', 20, 'application/pdf'))->assertSessionHas('success');
        $lama = $this->mediaBaTerakhir($order);
        $this->unggahBa($order, UploadedFile::fake()->create('ba-2.pdf', 20, 'application/pdf'))->assertSessionHas('success');
        $baru = $this->mediaBaTerakhir($order);
        $this->assertNotSame($lama, $baru);
        $this->validasiBa($order, $lama)->assertSessionHasErrors('bukti_terima');
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        // Tanpa centang "sudah diperiksa dan sesuai".
        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->post(route('verifikasi_sekolah.bukti_terima.validate', $order['id']), ['bukti_terima_media_id' => $baru])
            ->assertSessionHasErrors('bukti_terima_sesuai');
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        $this->validasiBa($order, $baru)->assertSessionHas('success');
        $this->assertSame('selesai', $this->statusOrder($order));
        $waktuValidasi = $this->kolomOrder($order, 'bukti_terima_validated_at');

        // Klik dua kali: tidak ada yang berubah.
        $this->travel(5)->minutes();
        $this->validasiBa($order, $baru)->assertSessionHas('success');
        $this->assertSame($waktuValidasi, $this->kolomOrder($order, 'bukti_terima_validated_at'));
        $this->assertSame('selesai', $this->statusOrder($order));

        $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->post(route('verifikasi_sekolah.bukti_terima.validate', 999999), ['bukti_terima_sesuai' => 1, 'bukti_terima_media_id' => $baru])
            ->assertNotFound();
    }

    /** Akun sekolah boleh mengunggah berita acara sekolahnya sendiri, tapi tidak boleh memvalidasinya. */
    public function test_akun_sekolah_tidak_bisa_menyelesaikan_ordernya_sendiri(): void
    {
        $order = $this->orderUji($this->kubar, 'SD AKUN', self::MEJA_KURSI);
        $lain = $this->orderUji($this->kubar, 'SD TETANGGA', self::MEJA_KURSI);
        /** @var User $sekolah */
        $sekolah = User::factory()->create(['customer_id' => $order['customer_id'], 'proyek_id' => $this->kubar->id]);

        $this->actingAs($sekolah)->post(route('verifikasi_sekolah.bukti_terima.upload', $order['id']), [
            'bukti_terima' => [UploadedFile::fake()->create('ba.pdf', 20, 'application/pdf')],
        ])->assertSessionHas('success');
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));

        $this->actingAs($sekolah)->post(route('verifikasi_sekolah.bukti_terima.validate', $order['id']), [
            'bukti_terima_sesuai' => 1,
            'bukti_terima_media_id' => $this->mediaBaTerakhir($order),
        ])->assertForbidden();
        $this->assertNull($this->kolomOrder($order, 'bukti_terima_validated_at'));
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));

        // Order sekolah lain tidak bisa disentuh.
        $this->actingAs($sekolah)->post(route('verifikasi_sekolah.bukti_terima.upload', $lain['id']), [
            'bukti_terima' => [UploadedFile::fake()->create('ba.pdf', 20, 'application/pdf')],
        ])->assertNotFound();
        $this->assertNull($this->kolomOrder($lain, 'bukti_terima_uploaded_at'));
    }

    /**
     * Surat jalan: diselesaikan sebelum diverifikasi, diverifikasi atau diselesaikan dua kali,
     * dihapus setelah diverifikasi, dan dibatalkan setelah berita acara divalidasi.
     */
    public function test_surat_jalan_tidak_berurutan_tidak_menggeser_tahap(): void
    {
        $sesi = $this->sesiProyek($this->kubar);
        $order = $this->orderUji($this->kubar, 'SD SJ', self::MEJA_KURSI);
        $sj = $this->suratJalanUji($order, [$this->sortingUji($order, self::MEJA_KURSI)], verifikasi: false);
        $selesaikan = fn () => $this->actingAs($this->admin)->withSession($sesi)
            ->post(route('surat_jalan_customers.complete', $sj), self::PENERIMA + [
                'photos' => [UploadedFile::fake()->image('tiba.jpg')],
                'pdfs' => [UploadedFile::fake()->create('tiba.pdf', 10, 'application/pdf')],
            ]);
        $json = fn (string $rute) => $this->actingAs($this->admin)->withSession($sesi)->postJson(route($rute, $sj));

        $selesaikan()->assertSessionHas('error');
        $this->assertSame(0, (int) $this->kolomSj($sj, 'is_terima'));
        $json('surat_jalan_customers.unverify')->assertStatus(422);
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));

        $json('surat_jalan_customers.verify')->assertOk();
        $json('surat_jalan_customers.verify')->assertStatus(422);
        $this->assertSame('sorting', $this->statusOrder($order));

        $selesaikan()->assertSessionHas('success');
        $selesaikan()->assertSessionHas('error');
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        $this->actingAs($this->admin)->withSession($sesi)
            ->deleteJson(route('surat_jalan_customers.destroy', $sj))->assertJson(['success' => false]);
        $this->assertNull($this->kolomSj($sj, 'deleted_at'));
        $this->assertSame('proses_kirim', $this->statusOrder($order));

        // Sudah Selesai lewat berita acara: batal verifikasi surat jalan tidak membatalkan Selesai.
        $this->beritaAcaraUji($order);
        $json('surat_jalan_customers.unverify')->assertOk();
        $this->assertSame(0, (int) $this->kolomSj($sj, 'is_terima'));
        $this->assertSame('selesai', $this->statusOrder($order));
    }

    /** Tandai/Batalkan Pengeluaran Komplit (penanda sorting) tidak memindahkan tahap rakitan. */
    public function test_tandai_pengeluaran_komplit_tidak_memindahkan_tahap(): void
    {
        $sesi = $this->sesiProyek($this->kubar);
        $order = $this->orderUji($this->kubar, 'SD KOMPLIT', self::MEJA_KURSI);
        $this->sortingUji($order, self::MEJA_KURSI);

        $this->actingAs($this->admin)->withSession($sesi)
            ->postJson(route('customer_orders.complete', $order['id']))->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(1, (int) $this->kolomOrder($order, 'is_selesai'));
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));
        $this->assertSame('Antrian', $this->model($order)->status_order_label);

        $this->actingAs($this->admin)->withSession($sesi)
            ->postJson(route('customer_orders.uncomplete', $order['id']))->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('menunggu_sorting', $this->statusOrder($order));
    }

    /** Selesaikan Order (alur srg) ditolak untuk order rakitan di tahap mana pun, tanpa menyimpan apa-apa. */
    public function test_selesaikan_order_manual_ditolak_di_setiap_tahap(): void
    {
        foreach ($this->satuOrderPerTahap() as $tahap => $order) {
            $sebelum = $this->statusOrder($order);
            $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
                ->post(route('customer_orders.complete_delivery', $order['id']), self::PENERIMA + [
                    'photos' => [UploadedFile::fake()->image('terima.jpg')],
                    'pdfs' => [UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf')],
                ])
                ->assertSessionHas('error');

            $this->assertSame($sebelum, $this->statusOrder($order), $tahap);
            $this->assertNull($this->kolomOrder($order, 'nama_penerima'), $tahap);
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** Id order proyek lain lewat URL atau lewat sesi proyek lain: tidak ketemu, tidak berubah. */
    public function test_order_proyek_lain_tidak_bisa_disentuh(): void
    {
        $kubar = $this->orderUji($this->kubar, 'SD KUBAR', self::MEJA_KURSI);
        $this->suratJalanUji($kubar, [$this->sortingUji($kubar, self::MEJA_KURSI)], diterima: true);
        $srg = $this->orderUji($this->srg, 'SD SRG', ['SERAGAM' => 10]);
        $penyelesaian = self::PENERIMA + [
            'photos' => [UploadedFile::fake()->image('terima.jpg')],
            'pdfs' => [UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf')],
        ];

        // Dari sesi srg, order kubar tidak ketemu: penolakan rakitan tidak bisa diakali lewat ganti proyek.
        // (Selesaikan Order menangkap semua error jadi pesan "Gagal menyelesaikan Order", bukan 404.)
        $sesiSrg = $this->sesiProyek($this->srg);
        $this->actingAs($this->admin)->withSession($sesiSrg)
            ->post(route('customer_orders.complete_delivery', $kubar['id']), $penyelesaian)
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->actingAs($this->admin)->withSession($sesiSrg)
            ->post(route('verifikasi_sekolah.bukti_terima.upload', $kubar['id']), [
                'bukti_terima' => [UploadedFile::fake()->create('ba.pdf', 20, 'application/pdf')],
            ])->assertNotFound();
        $this->assertNull($this->kolomOrder($kubar, 'nama_penerima'));
        $this->assertNull($this->kolomOrder($kubar, 'bukti_terima_uploaded_at'));
        $this->assertSame('proses_kirim', $this->statusOrder($kubar));

        // Dari sesi kubar, order srg juga tidak ketemu.
        $sesiKubar = $this->sesiProyek($this->kubar);
        foreach (['customer_orders.show', 'reports.customer_order.show'] as $rute) {
            $this->actingAs($this->admin)->withSession($sesiKubar)->get(route($rute, $srg['id']))->assertNotFound();
            $this->actingAs($this->admin)->withSession($sesiKubar)->get(route($rute, 999999))->assertNotFound();
        }
    }

    /** Parameter URL laporan diutak-atik: tidak ada error, isinya tetap aman. */
    public function test_parameter_laporan_diutak_atik_tetap_aman(): void
    {
        $this->satuOrderPerTahap();
        $sesi = $this->sesiProyek($this->kubar);
        $parameter = [
            ['status' => ['selesai']],
            ['status' => 'selesai_klop'],
            ['status' => 'selesai_belum_klop'],
            ['status' => '<script>alert(1)</script>'],
            ['status' => ' sorting '],
            ['per_page' => '999999'],
            ['per_page' => ['all']],
            ['kota_id' => '-5'],
            ['kota_id' => 'abc'],
            ['tanggal_from' => '2026-13-45', 'tanggal_to' => 'kemarin'],
            ['search' => ['x']],
            ['search' => "' OR 1=1 --"],
            ['page' => '-1'],
            ['page' => '99999'],
            ['page' => ['2']],
            // Parameter daftar Order Sekolah.
            ['search' => '<script>alert(1)</script>'],
            ['date_from' => 'kemarin', 'date_to' => ['x']],
            ['date_from' => ['2026-01-01']],
            ['per_page' => '-1'],
            ['per_page' => '0'],
            ['sort_by' => ['nomor'], 'sort_order' => ['asc']],
            ['sort_by' => 'id; DROP TABLE customer_orders', 'sort_order' => 'sideways'],
            ['jenis_sekolah' => ['SD']],
            ['is_verified' => ['1']],
        ];
        Excel::fake();

        foreach ($parameter as $query) {
            $label = json_encode($query);
            foreach (['reports.customer_order', 'customer_orders.index'] as $rute) {
                $isi = $this->actingAs($this->admin)->withSession($sesi)
                    ->get(route($rute, $query))->assertOk()->getContent();
                $this->assertStringNotContainsString('<script>alert(1)</script>', $isi, $rute . ' ' . $label);
                $this->assertStringNotContainsString('SD SRG LAIN', $isi, $rute . ' ' . $label);
            }
            $this->actingAs($this->admin)->withSession($sesi)
                ->get(route('reports.customer_order.export', $query))->assertOk();
            $this->actingAs($this->admin)->withSession($sesi)
                ->get(route('customer_orders.export', $query))->assertOk();
        }
        $this->actingAs($this->admin)->withSession($sesi)->get(route('dashboard', ['status' => ['x']]))->assertOk();
        $this->assertSame(4, DB::table('customer_orders')->where('proyek_id', $this->kubar->id)->count());

        // Per halaman tanpa batas atas (per_page besar lewat URL tetap jalan); nol, minus, dan array
        // memakai bawaan 10.
        foreach (['500' => 500, '25' => 25, '100' => 100, '0' => 10, '-1' => 10] as $minta => $dapat) {
            $daftar = $this->actingAs($this->admin)->withSession($sesi)
                ->get(route('customer_orders.index', ['per_page' => $minta]))->assertOk();
            $this->assertSame($dapat, $daftar->viewData('customer_orders')->perPage(), 'per_page=' . $minta);
        }
        $daftar = $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.index', ['per_page' => ['50']]))->assertOk();
        $this->assertSame(10, $daftar->viewData('customer_orders')->perPage());
        // Filter teks biasa tetap jalan seperti sebelumnya.
        $cari = $this->actingAs($this->admin)->withSession($sesi)
            ->get(route('customer_orders.index', ['search' => 'KT TIBA']))->assertOk();
        $this->assertSame(['KT TIBA'], $cari->viewData('customer_orders')->getCollection()->pluck('nama_customer')->all());
    }

    /**
     * Data janggal: qty nol, qty sorting minus, baris order dihapus, barang di luar order,
     * order dihapus, dan tanggal validasi tanpa tanggal upload.
     */
    public function test_data_janggal_tidak_membuat_error_atau_status_salah(): void
    {
        // Proyek kubar tanpa order: dashboard tetap terbuka, semua angka nol.
        $kosong = $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->get(route('dashboard'))->assertOk()->assertSee('Progres Pengiriman');
        $this->assertSame(['order' => 0, 'sudah' => 0, 'sisa' => 0, 'sekolah' => ['lengkap' => 0, 'semua' => 0]], $kosong->viewData('progresPengiriman'));

        $harapan = [];
        $buat = function (string $nama, string $status, array $qty = self::MEJA_KURSI) use (&$harapan): array {
            $order = $this->orderUji($this->kubar, $nama, $qty);
            $harapan[$order['id']] = $status;

            return $order;
        };

        $buat('J01 QTY NOL', 'menunggu_sorting', ['MEJA SISWA' => 0, 'KURSI SISWA' => 0]);
        $o = $buat('J02 QTY NOL DAN BA', 'selesai', ['MEJA SISWA' => 0]);
        $this->beritaAcaraUji($o);

        // Koreksi minus di sorting lain: total meja di surat jalan jadi 5, belum lengkap, progres tidak minus.
        $o = $buat('J03 SORTIR MINUS', 'menunggu_sorting', ['MEJA SISWA' => 10]);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10]), $this->sortingUji($o, ['MEJA SISWA' => -5])]);
        $o = $buat('J04 HANYA MINUS', 'menunggu_sorting', ['MEJA SISWA' => 10]);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => -10])], diterima: true);

        // Baris kursi dihapus dari order: cukup meja yang dikirim.
        $o = $buat('J05 BARIS ORDER DIHAPUS', 'sorting');
        DB::table('customer_order_barangs')->where('id', $o['lines']['KURSI SISWA'])->update(['deleted_at' => now()]);
        $this->suratJalanUji($o, [$this->sortingUji($o, ['MEJA SISWA' => 10])]);

        // Barang yang tidak dipesan ikut terkirim: tidak menambah progres.
        $o = $buat('J06 BARANG DI LUAR ORDER', 'sorting');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI + ['LEMARI' => 5])]);

        // Tanggal validasi terisi tanpa tanggal upload (diubah langsung di database): bukan Selesai.
        $o = $buat('J07 VALIDASI TANPA UPLOAD', 'proses_kirim');
        $this->suratJalanUji($o, [$this->sortingUji($o, self::MEJA_KURSI)], diterima: true);
        DB::table('customer_orders')->where('id', $o['id'])->update(['bukti_terima_validated_at' => now()]);

        // Order dihapus: tidak dihitung, dan membacanya lewat withTrashed tidak error.
        $dihapus = $this->orderUji($this->kubar, 'J08 ORDER DIHAPUS', self::MEJA_KURSI);
        $this->beritaAcaraUji($dihapus);
        DB::table('customer_orders')->where('id', $dihapus['id'])->update(['deleted_at' => now()]);

        $layanan = app(StatusOrderRakitanService::class);
        ksort($harapan);
        $this->assertSame($harapan, $layanan->statusPerOrder([...array_keys($harapan), $dihapus['id'], 999999, null, 0, '']));
        $terhapus = CustomerOrder::query()->withoutGlobalScopes()->withTrashed()->findOrFail($dihapus['id']);
        $this->assertSame('menunggu_sorting', $terhapus->status_order);
        $this->assertSame('Antrian', $terhapus->status_order_label);

        // Order: J01 0, J02 0, J03 10, J04 10, J05 10, J06 20, J07 20 = 70. Terkirim: J03 5, J04 0, J05 10, J06 20, J07 20.
        $progres = $layanan->progresPengiriman(CustomerOrder::query()->withoutGlobalScopes()->where('proyek_id', $this->kubar->id));
        $this->assertSame(['order' => 70, 'sudah' => 55, 'sisa' => 15, 'sekolah' => ['lengkap' => 3, 'semua' => 7]], $progres);
        $this->assertSame(
            ['order' => 0, 'sudah' => 0, 'sisa' => 0, 'sekolah' => ['lengkap' => 0, 'semua' => 0]],
            $layanan->progresPengiriman(CustomerOrder::query()->whereRaw('1 = 0'))
        );

        // Semua halaman kubar tetap terbuka dengan data ini.
        $sesi = $this->sesiProyek($this->kubar);
        $this->actingAs($this->admin)->withSession($sesi)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order'))->assertOk();
        $this->actingAs($this->admin)->withSession($sesi)->get(route('customer_orders.index', ['per_page' => 50]))->assertOk();
        foreach (array_keys($harapan) as $id) {
            $this->actingAs($this->admin)->withSession($sesi)->get(route('customer_orders.show', $id))->assertOk();
            $this->actingAs($this->admin)->withSession($sesi)->get(route('reports.customer_order.show', $id))->assertOk();
        }
    }

    /** Lebih dari satu putaran hitung (500 order per putaran): semua order tetap terhitung. */
    public function test_lebih_dari_500_order_terhitung_semua(): void
    {
        $waktu = ['created_at' => now(), 'updated_at' => now()];
        $nama = array_map(fn (int $i) => sprintf('MASSAL %03d', $i), range(0, 498));
        DB::table('customers')->insert(array_map(fn ($n) => ['proyek_id' => $this->kubar->id, 'nama_customer' => $n] + $waktu, $nama));
        $customer = DB::table('customers')->where('nama_customer', 'like', 'MASSAL %')->pluck('id', 'nama_customer');
        DB::table('customer_orders')->insert(array_map(fn ($n) => [
            'proyek_id' => $this->kubar->id,
            'nomor' => 'CO-' . $n,
            'tanggal' => '2026-09-01',
            'customer_id' => $customer[$n],
            'nama_customer' => $n,
            'jumlah_qty' => 20,
            'jumlah_siswa' => 10,
            'is_verified' => 1,
        ] + $waktu, $nama));
        $orderIds = DB::table('customer_orders')->where('nama_customer', 'like', 'MASSAL %')->orderBy('id')->pluck('id')->all();
        $baris = [];
        foreach ($orderIds as $id) {
            foreach (self::MEJA_KURSI as $barang => $qty) {
                $baris[] = ['customer_order_id' => $id, 'barang_id' => $this->barangUji($this->kubar, $barang), 'qty' => $qty, 'satuan' => 'pcs'] + $waktu;
            }
        }
        DB::table('customer_order_barangs')->insert($baris);
        // Selang-seling: genap Selesai lewat berita acara, ganjil Antrian.
        DB::table('customer_orders')->whereIn('id', array_values(array_filter($orderIds, fn (int $urutan) => $urutan % 2 === 0, ARRAY_FILTER_USE_KEY)))
            ->update(['bukti_terima_uploaded_at' => now(), 'bukti_terima_validated_at' => now()]);
        // Order ke-500 dan ke-501: satu di ujung putaran pertama, satu di putaran kedua.
        $tiba = $this->orderUji($this->kubar, 'MASSAL TIBA', self::MEJA_KURSI);
        $this->suratJalanUji($tiba, [$this->sortingUji($tiba, self::MEJA_KURSI)], diterima: true);
        $kirim = $this->orderUji($this->kubar, 'MASSAL KIRIM', self::MEJA_KURSI);
        $this->suratJalanUji($kirim, [$this->sortingUji($kirim, self::MEJA_KURSI)]);

        $status = app(StatusOrderRakitanService::class)->statusPerOrder([...$orderIds, $tiba['id'], $kirim['id']]);
        $this->assertCount(501, $status);
        $this->assertSame('proses_kirim', $status[$tiba['id']]);
        $this->assertSame('sorting', $status[$kirim['id']]);
        $hitung = array_count_values($status);
        ksort($hitung);
        $this->assertSame(['menunggu_sorting' => 249, 'proses_kirim' => 1, 'selesai' => 250, 'sorting' => 1], $hitung);

        $klasifikasi = ProyekAktif::pakai($this->kubar->id, fn () => app(CustomerOrderReportStatusService::class)->klasifikasi(CustomerOrder::query()));
        $this->assertSame(
            ['jumlah_sekolah' => 501, 'menunggu_sorting' => 249, 'sorting' => 1, 'proses_kirim' => 1, 'selesai' => 250, 'selesai_belum_klop' => 0],
            $klasifikasi['ringkasan']
        );

        $dashboard = $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))->get(route('dashboard'))->assertOk();
        $this->assertSame(
            ['order' => 10020, 'sudah' => 40, 'sisa' => 9980, 'sekolah' => ['lengkap' => 2, 'semua' => 501]],
            $dashboard->viewData('progresPengiriman')
        );
    }

    /**
     * Isi kolom tipe yang tidak baku dianggap standar oleh semua bagian sekaligus (aturan status
     * dan label), supaya tidak ada order yang statusnya rakitan tetapi labelnya srg.
     */
    public function test_tipe_tidak_baku_dianggap_standar_secara_konsisten(): void
    {
        $order = $this->orderUji($this->srg, 'SD SRG', ['SERAGAM' => 10]);
        $this->beritaAcaraUji($order);

        foreach (['RAKITAN', 'Rakitan', 'rakitan ', ' rakitan', '', 'standar', 'lainnya'] as $tipe) {
            DB::table('proyeks')->where('id', $this->srg->id)->update(['tipe' => $tipe]);
            ProyekAktif::lupakanCache();
            $label = json_encode($tipe);

            $this->assertSame([$this->kubar->id], Proyek::idRakitan(), $label);
            $this->assertFalse($this->srg->fresh()->isRakitan(), $label);
            $this->assertFalse(ProyekAktif::pakai($this->srg->id, fn () => ProyekAktif::rakitan()), $label);
            $model = $this->model($order);
            $this->assertFalse($model->isRakitan(), $label);
            $this->assertSame('menunggu_sorting', $model->status_order, $label);
            $this->assertSame('Antrian Sorting', $model->status_order_label, $label);
        }
    }

    /** Form Kelola Proyek tidak bisa mengubah tipe, walau payloadnya disisipi. */
    public function test_form_proyek_tidak_bisa_mengubah_tipe(): void
    {
        $order = $this->orderUji($this->kubar, 'SD TETAP RAKITAN', self::MEJA_KURSI);
        $this->beritaAcaraUji($order);
        $semua = [ProyekAktif::SESSION_KEY => null];

        $this->actingAs($this->admin)->withSession($semua)->put(route('proyek.update', $this->kubar), [
            'kode' => 'kubar-baru',
            'nama_aplikasi' => 'SILACAK KUBAR',
            'nama_perusahaan' => 'PT. KUBAR',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-01-01',
            'tipe' => Proyek::TIPE_STANDAR,
        ])->assertSessionHasNoErrors()->assertRedirect(route('proyek.index'));
        ProyekAktif::lupakanCache();
        $this->assertSame('kubar-baru', $this->kubar->fresh()->kode);
        $this->assertSame(Proyek::TIPE_RAKITAN, $this->kubar->fresh()->tipe);
        $this->assertSame('selesai', $this->model($order)->status_order);

        $this->actingAs($this->admin)->withSession($semua)->post(route('proyek.store'), [
            'kode' => 'proyek-baru',
            'nama_aplikasi' => 'PROYEK BARU',
            'nama_perusahaan' => 'PT. BARU',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-01-01',
            'admin_name' => 'Admin Baru',
            'admin_username' => 'admin_proyek_baru',
            'admin_password' => 'rahasia123',
            'admin_password_confirmation' => 'rahasia123',
            'tipe' => Proyek::TIPE_RAKITAN,
        ])->assertSessionHasNoErrors();
        $this->assertSame(Proyek::TIPE_STANDAR, Proyek::query()->where('kode', 'proyek-baru')->value('tipe'));
        $this->assertSame([$this->kubar->id], Proyek::idRakitan());
    }

    /** @return array{antrian: array, pengiriman: array, tiba: array, selesai: array} */
    private function satuOrderPerTahap(): array
    {
        $antrian = $this->orderUji($this->kubar, 'KA ANTRIAN', self::MEJA_KURSI);
        $this->sortingUji($antrian, self::MEJA_KURSI);
        $pengiriman = $this->orderUji($this->kubar, 'KP PENGIRIMAN', self::MEJA_KURSI);
        $this->suratJalanUji($pengiriman, [$this->sortingUji($pengiriman, self::MEJA_KURSI)]);
        $tiba = $this->orderUji($this->kubar, 'KT TIBA', self::MEJA_KURSI);
        $this->suratJalanUji($tiba, [$this->sortingUji($tiba, self::MEJA_KURSI)], diterima: true);
        $selesai = $this->orderUji($this->kubar, 'KS SELESAI', self::MEJA_KURSI);
        $this->suratJalanUji($selesai, [$this->sortingUji($selesai, self::MEJA_KURSI)], diterima: true);
        $this->beritaAcaraUji($selesai);
        $this->orderUji($this->srg, 'SD SRG LAIN', ['SERAGAM' => 10]);

        $this->assertSame(
            ['menunggu_sorting', 'sorting', 'proses_kirim', 'selesai'],
            array_map(fn (array $order) => $this->statusOrder($order), [$antrian, $pengiriman, $tiba, $selesai])
        );

        return compact('antrian', 'pengiriman', 'tiba', 'selesai');
    }

    private function unggahBa(array $order, UploadedFile $file)
    {
        return $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->post(route('verifikasi_sekolah.bukti_terima.upload', $order['id']), ['bukti_terima' => [$file]]);
    }

    private function validasiBa(array $order, int $mediaId)
    {
        return $this->actingAs($this->admin)->withSession($this->sesiProyek($this->kubar))
            ->post(route('verifikasi_sekolah.bukti_terima.validate', $order['id']), [
                'bukti_terima_sesuai' => 1,
                'bukti_terima_media_id' => $mediaId,
            ]);
    }

    private function mediaBaTerakhir(array $order): int
    {
        return (int) $this->model($order)->buktiTerimaFiles()->reorder()->max('id');
    }

    private function model(array $order): CustomerOrder
    {
        return CustomerOrder::query()->withoutGlobalScopes()->findOrFail($order['id']);
    }

    private function kolomOrder(array $order, string $kolom): mixed
    {
        return DB::table('customer_orders')->where('id', $order['id'])->value($kolom);
    }

    private function kolomSj(int $sj, string $kolom): mixed
    {
        return DB::table('surat_jalan_customers')->where('id', $sj)->value($kolom);
    }

    private function statusOrder(array $order): string
    {
        return app(StatusOrderRakitanService::class)->statusPerOrder([$order['id']])[$order['id']];
    }
}
