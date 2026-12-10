<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Dashboard superadmin di mode Semua Proyek: hanya kartu per proyek, kepala kartu berwarna
 * sesuai tahap proyek (Berjalan, Belum jalan, Selesai, Arsip).
 */
class DashboardKartuProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $alfa;

    private Proyek $beta;

    private Proyek $gamma;

    private Proyek $delta;

    private User $superadmin;

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');

        // Migrasi sudah membuat proyek pertama.
        $this->alfa = Proyek::query()->orderBy('id')->firstOrFail();
        $this->alfa->update([
            'kode' => 'alfa',
            'nama_aplikasi' => 'SILACAK ALFA',
            'nama_perusahaan' => 'PT. ALFA',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-01-01',
        ]);
        $this->beta = $this->proyek('beta', 'SILACAK BETA', 'aktif', '2026-07-01');
        $this->gamma = $this->proyek('gamma', 'SILACAK GAMMA', 'selesai', '2025-01-01');
        $this->delta = $this->proyek('delta', 'SILACAK DELTA', 'arsip', '2025-01-01');
        ProyekAktif::lupakanCache();

        $this->superadmin = $this->user('super', null);

        // Alfa sudah mulai sortir, Beta order masuk tapi belum disortir, Delta kosong.
        $this->buatOrder($this->alfa, 10, 4);
        $this->buatOrder($this->beta, 8, 0);
        $this->buatOrder($this->gamma, 5, 5);
    }

    public function test_superadmin_semua_proyek_hanya_melihat_kartu_proyek(): void
    {
        $response = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk();

        $this->assertTrue(ProyekAktif::modeSemuaProyek());
        $kartu = $response->viewData('kartuProyek');
        $this->assertSame(
            ['alfa' => 'berjalan', 'beta' => 'belum_jalan', 'gamma' => 'selesai', 'delta' => 'arsip'],
            $kartu->mapWithKeys(fn ($baris) => [$baris['proyek']->kode => $baris['status']])->all()
        );
        $this->assertSame([10, 4], [$kartu[0]['sorting']['order'], $kartu[0]['sorting']['sudah']]);

        $response->assertViewMissing('progresSorting')
            ->assertViewMissing('ringkasan')
            ->assertSee('class="kp-grid"', false)
            ->assertSee('Tambah proyek')
            ->assertSee('Berjalan <b>1</b>', false)
            ->assertSee('Belum jalan <b>1</b>', false)
            ->assertSee('Selesai <b>1</b>', false)
            ->assertSee('Arsip <b>1</b>', false)
            ->assertSee('Order 1 sekolah sudah masuk, sortir belum mulai')
            ->assertSee('Proyek ini diarsipkan tanpa data order.')
            ->assertSee('40,0%')
            // Kartu status total, Progres Sorting, dan tabel lama tidak tampil lagi di mode ini.
            ->assertDontSee('class="kartu-status', false)
            ->assertDontSee('panel-progres', false)
            ->assertDontSee('Ringkasan per Proyek');
    }

    public function test_tombol_masuk_dan_edit_per_proyek(): void
    {
        $this->user('admin_beta', $this->beta->id);

        $response = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('action="' . route('proyek.pilih') . '"', false)
            ->assertSee('name="proyek_id" value="' . $this->beta->id . '"', false)
            ->assertSee('href="' . route('proyek.edit', $this->beta) . '"', false)
            ->assertSee('href="' . route('proyek.create') . '"', false)
            ->assertSee('Mulai 1 Jul 2026');

        $beta = $response->viewData('kartuProyek')->firstWhere(fn ($baris) => $baris['proyek']->is($this->beta));
        $this->assertSame(1, $beta['proyek']->users_count);

        $this->post(route('proyek.pilih'), ['proyek_id' => $this->beta->id])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas(ProyekAktif::SESSION_KEY, $this->beta->id);
    }

    public function test_belum_jalan_bila_tanggal_mulai_belum_tiba_walau_sudah_ada_sortir(): void
    {
        $this->alfa->update(['tanggal_mulai' => '2099-01-15']);

        $response = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('Dimulai 15 Jan 2099');

        $alfa = $response->viewData('kartuProyek')->firstWhere(fn ($baris) => $baris['proyek']->is($this->alfa));
        $this->assertSame('belum_jalan', $alfa['status']);
    }

    public function test_status_kartu_dan_inisial_proyek(): void
    {
        $proyek = fn (string $status, string $mulai) => new Proyek(['kode' => 'x', 'status' => $status, 'tanggal_mulai' => $mulai]);

        $this->assertSame('berjalan', $proyek('aktif', '2026-01-01')->statusKartu(1));
        $this->assertSame('belum_jalan', $proyek('aktif', '2026-01-01')->statusKartu(0));
        $this->assertSame('belum_jalan', $proyek('aktif', '2099-01-01')->statusKartu(5));
        $this->assertSame('selesai', $proyek('selesai', '2026-01-01')->statusKartu(0));
        $this->assertSame('arsip', $proyek('arsip', '2099-01-01')->statusKartu(5));

        $this->assertSame('SRG', (new Proyek(['kode' => 'srg']))->inisial());
        $this->assertSame('KUBAR', (new Proyek(['kode' => 'kubar']))->inisial());
        $this->assertSame('INT', (new Proyek(['kode' => 'intergate']))->inisial());
    }

    public function test_logo_tampil_bila_ada_dan_kode_bila_tidak(): void
    {
        // Nama file tanpa folder = gambar di public/.
        $this->alfa->update(['logo_path' => 'logo.png']);

        $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('src="' . asset('logo.png') . '" alt="Logo SILACAK ALFA"', false)
            ->assertDontSee('aria-hidden="true">ALFA</span>', false)
            ->assertSee('class="kp-inisial panjang-4" aria-hidden="true">BETA</span>', false)
            ->assertSee('class="kp-inisial panjang-5" aria-hidden="true">GAMMA</span>', false);
    }

    public function test_tanda_nama_sama_dengan_proyek_lain(): void
    {
        $this->alfa->update(['nama_aplikasi' => 'Samatech Raya Group']);
        $this->beta->update(['nama_aplikasi' => 'samatech raya group ']);

        $kartu = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('Nama sama dengan proyek beta')
            ->assertSee('Nama sama dengan proyek alfa')
            ->viewData('kartuProyek')
            ->mapWithKeys(fn ($baris) => [$baris['proyek']->kode => $baris['namaSama']]);

        $this->assertSame([], $kartu['gamma']);
    }

    public function test_pita_saran_tandai_selesai_dan_lewat_tanggal_selesai(): void
    {
        // Semua sekolah Epsilon sudah diterima: proyek masih Aktif, jadi disarankan ditandai Selesai.
        $epsilon = $this->proyek('epsilon', 'SILACAK EPSILON', 'aktif', '2026-01-01');
        $this->buatOrder($epsilon, 6, 6, diterima: true);
        // Alfa sudah lewat tanggal selesai tapi masih Aktif; Gamma juga lewat tapi sudah Selesai.
        $this->alfa->update(['tanggal_mulai' => '2020-07-01', 'tanggal_selesai' => '2020-08-01']);
        $this->gamma->update(['tanggal_selesai' => '2020-08-01']);

        $kartu = $this->actingAs($this->superadmin)->get(route('dashboard'))->assertOk()
            ->assertSee('Semua sekolah sudah Selesai. Tandai proyek Selesai?')
            ->assertSee('Sudah lewat tanggal selesai 1 Agu 2020, status masih Aktif.')
            ->viewData('kartuProyek')
            ->mapWithKeys(fn ($baris) => [$baris['proyek']->kode => array_column($baris['pita'], 'jenis')]);

        $this->assertSame(['selesai'], $kartu['epsilon']);
        $this->assertSame([], $kartu['beta']);
        $this->assertSame(['lewat'], $kartu['alfa']);
        $this->assertSame([], $kartu['gamma']);
    }

    public function test_setelah_pilih_proyek_dan_admin_proyek_melihat_dashboard_biasa(): void
    {
        $this->actingAs($this->superadmin);
        ProyekAktif::pilih($this->beta->id);
        $response = $this->get(route('dashboard'))->assertOk()
            ->assertSee('panel-progres', false)
            ->assertDontSee('class="kp-grid"', false);
        $this->assertNull($response->viewData('kartuProyek'));

        $admin = $this->user('admin_alfa', $this->alfa->id);
        $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('class="kartu-status', false)
            ->assertDontSee('class="kp-grid"', false);
        $this->assertNull($response->viewData('kartuProyek'));
    }

    private function proyek(string $kode, string $nama, string $status, string $mulai): Proyek
    {
        return Proyek::query()->create([
            'kode' => $kode,
            'nama_aplikasi' => $nama,
            'nama_perusahaan' => 'PT. ' . strtoupper($kode),
            'status' => $status,
            'tanggal_mulai' => $mulai,
        ]);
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

    /** Satu order sekolah satu barang; bila diterima, sortirannya masuk surat jalan yang sudah diterima. */
    private function buatOrder(Proyek $proyek, int $qtyOrder, int $qtySortir, bool $diterima = false): int
    {
        $n = ++$this->urut;
        $waktu = ['created_at' => now(), 'updated_at' => now()];

        $customerId = DB::table('customers')->insertGetId(['proyek_id' => $proyek->id, 'nama_customer' => 'Sekolah ' . $n] + $waktu);
        $kategoriId = DB::table('kategori_barangs')->insertGetId(['proyek_id' => $proyek->id, 'nama_kategori_barang' => 'Kategori Uji ' . $n] + $waktu);
        $barangId = DB::table('barangs')->insertGetId([
            'proyek_id' => $proyek->id,
            'kode_barang' => 'BRG-' . $n,
            'nama_barang' => 'Barang ' . $n,
            'kategori_barang_id' => $kategoriId,
            'satuan' => 'pcs',
        ] + $waktu);
        $orderId = DB::table('customer_orders')->insertGetId([
            'proyek_id' => $proyek->id,
            'nomor' => 'CO-' . $n,
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => 'Sekolah ' . $n,
            'jumlah_qty' => $qtyOrder,
            'jumlah_siswa' => 3,
            'is_verified' => 1,
        ] + $waktu);
        DB::table('customer_order_barangs')->insert([
            'customer_order_id' => $orderId, 'barang_id' => $barangId, 'qty' => $qtyOrder, 'satuan' => 'pcs',
        ] + $waktu);

        if ($qtySortir > 0) {
            $pengeluaranId = DB::table('pengeluarans')->insertGetId([
                'proyek_id' => $proyek->id,
                'nomor' => 'OUT-' . $n,
                'customer_order_id' => $orderId,
                'customer_id' => $customerId,
                'nama_customer' => 'Sekolah ' . $n,
                'tanggal' => '2026-09-10',
                'is_verified' => 1,
                'jumlah_koli' => 1,
            ] + $waktu);
            DB::table('pengeluaran_barangs')->insert([
                'pengeluaran_id' => $pengeluaranId, 'barang_id' => $barangId, 'qty' => $qtySortir, 'satuan' => 'pcs',
            ] + $waktu);

            if ($diterima) {
                $suratJalanId = DB::table('surat_jalan_customers')->insertGetId([
                    'proyek_id' => $proyek->id,
                    'nomor_surat_jalan' => 'SJ-' . $n,
                    'tanggal' => '2026-09-12',
                    'customer_order_id' => $orderId,
                    'customer_id' => $customerId,
                    'is_verifikasi' => 1,
                    'is_terima' => 1,
                ] + $waktu);
                DB::table('surat_jalan_customer_pengeluaran')->insert([
                    'surat_jalan_customer_id' => $suratJalanId, 'pengeluaran_id' => $pengeluaranId,
                ] + $waktu);
                DB::table('customer_orders')->where('id', $orderId)->update(['diterima_at' => '2026-09-13 10:00:00']);
            }
        }

        return $orderId;
    }
}
