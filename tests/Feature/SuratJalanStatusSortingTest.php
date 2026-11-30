<?php

namespace Tests\Feature;

use App\Models\SuratJalanCustomer;
use App\Models\User;
use App\Services\StatusSortingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Status sorting di daftar surat jalan: qty order dibandingkan dengan sorting
 * (pengeluaran) terverifikasi per barang dan ukuran, plus yang sudah jadi surat jalan.
 */
class SuratJalanStatusSortingTest extends TestCase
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
    // Aturan status
    // ---------------------------------------------------------------------

    public function test_selesai_bila_setiap_barang_disortir_sama_dengan_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10, 'CELANA' => 5]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 10, 'CELANA' => 5])]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SELESAI, $status['status']);
        $this->assertSame('Barang Klop / Selesai Sortir', $status['label']);
        $this->assertSame(['order' => 15, 'sortir' => 15, 'sj' => 15, 'kurang' => 0, 'lebih' => 0], $this->angka($status));
    }

    public function test_sedang_bila_masih_ada_barang_yang_belum_disortir(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10, 'CELANA' => 5]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 6])]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SEDANG, $status['status']);
        $this->assertSame('Belum Klop / Sedang Sortir', $status['label']);
        $this->assertSame(['order' => 15, 'sortir' => 6, 'sj' => 6, 'kurang' => 9, 'lebih' => 0], $this->angka($status));
        $this->assertSame(2, $status['barang_kurang']);
    }

    public function test_belum_bila_belum_ada_sorting_terverifikasi(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $this->sorting($order, ['BAJU' => 10], verified: false);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::BELUM, $status['status']);
        $this->assertSame('Belum Klop / Belum Sortir', $status['label']);
        $this->assertSame(0, $status['sortir']);
    }

    public function test_sorting_yang_belum_diverifikasi_tidak_dihitung(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 6])]);
        $this->sorting($order, ['BAJU' => 4], verified: false);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SEDANG, $status['status']);
        $this->assertSame(['order' => 10, 'sortir' => 6, 'sj' => 6, 'kurang' => 4, 'lebih' => 0], $this->angka($status));
    }

    public function test_total_sama_tapi_ukuran_tertukar_tetap_belum_klop(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU SMK - UK. M' => 5, 'BAJU SMK - UK. L' => 5]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU SMK - UK. M' => 7, 'BAJU SMK - UK. L' => 3])]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SEDANG, $status['status']);
        $this->assertSame(['order' => 10, 'sortir' => 10, 'sj' => 10, 'kurang' => 2, 'lebih' => 2], $this->angka($status));
    }

    public function test_sorting_barang_di_luar_order_dianggap_lebih(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $orderLain = $this->buatOrder('SMKN 2', ['DASI' => 3]);
        $pengeluaranId = $this->sorting($order, ['BAJU' => 10, 'TOPI' => 2]);
        // Baris yang menunjuk barang milik order sekolah lain.
        $this->barisSorting($pengeluaranId, $this->barang('DASI'), 3, $orderLain['lines']['DASI']);
        $this->suratJalan($order, [$pengeluaranId]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SEDANG, $status['status']);
        $this->assertSame(['order' => 10, 'sortir' => 15, 'sj' => 15, 'kurang' => 0, 'lebih' => 5], $this->angka($status));
        // Sorting milik order lain tidak ikut dihitung untuk order itu.
        $this->assertSame(StatusSortingService::BELUM, $this->statusOrder($orderLain)['status']);
    }

    public function test_varian_dihitung_di_level_terkecil(): void
    {
        [$order, $pengeluaranId] = $this->orderVarianLengkap();
        $this->suratJalan($order, [$pengeluaranId]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SELESAI, $status['status']);
        $this->assertSame(['order' => 10, 'sortir' => 10, 'sj' => 10, 'kurang' => 0, 'lebih' => 0], $this->angka($status));
        $this->assertSame(2, $status['barang']);
    }

    public function test_jadi_surat_jalan_hanya_menghitung_surat_jalan_yang_masih_aktif(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 6])]);
        $dihapus = $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 3])]);
        $this->sorting($order, ['BAJU' => 1]);
        DB::table('surat_jalan_customers')->where('id', $dihapus->id)->update(['deleted_at' => now()]);

        $status = $this->statusOrder($order);

        $this->assertSame(StatusSortingService::SELESAI, $status['status']);
        $this->assertSame(['order' => 10, 'sortir' => 10, 'sj' => 6, 'kurang' => 0, 'lebih' => 0], $this->angka($status));
    }

    public function test_surat_jalan_lama_tanpa_pivot_tetap_dihitung_jadi_surat_jalan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $pengeluaranLama = $this->sorting($order, ['BAJU' => 4]);
        $baris = DB::table('pengeluaran_barangs')->where('pengeluaran_id', $pengeluaranLama)->value('id');
        $this->suratJalanTanpaOrder($order, $baris);
        $baru = $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 6])]);

        $this->assertSame(10, $this->statusOrder($order)['sj']);

        $sortings = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.status_sorting', $baru->id))
            ->assertOk()
            ->json('sortings');
        $this->assertCount(1, $sortings[0]['surat_jalans']);
        $this->assertFalse($sortings[0]['surat_jalans'][0]['ini']);
        $this->assertTrue($sortings[1]['surat_jalans'][0]['ini']);
    }

    // ---------------------------------------------------------------------
    // Filter dan tabel
    // ---------------------------------------------------------------------

    public function test_filter_status_sorting_sama_dengan_status_di_kolom(): void
    {
        $selesai = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $this->suratJalan($selesai, [$this->sorting($selesai, ['BAJU' => 10])]);

        $kurang = $this->buatOrder('SMKN 2', ['BAJU' => 10, 'CELANA' => 5]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['BAJU' => 10])]);
        $this->suratJalan($kurang, [$this->sorting($kurang, ['CELANA' => 2])]);

        $tertukar = $this->buatOrder('SMKN 3', ['BAJU SMK - UK. M' => 5, 'BAJU SMK - UK. L' => 5]);
        $this->suratJalan($tertukar, [$this->sorting($tertukar, ['BAJU SMK - UK. M' => 7, 'BAJU SMK - UK. L' => 3])]);

        $luarOrder = $this->buatOrder('SMKN 4', ['BAJU' => 10]);
        $this->suratJalan($luarOrder, [$this->sorting($luarOrder, ['BAJU' => 10, 'TOPI' => 1])]);

        $belum = $this->buatOrder('SMKN 5', ['BAJU' => 10]);
        $this->suratJalan($belum, [$this->sorting($belum, ['BAJU' => 10], verified: false)], ['verified' => false]);

        [$varian, $pengeluaranVarian] = $this->orderVarianLengkap();
        $this->suratJalan($varian, [$pengeluaranVarian]);

        $tanpaOrder = $this->suratJalanTanpaOrder($selesai, null);

        $orderIds = collect([$selesai, $kurang, $tertukar, $luarOrder, $belum, $varian])->pluck('order_id');
        $statusPerOrder = app(StatusSortingService::class)->ringkasan($orderIds)->map(fn (array $ringkasan) => $ringkasan['status']);
        $this->assertSame(
            [StatusSortingService::SELESAI, StatusSortingService::SEDANG, StatusSortingService::SEDANG, StatusSortingService::SEDANG, StatusSortingService::BELUM, StatusSortingService::SELESAI],
            $statusPerOrder->values()->all()
        );

        $semua = SuratJalanCustomer::query()->get(['id', 'customer_order_id']);
        foreach (array_keys(StatusSortingService::LABEL) as $filter) {
            $harapan = $semua
                ->filter(fn (SuratJalanCustomer $sj) => $sj->customer_order_id && $statusPerOrder->get((int) $sj->customer_order_id) === $filter)
                ->pluck('id')->sort()->values()->all();

            $this->assertNotEmpty($harapan, 'Data uji harus punya surat jalan berstatus ' . $filter);
            $this->assertSame($harapan, $this->idTersaring($filter), 'Filter ' . $filter . ' harus sama dengan kolom Status Sorting.');
        }

        // Surat jalan tanpa order tidak punya status sorting, jadi hanya muncul tanpa filter.
        $this->assertContains($tanpaOrder->id, $this->idTersaring(''));
        $this->assertContains($tanpaOrder->id, $this->idTersaring('tidak-dikenal'));
    }

    public function test_index_menampilkan_kolom_dan_filter_status_sorting(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 1200, 'CELANA' => 34]);
        $sj = $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 1200])]);

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.index', ['status_sorting' => 'sedang']))
            ->assertOk()
            ->assertSee('<th>Status Sorting</th>', false)
            ->assertSee('name="status_sorting"', false)
            ->assertSee('<option value="sedang" selected>Belum Klop / Sedang Sortir</option>', false)
            ->assertSee(route('surat_jalan_customers.status_sorting', $sj->id), false)
            ->assertSee('badge bg-orange btn-status-sorting', false)
            ->assertSee('1.200 / 1.234 disortir');
    }

    public function test_filter_kabupaten_kota_menyaring_lewat_sekolah(): void
    {
        $kota = fn (string $nama) => DB::table('kotas')->insertGetId(['nama_kota' => $nama, 'created_at' => now(), 'updated_at' => now()]);
        $samarinda = $kota('Kota Samarinda');
        $balikpapan = $kota('Kota Balikpapan');
        $tanpaSuratJalan = $kota('Kutai Barat');

        $orderSamarinda = $this->buatOrder('SMKN 1 SAMARINDA', ['BAJU' => 10]);
        $orderBalikpapan = $this->buatOrder('SMKN 1 BALIKPAPAN', ['BAJU' => 10]);
        $orderKubar = $this->buatOrder('SMKN 1 KUBAR', ['BAJU' => 10]);
        DB::table('customers')->where('id', $orderSamarinda['customer_id'])->update(['kota_id' => $samarinda]);
        DB::table('customers')->where('id', $orderBalikpapan['customer_id'])->update(['kota_id' => $balikpapan]);
        DB::table('customers')->where('id', $orderKubar['customer_id'])->update(['kota_id' => $tanpaSuratJalan]);
        $sjSamarinda1 = $this->suratJalan($orderSamarinda, [$this->sorting($orderSamarinda, ['BAJU' => 6])]);
        $sjSamarinda2 = $this->suratJalan($orderSamarinda, [$this->sorting($orderSamarinda, ['BAJU' => 4])]);
        $sjBalikpapan = $this->suratJalan($orderBalikpapan, [$this->sorting($orderBalikpapan, ['BAJU' => 10])]);

        $response = $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.index', ['kota_id' => $samarinda]))
            ->assertOk()
            ->assertSee('name="kota_id"', false)
            ->assertSee('<option value="' . $samarinda . '" selected>Kota Samarinda</option>', false)
            ->assertSee('<option value="' . $balikpapan . '" >Kota Balikpapan</option>', false)
            // Kota yang sekolahnya belum punya surat jalan tidak jadi pilihan.
            ->assertDontSee('Kutai Barat');

        $this->assertEqualsCanonicalizing(
            [$sjSamarinda1->id, $sjSamarinda2->id],
            $response->viewData('surat_jalan_customers')->pluck('id')->all()
        );
        $this->assertSame(
            [$sjBalikpapan->id],
            $this->actingAs($this->admin)
                ->get(route('surat_jalan_customers.index', ['kota_id' => $balikpapan]))
                ->viewData('surat_jalan_customers')->pluck('id')->all()
        );
        $this->assertCount(3, $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.index', ['kota_id' => '']))
            ->viewData('surat_jalan_customers'));
    }

    // ---------------------------------------------------------------------
    // Pop-up
    // ---------------------------------------------------------------------

    public function test_popup_memuat_angka_rincian_barang_dan_riwayat_sorting(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10, 'CELANA' => 5]);
        $pertama = $this->sorting($order, ['BAJU' => 6], tanggal: '2026-09-10', koli: 2);
        $sj = $this->suratJalan($order, [$pertama], ['terima' => true]);
        $this->sorting($order, ['BAJU' => 4], tanggal: '2026-09-12');
        $this->sorting($order, ['CELANA' => 2], verified: false, tanggal: '2026-09-13');

        $data = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.status_sorting', $sj->id))
            ->assertOk()
            ->json();

        $this->assertSame('sedang', $data['status']);
        $this->assertSame('Belum Klop / Sedang Sortir', $data['label']);
        $this->assertSame('bg-orange', $data['badge']);
        $this->assertSame($sj->nomor_surat_jalan, $data['dibuka_dari']);
        $this->assertSame([
            'nomor' => 'CO-UJI-1',
            'sekolah' => 'SMKN 1',
            'url' => route('customer_orders.show', $order['order_id']),
        ], $data['order']);
        $this->assertSame([
            'order' => 15, 'sortir' => 10, 'sj' => 6, 'kurang' => 5, 'lebih' => 0,
            'barang' => 2, 'barang_kurang' => 1, 'jumlah_sj' => 1,
        ], $data['total']);
        $this->assertSame([
            ['nama' => 'BAJU', 'order' => 10, 'sortir' => 10, 'sj' => 6, 'kurang' => 0, 'lebih' => 0, 'di_order' => true],
            ['nama' => 'CELANA', 'order' => 5, 'sortir' => 0, 'sj' => 0, 'kurang' => 5, 'lebih' => 0, 'di_order' => true],
        ], $data['items']);

        $this->assertCount(3, $data['sortings']);
        [$masukSj, $belumSj, $belumVerifikasi] = $data['sortings'];
        $this->assertSame(['10/09/2026', 2, 6, true], [$masukSj['tanggal_text'], $masukSj['jumlah_koli'], $masukSj['qty'], $masukSj['is_verified']]);
        $this->assertSame(route('pengeluaran_barangs.show', $pertama), $masukSj['url']);
        $this->assertSame([[
            'nomor' => $sj->nomor_surat_jalan,
            'status_label' => 'Selesai',
            'ini' => true,
            'url' => route('surat_jalan_customers.show', $sj->id),
        ]], $masukSj['surat_jalans']);
        $this->assertSame([4, true, []], [$belumSj['qty'], $belumSj['is_verified'], $belumSj['surat_jalans']]);
        $this->assertSame([2, false], [$belumVerifikasi['qty'], $belumVerifikasi['is_verified']]);
    }

    public function test_popup_menandai_barang_di_luar_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $sj = $this->suratJalan($order, [$this->sorting($order, ['BAJU' => 12, 'TOPI' => 2])]);

        $items = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.status_sorting', $sj->id))
            ->assertOk()
            ->json('items');

        $this->assertSame([
            ['nama' => 'BAJU', 'order' => 10, 'sortir' => 12, 'sj' => 12, 'kurang' => 0, 'lebih' => 2, 'di_order' => true],
            ['nama' => 'TOPI', 'order' => 0, 'sortir' => 2, 'sj' => 2, 'kurang' => 0, 'lebih' => 2, 'di_order' => false],
        ], $items);
    }

    public function test_popup_surat_jalan_tanpa_order_memberi_pesan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $sj = $this->suratJalanTanpaOrder($order, null);

        $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.status_sorting', $sj->id))
            ->assertNotFound()
            ->assertJson(['message' => 'Surat jalan ini tidak terhubung ke order, jadi status sortingnya tidak bisa dihitung.']);
    }

    // ---------------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------------

    private function statusOrder(array $order): array
    {
        return app(StatusSortingService::class)->ringkasan([$order['order_id']])->get($order['order_id']);
    }

    private function angka(array $status): array
    {
        return array_intersect_key($status, array_flip(['order', 'sortir', 'sj', 'kurang', 'lebih']));
    }

    /** Id surat jalan di daftar untuk filter Status Sorting tertentu. */
    private function idTersaring(string $filter): array
    {
        return $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.index', ['status_sorting' => $filter, 'per_page' => 100]))
            ->assertOk()
            ->viewData('surat_jalan_customers')
            ->pluck('id')->sort()->values()->all();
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

    /** Satu sorting (pengeluaran) untuk order; barang yang tidak ada di order tidak punya baris order. */
    private function sorting(array $order, array $qty, bool $verified = true, string $tanggal = '2026-09-10', int $koli = 1): int
    {
        $pengeluaranId = $this->pengeluaran($order, $verified, $tanggal, $koli);
        foreach ($qty as $nama => $jumlah) {
            $this->barisSorting($pengeluaranId, $this->barang($nama), $jumlah, $order['lines'][$nama] ?? null);
        }

        return $pengeluaranId;
    }

    private function pengeluaran(array $order, bool $verified = true, string $tanggal = '2026-09-10', int $koli = 1): int
    {
        return DB::table('pengeluarans')->insertGetId([
            'nomor' => 'OUT-UJI-' . (++$this->urut),
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => $tanggal,
            'is_verified' => $verified ? 1 : 0,
            'jumlah_koli' => $koli,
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

    /** Order BAJU dengan dua ukuran sebagai varian, beserta sorting lengkapnya (baris induk dan varian). */
    private function orderVarianLengkap(): array
    {
        $order = $this->buatOrder('SMKN Varian', []);
        $bajuId = $this->barang('BAJU VARIAN');
        $induk = $this->barisOrder($order, $bajuId, 10);
        $ukuranM = $this->barisOrder($order, $bajuId, 4, $induk);
        $ukuranL = $this->barisOrder($order, $bajuId, 6, $induk);

        $pengeluaranId = $this->pengeluaran($order);
        $akar = $this->barisSorting($pengeluaranId, $bajuId, 10, $induk);
        $this->barisSorting($pengeluaranId, $bajuId, 4, $ukuranM, $akar);
        $this->barisSorting($pengeluaranId, $bajuId, 6, $ukuranL, $akar);

        return [$order, $pengeluaranId];
    }

    private function suratJalan(array $order, array $pengeluaranIds, array $opsi = []): SuratJalanCustomer
    {
        $id = $this->barisSuratJalan($order, [
            'customer_order_id' => $order['order_id'],
            'status_pengiriman' => ($opsi['verified'] ?? true) ? 'verified' : null,
            'is_terima' => ($opsi['terima'] ?? false) ? 1 : 0,
        ]);
        foreach ($pengeluaranIds as $pengeluaranId) {
            DB::table('surat_jalan_customer_pengeluaran')->insert([
                'surat_jalan_customer_id' => $id,
                'pengeluaran_id' => $pengeluaranId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return SuratJalanCustomer::findOrFail($id);
    }

    /** Surat jalan lama: tanpa id order dan tanpa pivot, hanya menunjuk satu baris pengeluaran. */
    private function suratJalanTanpaOrder(array $order, ?int $pengeluaranBarangId): SuratJalanCustomer
    {
        return SuratJalanCustomer::findOrFail($this->barisSuratJalan($order, [
            'customer_order_id' => null,
            'pengeluaran_barang_id' => $pengeluaranBarangId,
            'status_pengiriman' => 'verified',
            'is_terima' => 1,
        ]));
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
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ], $kolom));
    }
}
