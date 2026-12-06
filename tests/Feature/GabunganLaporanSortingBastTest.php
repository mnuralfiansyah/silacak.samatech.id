<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fitur yang dipindah dari branch intergate (satu proyek per kode) ke aplikasi gabungan
 * (satu kode untuk banyak proyek): Laporan Sorting, panel Progres Sorting, Cetak BAST,
 * dan filter kategori barang hanya membaca data proyek aktif.
 */
class GabunganLaporanSortingBastTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyekA;

    private Proyek $proyekB;

    private User $superadmin;

    private User $adminA;

    private User $adminB;

    private array $orderA;

    private array $orderB;

    private array $kategoriIds = [];

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');

        $this->proyekA = Proyek::query()->orderBy('id')->firstOrFail();
        $this->proyekA->update(['nama_perusahaan' => 'PT. PROYEK ALFA', 'kode' => 'alfa']);
        $this->proyekB = Proyek::query()->create([
            'kode' => 'beta',
            'nama_aplikasi' => 'SILACAK BETA',
            'nama_perusahaan' => 'CV. PROYEK BETA',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
        ]);
        ProyekAktif::lupakanCache();

        $this->superadmin = $this->user('super', null);
        $this->adminA = $this->user('admin_alfa', $this->proyekA->id);
        $this->adminB = $this->user('admin_beta', $this->proyekB->id);

        // Proyek A: 10 pcs sudah disortir semua. Proyek B: 8 pcs belum disortir.
        $this->orderA = $this->buatOrder($this->proyekA, 'SMK ALFA', 'Kota Alfa', ['TAS ALFA', 'Kategori Alfa', 10, 10]);
        $this->orderB = $this->buatOrder($this->proyekB, 'SMK BETA', 'Kota Beta', ['SEPATU BETA - UK. 40', 'Kategori Beta', 8, 0]);
    }

    public function test_laporan_sorting_hanya_berisi_sekolah_kategori_dan_kota_proyek_aktif(): void
    {
        $this->actingAs($this->adminA)->get(route('laporan_sorting.sekolah'))->assertOk()
            ->assertSee('SMK ALFA')
            ->assertSee('Menampilkan 1 dari 1 sekolah')
            ->assertSee('Kota Alfa')
            ->assertSee('Kategori Alfa')
            ->assertDontSee('SMK BETA')
            ->assertDontSee('Kota Beta')
            ->assertDontSee('Kategori Beta');

        $this->actingAs($this->adminA)->get(route('laporan_sorting.kategori'))->assertOk()
            ->assertSee('Kategori Alfa')
            ->assertDontSee('Kategori Beta')
            ->assertDontSee('Kota Beta');

        $this->actingAs($this->adminB)->get(route('laporan_sorting.sekolah'))->assertOk()
            ->assertSee('SMK BETA')
            ->assertDontSee('SMK ALFA');
    }

    public function test_laporan_sorting_di_mode_semua_proyek_minta_pilih_proyek_dulu(): void
    {
        $this->actingAs($this->superadmin);
        $this->assertTrue(ProyekAktif::modeSemuaProyek());

        foreach (['laporan_sorting.sekolah', 'laporan_sorting.kategori'] as $route) {
            $this->get(route($route))->assertRedirect(route('dashboard'));
        }

        ProyekAktif::pilih($this->proyekB->id);
        $this->get(route('laporan_sorting.sekolah'))->assertOk()
            ->assertSee('SMK BETA')
            ->assertDontSee('SMK ALFA');
    }

    public function test_dashboard_progres_sorting_mengikuti_proyek_aktif(): void
    {
        $dashboard = $this->actingAs($this->adminA)->get(route('dashboard'))->assertOk();

        $progres = $dashboard->viewData('progresSorting');
        $this->assertSame([10, 10, 0], [$progres['order'], $progres['sudah'], $progres['sisa']]);
        $this->assertSame(['lengkap' => 1, 'semua' => 1], $progres['sekolah']);
        $dashboard->assertSee('href="' . route('laporan_sorting.kategori') . '"', false)
            ->assertSee('href="' . route('laporan_sorting.sekolah') . '"', false)
            ->assertDontSee('Ringkasan per Proyek');
    }

    public function test_dashboard_semua_proyek_total_dan_progres_sorting_per_proyek_tanpa_tautan_laporan(): void
    {
        $dashboard = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk();

        // Panel = total semua proyek, sama seperti kartu status di atasnya.
        $progres = $dashboard->viewData('progresSorting');
        $this->assertSame([18, 10, 8], [$progres['order'], $progres['sudah'], $progres['sisa']]);
        $this->assertSame(['lengkap' => 1, 'semua' => 2], $progres['sekolah']);
        $dashboard->assertSee('semua sekolah di semua proyek')
            ->assertSee('Ringkasan per Proyek')
            ->assertSee('Tersortir')
            // Laporan Sorting milik satu proyek, jadi tautannya disembunyikan di mode ini.
            ->assertDontSee('href="' . route('laporan_sorting.kategori') . '"', false)
            ->assertDontSee('href="' . route('laporan_sorting.sekolah') . '"', false);

        $perProyek = $dashboard->viewData('ringkasanProyek')->keyBy(fn ($baris) => $baris['proyek']->kode);
        $this->assertSame([10, 10, 0], [$perProyek['alfa']['sorting']['order'], $perProyek['alfa']['sorting']['sudah'], $perProyek['alfa']['sorting']['sisa']]);
        $this->assertSame([8, 0, 8], [$perProyek['beta']['sorting']['order'], $perProyek['beta']['sorting']['sudah'], $perProyek['beta']['sorting']['sisa']]);
        $this->assertSame(['lengkap' => 0, 'semua' => 1], $perProyek['beta']['sorting']['sekolah']);
    }

    public function test_cetak_bast_order_proyek_lain_tidak_ditemukan(): void
    {
        $this->actingAs($this->adminA)->get(route('customer_orders.print_bast', $this->orderB['order_id']))->assertNotFound();

        $response = $this->actingAs($this->adminB)->get(route('customer_orders.print_bast', $this->orderB['order_id']));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_cetak_bast_memakai_kop_dan_rincian_proyek_order(): void
    {
        $this->actingAs($this->adminB);
        $html = $this->renderBast($this->orderB);

        $this->assertStringContainsString('CV. PROYEK BETA', $html);
        $this->assertStringNotContainsString('PT. PROYEK ALFA', $html);
        $this->assertStringContainsString('<td class="item-name">Kategori Beta</td>', $html);
        $this->assertStringContainsString('Jumlah seluruh barang: 8 pcs', $html);

        $this->actingAs($this->adminA);
        $this->assertStringContainsString('PT. PROYEK ALFA', $this->renderBast($this->orderA));
    }

    public function test_cetak_bast_di_mode_semua_proyek_minta_pilih_proyek_dulu(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('customer_orders.print_bast', $this->orderA['order_id']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_filter_kategori_barang_hanya_kategori_proyek_aktif(): void
    {
        $halaman = $this->actingAs($this->adminA)->get(route('barangs.index'))->assertOk();
        $halaman->assertSee('Kategori Alfa')->assertDontSee('Kategori Beta');
        // Proyek A juga punya kategori bawaan dari migrasi lama; semuanya harus milik proyek A.
        $kategoriIds = $halaman->viewData('kategoriBarangs')->pluck('id');
        $this->assertContains($this->kategoriIds['Kategori Alfa'], $kategoriIds->all());
        $this->assertSame([$this->proyekA->id], DB::table('kategori_barangs')->whereIn('id', $kategoriIds)->distinct()->pluck('proyek_id')->map(fn ($id) => (int) $id)->all());

        // Id kategori proyek lain di URL tidak membuka barang proyek itu.
        $this->actingAs($this->adminA)
            ->get(route('barangs.index', ['kategori_barang_id' => $this->kategoriIds['Kategori Beta']]))
            ->assertOk()
            ->assertDontSee('SEPATU BETA');
        $this->actingAs($this->adminA)
            ->get(route('barangs.index', ['kategori_barang_id' => $this->kategoriIds['Kategori Alfa']]))
            ->assertOk()
            ->assertSee('TAS ALFA');
    }

    // ---------------------------------------------------------------------

    private function renderBast(array $order): string
    {
        $co = \App\Models\CustomerOrder::with(['customer', 'barangs'])->findOrFail($order['order_id']);
        $sj = new SuratJalanCustomer();
        $sj->setRelation('customer', $co->customer);
        $sj->setRelation('customerOrder', $co);

        return view('outbound.surat_jalan_customers.cetak_berita_acara', ['sj' => $sj])->render();
    }

    private function user(string $nama, ?int $proyekId): User
    {
        $user = User::forceCreate([
            'name' => $nama,
            'username' => $nama,
            'email' => $nama . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
            'proyek_id' => $proyekId,
        ]);
        $user->assignRole('superadmin');

        return $user;
    }

    /** @param  array{0: string, 1: string, 2: int, 3: int}  $barang  [nama barang, kategori, qty order, qty sorting] */
    private function buatOrder(Proyek $proyek, string $sekolah, string $kota, array $barang): array
    {
        [$namaBarang, $kategori, $qtyOrder, $qtySorting] = $barang;
        $waktu = ['created_at' => now(), 'updated_at' => now()];

        $kotaId = DB::table('kotas')->insertGetId(['nama_kota' => $kota] + $waktu);
        $customerId = DB::table('customers')->insertGetId(['proyek_id' => $proyek->id, 'nama_customer' => $sekolah, 'kota_id' => $kotaId] + $waktu);
        $this->kategoriIds[$kategori] = DB::table('kategori_barangs')->insertGetId(['proyek_id' => $proyek->id, 'nama_kategori_barang' => $kategori] + $waktu);
        $barangId = DB::table('barangs')->insertGetId([
            'proyek_id' => $proyek->id,
            'kode_barang' => 'BRG-' . (++$this->urut),
            'nama_barang' => $namaBarang,
            'kategori_barang_id' => $this->kategoriIds[$kategori],
            'satuan' => 'pcs',
        ] + $waktu);
        $orderId = DB::table('customer_orders')->insertGetId([
            'proyek_id' => $proyek->id,
            'nomor' => 'CO-0001',
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $sekolah,
            'jumlah_qty' => $qtyOrder,
            'is_verified' => 1,
        ] + $waktu);
        DB::table('customer_order_barangs')->insert([
            'customer_order_id' => $orderId, 'barang_id' => $barangId, 'qty' => $qtyOrder, 'satuan' => 'pcs',
        ] + $waktu);

        if ($qtySorting > 0) {
            $pengeluaranId = DB::table('pengeluarans')->insertGetId([
                'proyek_id' => $proyek->id,
                'nomor' => 'OUT-' . (++$this->urut),
                'customer_order_id' => $orderId,
                'customer_id' => $customerId,
                'nama_customer' => $sekolah,
                'tanggal' => '2026-09-10',
                'is_verified' => 1,
                'jumlah_koli' => 1,
            ] + $waktu);
            DB::table('pengeluaran_barangs')->insert([
                'pengeluaran_id' => $pengeluaranId, 'barang_id' => $barangId, 'qty' => $qtySorting, 'satuan' => 'pcs',
            ] + $waktu);
        }

        return ['order_id' => $orderId, 'customer_id' => $customerId];
    }
}
