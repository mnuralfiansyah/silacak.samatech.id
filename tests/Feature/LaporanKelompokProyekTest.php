<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\User;
use App\Services\LaporanSortingService;
use App\Support\KelompokBarang;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Kelompok barang di Laporan Sorting dan Laporan Progres mengikuti kategori proyeknya:
 * proyek seragam (srg) tetap memakai paket BAST, proyek meja-kursi (kubar) hanya melihat
 * kategorinya sendiri, tanpa kelompok Seragam, Tas, Sepatu, atau Alat Tulis yang kosong.
 */
class LaporanKelompokProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $srg;

    private Proyek $kubar;

    private User $adminSrg;

    private User $adminKubar;

    private array $kategoriIds = [];

    private array $barangIds = [];

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->srg = Proyek::query()->orderBy('id')->firstOrFail();
        $this->srg->update(['kode' => 'srg']);
        $this->kubar = Proyek::query()->create(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar', 'status' => 'aktif', 'tanggal_mulai' => '2026-12-07']);
        ProyekAktif::lupakanCache();

        Role::findOrCreate('superadmin', 'web');
        $this->adminSrg = $this->user('admin_srg', $this->srg->id);
        $this->adminKubar = $this->user('admin_kubar', $this->kubar->id);
    }

    // ---------------------------------------------------------------------
    // Aturan kelompok
    // ---------------------------------------------------------------------

    public function test_proyek_seragam_tetap_memakai_paket_bast_seperti_biasa(): void
    {
        // Kategori srg sekarang.
        $kelompok = LaporanSortingService::kelompokDari(['Alat Tulis Sekolah', 'Baju', 'Celana', 'Rok', 'Sepatu', 'Tas', null]);
        $this->assertTrue($kelompok->seragam());
        $this->assertSame(['seragam', 'tas', 'sepatu', 'alat_tulis'], array_keys($kelompok->daftar()));
        $this->assertSame('Seragam & Atribut', $kelompok->daftar()['seragam']['judul']);
        // Kategori lain dan tanpa kategori tetap masuk Seragam & Atribut.
        $this->assertSame('seragam', $kelompok->kunci('Kategori Baru'));
        $this->assertSame('seragam', $kelompok->kunci(null));
        $this->assertSame(['seragam', 'tas', 'sepatu', 'alat_tulis'], array_keys($kelompok->daftar()));

        // Paket yang belum dipesan tetap tampil di proyek seragam.
        $this->assertSame(['seragam', 'tas', 'sepatu', 'alat_tulis'], array_keys(LaporanSortingService::kelompokDari(['Baju Seragam'])->daftar()));
    }

    public function test_proyek_lain_hanya_melihat_kategorinya_sendiri(): void
    {
        $kelompok = LaporanSortingService::kelompokDari(['PAKET MEJA KURSI', null]);
        $this->assertFalse($kelompok->seragam());
        $this->assertSame([
            'k_paket_meja_kursi' => ['judul' => 'PAKET MEJA KURSI', 'ikon' => 'fas fa-chair', 'sendiri' => true],
            'k_tanpa_kategori' => ['judul' => 'Tanpa Kategori', 'ikon' => 'fas fa-question-circle', 'sendiri' => true],
        ], $kelompok->daftar());

        // Kategori yang dikenal tetap masuk kelompoknya; urut: kelompok tetap, abjad, Tanpa Kategori terakhir.
        $campur = LaporanSortingService::kelompokDari([null, 'PAKET MEJA KURSI', 'Tas', 'Buku Paket']);
        $this->assertSame(['tas', 'k_buku_paket', 'k_paket_meja_kursi', 'k_tanpa_kategori'], array_keys($campur->daftar()));
        $this->assertSame('k_paket_meja_kursi', $campur->kunci(' paket meja kursi '));

        // Kategori yang baru ditemui (misalnya hanya ada di sorting) ditambahkan.
        $this->assertSame('k_lemari', $kelompok->kunci('Lemari'));
        $this->assertSame(['k_lemari', 'k_paket_meja_kursi', 'k_tanpa_kategori'], array_keys($kelompok->daftar()));

        // Nama berbeda yang kuncinya sama tidak digabung.
        $mirip = LaporanSortingService::kelompokDari(['Meja Kursi', 'Meja-Kursi']);
        $this->assertCount(2, $mirip->daftar());
        $this->assertNotSame($mirip->kunci('Meja Kursi'), $mirip->kunci('Meja-Kursi'));
    }

    public function test_kategori_pakaian_dikenali_dari_kata_di_namanya(): void
    {
        foreach (['Baju', 'BAJU SERAGAM', 'Celana Olahraga', 'Rok', 'Topi', 'KAOS KAKI', 'Bet Sekolah', 'Ikat Pinggang', 'Jilbab', 'Gamis'] as $nama) {
            $this->assertTrue(KelompokBarang::pakaian($nama), $nama);
        }
        foreach (['PAKET MEJA KURSI', 'Tas', 'Sepatu', 'Alat Tulis Sekolah', 'Jasa Pengiriman', 'Brokoli', KelompokBarang::TANPA_KATEGORI] as $nama) {
            $this->assertFalse(KelompokBarang::pakaian($nama), $nama);
        }
    }

    // ---------------------------------------------------------------------
    // Laporan Sorting
    // ---------------------------------------------------------------------

    public function test_kategori_barang_kubar_tanpa_kelompok_tas_sepatu_dan_srg_tetap(): void
    {
        $this->dataDuaProyek();

        $kubar = $this->halaman($this->adminKubar, 'laporan_sorting.kategori');
        $html = $kubar->getContent();
        $this->assertSame(['k_paket_meja_kursi', 'k_tanpa_kategori'], array_keys($kubar->viewData('daftarPaket')));
        $this->assertSame(['order' => 80, 'sudah' => 10, 'sisa' => 70], $kubar->viewData('total'));
        foreach (['seragam', 'tas', 'sepatu', 'alat_tulis'] as $paket) {
            $this->assertStringNotContainsString('data-paket="' . $paket . '"', $html);
            $this->assertStringNotContainsString('data-baris-paket="' . $paket . '"', $html);
        }
        $this->assertStringNotContainsString('Seragam &amp; Atribut', $html);
        $this->assertStringNotContainsString('BAJU', $html, 'Data srg tidak ikut.');

        $kartu = $this->kartuPaket($kubar, 'k_paket_meja_kursi');
        $this->assertStringContainsString('class="kartu-status warna-paket-k_paket_meja_kursi"', $kartu);
        $this->assertStringContainsString('<i class="fas fa-chair"></i>', $kartu);
        $this->assertMatchesRegularExpression('~<span class="angka">10</span>.*<span class="judul">PAKET MEJA KURSI</span>\s*<span class="jumlah-sekolah">disortir dari 30 pcs</span>~s', $kartu);
        $this->assertStringContainsString('href="' . e(route('laporan_sorting.sekolah', ['barang' => 'paket:k_paket_meja_kursi'])) . '"', $kartu);
        $this->assertMatchesRegularExpression('~\.warna-paket-k_paket_meja_kursi \{ --warna-1: #[0-9a-f]{6}; --warna-2: #[0-9a-f]{6}; \}~', $html);
        $this->assertStringContainsString('<span class="judul">Tanpa Kategori</span>', $this->kartuPaket($kubar, 'k_tanpa_kategori'));

        // Baris kelompok tanpa baris kategori yang sama namanya.
        $this->assertSame(['30', '10', '20', '33,3%'], $this->angkaBaris($this->barisPaket($kubar, 'k_paket_meja_kursi')));
        $this->assertSame(['50', '0', '50', '0%'], $this->angkaBaris($this->barisPaket($kubar, 'k_tanpa_kategori')));
        $this->assertStringNotContainsString('<tr data-kategori=', $html);

        // srg: format paket BAST tetap, tanpa data kubar.
        $srg = $this->halaman($this->adminSrg, 'laporan_sorting.kategori');
        $this->assertSame(['seragam', 'tas', 'sepatu', 'alat_tulis'], array_keys($srg->viewData('daftarPaket')));
        $this->assertSame(['order' => 13, 'sudah' => 5, 'sisa' => 8], $srg->viewData('total'));
        $this->assertStringContainsString('<span class="jumlah-sekolah">tidak dipesan</span>', $this->kartuPaket($srg, 'alat_tulis'));
        $srg->assertSee('Seragam &amp; Atribut', false)->assertDontSee('PAKET MEJA KURSI')->assertDontSee('k_tanpa_kategori');
        $this->assertStringContainsString('<tr data-kategori="Baju">', $srg->getContent());
    }

    public function test_halaman_sekolah_kubar_kolom_dan_filter_per_kategorinya(): void
    {
        $this->dataDuaProyek();

        $kubar = $this->halaman($this->adminKubar, 'laporan_sorting.sekolah');
        $html = $kubar->getContent();
        $this->assertMatchesRegularExpression('~<th class=""><i class="fas fa-chair mr-1"></i>PAKET MEJA KURSI</th>\s*<th class=""><i class="fas fa-question-circle mr-1"></i>Tanpa Kategori</th>\s*<th>Total</th>~', $html);
        $this->assertStringNotContainsString('Seragam &amp; Atribut', $html);
        $this->assertStringContainsString('<optgroup label="Kelompok">', $html);
        $this->assertStringContainsString('<option value="paket:k_paket_meja_kursi" >PAKET MEJA KURSI</option>', $html);
        // Kategori yang sama dengan kelompoknya tidak diulang di pilihan.
        $this->assertStringNotContainsString('Kategori · PAKET MEJA KURSI', $html);
        $this->assertStringContainsString('<b>10</b> / 30', $this->sel($kubar, 'SD NEGERI 1', 'k_paket_meja_kursi'));
        $this->assertStringContainsString('Tidak memesan', $this->sel($kubar, 'SD NEGERI 2', 'k_paket_meja_kursi'));
        $this->assertMatchesRegularExpression('~<tfoot>.*data-kolom="k_paket_meja_kursi">10 / 30<div class="small">sisa 20</div>.*data-kolom="k_tanpa_kategori">0 / 50<div class="small">sisa 50</div>~s', $html);

        // Tautan dari kartu kelompok: filter kelompok dan status.
        $sebagian = $this->halaman($this->adminKubar, 'laporan_sorting.sekolah', ['barang' => 'paket:k_paket_meja_kursi', 'status' => 'sebagian']);
        $this->assertSame('paket:k_paket_meja_kursi', $sebagian->viewData('barang'));
        $this->assertSame(['SD NEGERI 1'], $sebagian->viewData('baris')->pluck('sekolah')->all());
        $this->assertSame(['SD NEGERI 2'], $this->halaman($this->adminKubar, 'laporan_sorting.sekolah', ['barang' => 'paket:k_paket_meja_kursi', 'status' => 'tidak'])->viewData('baris')->pluck('sekolah')->all());

        // Paket srg tidak dikenal di kubar, dan sebaliknya.
        $this->assertSame('', $this->halaman($this->adminKubar, 'laporan_sorting.sekolah', ['barang' => 'paket:sepatu'])->viewData('barang'));
        $this->assertSame('', $this->halaman($this->adminSrg, 'laporan_sorting.sekolah', ['barang' => 'paket:k_paket_meja_kursi'])->viewData('barang'));
        $this->assertStringContainsString('<optgroup label="Paket">', $this->halaman($this->adminSrg, 'laporan_sorting.sekolah')->getContent());
    }

    // ---------------------------------------------------------------------
    // Laporan Progres
    // ---------------------------------------------------------------------

    public function test_laporan_progres_kubar_tanpa_kolom_seragam_aksesoris_tas_sepatu(): void
    {
        $this->dataDuaProyek();

        $kubar = $this->halaman($this->adminKubar, 'laporan_progres.index');
        $this->assertSame(['k_paket_meja_kursi' => 'PAKET MEJA KURSI', 'k_tanpa_kategori' => 'Tanpa Kategori', 'total' => 'Total'], $kubar->viewData('daftarKelompok'));
        $kubar->assertSeeInOrder(['Nama Sekolah', 'PAKET MEJA KURSI', 'Tanpa Kategori', 'Total'])
            ->assertDontSee('Aksesoris')
            ->assertDontSee('>Seragam<', false);
        $sd1 = $kubar->viewData('baris')->firstWhere('sekolah', 'SD NEGERI 1');
        $this->assertSame(
            ['k_paket_meja_kursi' => [30, 10, 'kuning'], 'k_tanpa_kategori' => [30, 0, 'merah'], 'total' => [60, 10, 'kuning']],
            array_map(fn (array $k) => [$k['order'], $k['sorting'], $k['warna']], $sd1['kelompok'])
        );

        // Filter warna per kelompok kubar; kelompok srg diabaikan.
        $kuning = $this->halaman($this->adminKubar, 'laporan_progres.index', ['warna' => ['k_paket_meja_kursi' => 'kuning']]);
        $this->assertSame(['SD NEGERI 1'], $kuning->viewData('baris')->pluck('sekolah')->all());
        // SD NEGERI 2 tidak memesan meja: putih, seperti kelompok yang tidak dipesan di srg.
        $this->assertSame(['semua' => 2, 'merah' => 0, 'kuning' => 1, 'putih' => 1], $kuning->viewData('jumlahWarna')['k_paket_meja_kursi']);
        $this->assertSame([], $this->halaman($this->adminKubar, 'laporan_progres.index', ['warna' => ['seragam' => 'merah']])->viewData('filterWarna'));

        // srg tetap Seragam, Aksesoris, Tas, Sepatu, Total.
        $srg = $this->halaman($this->adminSrg, 'laporan_progres.index');
        $this->assertSame(['seragam', 'aksesoris', 'tas', 'sepatu', 'total'], array_keys($srg->viewData('daftarKelompok')));
        $srg->assertSeeInOrder(['Nama Sekolah', 'Seragam', 'Aksesoris', 'Tas', 'Sepatu', 'Total'])->assertDontSee('PAKET MEJA KURSI');
    }

    // ---------------------------------------------------------------------
    // Bantuan
    // ---------------------------------------------------------------------

    /**
     * srg  : SMKN 1 Baju 10 (sorting 5), Sepatu 3.
     * kubar: SD NEGERI 1 MEJA SISWA 30 (PAKET MEJA KURSI, sorting 10), KURSI SISWA 30 (tanpa kategori);
     *        SD NEGERI 2 KURSI SISWA 20 (tanpa kategori).
     */
    private function dataDuaProyek(): void
    {
        $smk = $this->buatOrder($this->srg->id, 'SMKN 1', ['Baju' => ['BAJU UK. 7' => 10], 'Sepatu' => ['SEPATU UK. 30' => 3]]);
        $this->sorting($this->srg->id, $smk, ['Baju' => ['BAJU UK. 7' => 5]]);

        $sd1 = $this->buatOrder($this->kubar->id, 'SD NEGERI 1', ['PAKET MEJA KURSI' => ['MEJA SISWA' => 30], '' => ['KURSI SISWA' => 30]]);
        $this->sorting($this->kubar->id, $sd1, ['PAKET MEJA KURSI' => ['MEJA SISWA' => 10]]);
        $this->buatOrder($this->kubar->id, 'SD NEGERI 2', ['' => ['KURSI SISWA' => 20]]);
    }

    private function halaman(User $user, string $route, array $query = []): TestResponse
    {
        ProyekAktif::lupakanCache();

        return $this->actingAs($user)->get(route($route, $query))->assertOk();
    }

    private function kartuPaket(TestResponse $halaman, string $paket): string
    {
        $this->assertSame(1, preg_match('~<(a|div)\b[^>]*data-paket="' . $paket . '">.*?</\1>\s*</div>~s', $halaman->getContent(), $kartu), $paket);

        return $kartu[0];
    }

    private function barisPaket(TestResponse $halaman, string $paket): string
    {
        $this->assertSame(1, preg_match('~<tr class="baris-paket[^"]*" data-baris-paket="' . $paket . '">(?:(?!</tr>).)*</tr>~s', $halaman->getContent(), $baris), $paket);

        return $baris[0];
    }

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

    private function sel(TestResponse $halaman, string $sekolah, string $kolom): string
    {
        $this->assertSame(1, preg_match('~<tr data-sekolah="' . preg_quote(e($sekolah), '~') . '">(?:(?!</tr>).)*</tr>~s', $halaman->getContent(), $baris), $sekolah);
        $this->assertSame(1, preg_match('~<td[^>]*data-kolom="' . preg_quote($kolom, '~') . '">(.*?)</td>~s', $baris[0], $sel), "{$sekolah} {$kolom}");

        return $sel[1];
    }

    private function user(string $nama, int $proyekId): User
    {
        $user = User::forceCreate(['name' => $nama, 'username' => $nama, 'email' => $nama . '@uji.test', 'password' => bcrypt('x'),
            'email_verified_at' => now(), 'proyek_id' => $proyekId]);
        $user->assignRole('superadmin');

        return $user;
    }

    /** @param  array<string, array<string, int>>  $isi  kategori ('' = tanpa kategori) => [nama barang => qty] */
    private function buatOrder(int $proyekId, string $namaSekolah, array $isi): array
    {
        $customerId = DB::table('customers')->insertGetId([
            'proyek_id' => $proyekId, 'nama_customer' => $namaSekolah, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $order = [
            'customer_id' => $customerId,
            'nama' => $namaSekolah,
            'order_id' => DB::table('customer_orders')->insertGetId([
                'proyek_id' => $proyekId,
                'nomor' => 'CO-UJI-' . (++$this->urut),
                'tanggal' => '2026-12-01',
                'customer_id' => $customerId,
                'nama_customer' => $namaSekolah,
                'jumlah_qty' => array_sum(array_map('array_sum', $isi)),
                'is_verified' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ];
        foreach ($isi as $kategori => $barang) {
            foreach ($barang as $nama => $qty) {
                DB::table('customer_order_barangs')->insert([
                    'customer_order_id' => $order['order_id'], 'barang_id' => $this->barang($proyekId, $kategori, $nama),
                    'qty' => $qty, 'satuan' => 'pcs', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        return $order;
    }

    /** @param  array<string, array<string, int>>  $isi */
    private function sorting(int $proyekId, array $order, array $isi): void
    {
        $pengeluaranId = DB::table('pengeluarans')->insertGetId([
            'proyek_id' => $proyekId,
            'nomor' => 'OUT-UJI-' . (++$this->urut),
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => '2026-12-05',
            'is_verified' => 1,
            'jumlah_koli' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ($isi as $kategori => $barang) {
            foreach ($barang as $nama => $qty) {
                DB::table('pengeluaran_barangs')->insert([
                    'pengeluaran_id' => $pengeluaranId, 'barang_id' => $this->barang($proyekId, $kategori, $nama),
                    'qty' => $qty, 'satuan' => 'pcs', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function barang(int $proyekId, string $kategori, string $nama): int
    {
        $kategoriId = $kategori === '' ? null : ($this->kategoriIds[$proyekId . '|' . $kategori] ??= DB::table('kategori_barangs')->insertGetId([
            'proyek_id' => $proyekId, 'nama_kategori_barang' => $kategori, 'created_at' => now(), 'updated_at' => now(),
        ]));

        return $this->barangIds[$proyekId . '|' . $nama] ??= DB::table('barangs')->insertGetId([
            'proyek_id' => $proyekId,
            'kode_barang' => 'BRG-' . (count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'kategori_barang_id' => $kategoriId,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
