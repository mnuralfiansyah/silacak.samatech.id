<?php

namespace Tests\Feature;

use App\Models\CustomerOrder;
use App\Models\Permission;
use App\Models\User;
use App\Services\RincianBastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Cetak BAST: rincian barang per kategori yang dipesan (dua kolom, satu lembar),
 * dicetak dari Surat Jalan maupun dari tombol Cetak BAST di Order Sekolah.
 */
class CetakBastTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private array $kategoriIds = [];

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
    }

    public function test_rincian_per_kategori_di_level_terkecil_urut_dan_dibagi_dua_kolom(): void
    {
        $order = $this->buatOrder('SMKN Uji', [
            ['SEPATU - UK. 38', 'Sepatu', 10],
            ['TAS SPUNBOND', 'Tas Spunbond', 12],
            ['ALAT TULIS SEKOLAH', 'Alat Tulis Sekolah', 12],
            ['TAS SEKOLAH', 'Tas Sekolah', 12],
            ['DASI SMA/SMK', 'Dasi', 12],
            ['BAJU OLAHRAGA - 2XL - SMKN UJI', 'Baju Olahraga', 5],
            ['BAJU OLAHRAGA - M - SMKN UJI', 'Baju Olahraga', 7],
            ['BAJU SERAGAM SMA - UK. L', 'Baju Seragam', 12],
            ['ROK SMA - UK. M', 'Rok', 0],
        ]);
        // Barang induk dengan varian: hanya qty variannya yang dihitung (5 + 7), bukan induknya (12).
        $induk = $this->barisOrder($order, $this->barang('CELANA SMA', 'Celana Seragam'), 12);
        $this->barisOrder($order, $this->barang('CELANA SMA', 'Celana Seragam'), 5, $induk);
        $this->barisOrder($order, $this->barang('CELANA SMA', 'Celana Seragam'), 7, $induk);
        // Baris order yang dihapus tidak ikut.
        $dihapus = $this->barisOrder($order, $this->barang('TOPI SMA/SMK', 'Topi'), 12);
        DB::table('customer_order_barangs')->where('id', $dihapus)->update(['deleted_at' => now()]);
        // Kategori yang sudah dihapus tetap terbaca namanya.
        DB::table('kategori_barangs')->where('id', $this->kategoriIds['Dasi'])->update(['deleted_at' => now()]);

        $rincian = app(RincianBastService::class)->dariOrder(CustomerOrder::findOrFail($order['order_id']));

        $this->assertSame(
            ['Baju Seragam', 'Celana Seragam', 'Baju Olahraga', 'Dasi', 'Tas Sekolah', 'Tas Spunbond', 'Sepatu', 'Alat Tulis Sekolah'],
            array_column($rincian['baris'], 'nama')
        );
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8], array_column($rincian['baris'], 'no'));
        $this->assertSame([12, 12, 12, 12, 12, 12, 10, 12], array_column($rincian['baris'], 'qty'));
        $this->assertSame([true, false, true, false, false, false, true, false], array_column($rincian['baris'], 'berukuran'));
        $this->assertSame(['Baju Seragam', 'Celana Seragam', 'Baju Olahraga', 'Dasi'], array_column($rincian['kiri'], 'nama'));
        $this->assertSame(['Tas Sekolah', 'Tas Spunbond', 'Sepatu', 'Alat Tulis Sekolah'], array_column($rincian['kanan'], 'nama'));
        $this->assertSame(94, $rincian['total']);
        $this->assertSame('pcs', $rincian['satuan_total']);
        $this->assertSame(8, $rincian['jumlah_baris']);
        $this->assertSame('kategori', $rincian['sebutan_baris']);
    }

    public function test_srg_urutan_tetap_tas_dan_alat_tulis_dipecah_per_barang(): void
    {
        $order = $this->buatOrder('SDN Uji', $this->barangSrg(), $this->proyek('srg'));

        $rincian = app(RincianBastService::class)->dariOrder($this->order($order));

        // Penggaris dan rautan tidak dipesan: barisnya tidak ada.
        $this->assertSame(
            ['Rok', 'Baju', 'Celana', 'Tas Ransel', 'Goodie Bag', 'Sepatu', 'Buku Tulis', 'Pensil 2B', 'Pulpen'],
            array_column($rincian['baris'], 'nama')
        );
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9], array_column($rincian['baris'], 'no'));
        $this->assertSame([4, 10, 6, 10, 10, 10, 10, 10, 8], array_column($rincian['baris'], 'qty'));
        $this->assertSame([true, true, true, false, false, true, false, false, false], array_column($rincian['baris'], 'berukuran'));
        $this->assertSame(['Rok', 'Baju', 'Celana', 'Tas Ransel', 'Goodie Bag'], array_column($rincian['kiri'], 'nama'));
        $this->assertSame(['Sepatu', 'Buku Tulis', 'Pensil 2B', 'Pulpen'], array_column($rincian['kanan'], 'nama'));
        $this->assertSame(78, $rincian['total']);
        $this->assertSame('', $rincian['satuan_total']);
        $this->assertSame(9, $rincian['jumlah_baris']);
        $this->assertSame('jenis barang', $rincian['sebutan_baris']);
        $this->assertTrue($rincian['periksa_status']);
    }

    public function test_srg_baris_yang_tidak_dipesan_hilang_dan_barang_lain_di_belakang(): void
    {
        $order = $this->buatOrder('SDN Uji', [
            ['TOPI SD', 'Topi', 3],
            ['SEPATU UK. 30', 'Sepatu', 5],
            ['TAS SEKOLAH', 'Tas', 5],
            ['TAS SPUNBOND', 'Tas', 2],
            ['SPIDOL', 'Alat Tulis Sekolah', 4],
            ['BAJU UK. 5', 'Baju', 5],
        ], $this->proyek('srg'));

        $rincian = app(RincianBastService::class)->dariOrder($this->order($order));

        // Tidak pesan rok, celana, goodie bag, buku, dst.: barisnya tidak ada. Barang yang tidak
        // dikenal tetap ikut, per kategori (urutan proyek lain), di belakang baris srg.
        $this->assertSame(['Baju', 'Tas Ransel', 'Sepatu', 'Topi', 'Tas', 'Alat Tulis Sekolah'], array_column($rincian['baris'], 'nama'));
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($rincian['baris'], 'no'));
        $this->assertSame([5, 5, 5, 3, 2, 4], array_column($rincian['baris'], 'qty'));
    }

    public function test_proyek_selain_srg_tetap_per_kategori(): void
    {
        foreach ([null, $this->proyek('kubar')] as $proyekId) {
            $order = $this->buatOrder('SDN Uji', $this->barangSrg(), $proyekId);

            $rincian = app(RincianBastService::class)->dariOrder($this->order($order));

            $this->assertSame(
                ['Rok', 'Baju', 'Celana', 'Tas', 'Sepatu', 'Alat Tulis Sekolah'],
                array_column($rincian['baris'], 'nama')
            );
            $this->assertSame([4, 10, 6, 20, 10, 28], array_column($rincian['baris'], 'qty'));
            $this->assertSame(78, $rincian['total']);
            $this->assertSame('pcs', $rincian['satuan_total']);
            $this->assertSame('kategori', $rincian['sebutan_baris']);
            $this->assertFalse($rincian['periksa_status']);
        }
    }

    public function test_blade_srg_baris_jumlah_tanpa_pcs_dan_hasil_pemeriksaan_hanya_status(): void
    {
        $order = $this->buatOrder('SDN Uji', $this->barangSrg(), $this->proyek('srg'));
        $co = $this->order($order);
        $sj = new \App\Models\SuratJalanCustomer();
        $sj->setRelation('customer', $co->customer);
        $sj->setRelation('customerOrder', $co);

        $html = view('outbound.surat_jalan_customers.cetak_berita_acara', ['sj' => $sj])->render();

        $this->assertMatchesRegularExpression('/Jumlah seluruh barang: 78\s*\(9 jenis barang\)/', $html);
        $this->assertStringNotContainsString('78 pcs', $html);
        $this->assertMatchesRegularExpression('/>4\.<\/td>\s*<td class="item-name">Tas Ransel<\/td>\s*<td class="center">10<\/td>/', $html);
        $this->assertMatchesRegularExpression('/>9\.<\/td>\s*<td class="item-name">Pulpen<\/td>\s*<td class="center">8<\/td>/', $html);
        // Hasil Pemeriksaan hanya Status (Baik / Rusak): tanpa kolom Jumlah dan Ukuran.
        $this->assertMatchesRegularExpression('/<th>Hasil Pemeriksaan<\/th>/', $html);
        $this->assertSame(2, substr_count($html, '>Status</th>'));
        $this->assertMatchesRegularExpression('/Rok<\/td>\s*<td class="center">4<\/td>\s*<td class="center cek">Baik \/ Rusak<\/td>\s*<td class="jarak">/', $html);
        $this->assertSame(9, substr_count($html, '>Baik / Rusak</td>'));
        $this->assertStringNotContainsString('Ukuran</th>', $html);
        $this->assertStringNotContainsString('Sesuai', $html);
        // Kolom kanan kosong di baris terakhir dan baris jumlah mengikuti jumlah kolom (4 per sisi).
        $this->assertStringContainsString('<td class="kosong" colspan="4"></td>', $html);
        $this->assertStringContainsString('<td colspan="9">', $html);
    }

    public function test_jumlah_kategori_ganjil_kolom_kiri_lebih_satu(): void
    {
        $order = $this->buatOrder('Ponpes Uji', [
            ['GAMIS LAKI2 UK. L', 'Gamis', 20],
            ['PECI UK. 7', 'Peci', 20],
            ['TAS SEKOLAH', 'Tas Sekolah', 20],
            ['TAS SPUNBOND', 'Tas Spunbond', 20],
            ['ALAT TULIS SEKOLAH', 'Alat Tulis Sekolah', 20],
        ]);

        $rincian = app(RincianBastService::class)->dariOrder(CustomerOrder::findOrFail($order['order_id']));

        $this->assertSame(['Gamis', 'Peci', 'Tas Sekolah'], array_column($rincian['kiri'], 'nama'));
        $this->assertSame(['Tas Spunbond', 'Alat Tulis Sekolah'], array_column($rincian['kanan'], 'nama'));
    }

    public function test_barang_berukuran_dikenali_dari_nama_atau_varian(): void
    {
        foreach (['BAJU SERAGAM MTS - UK. 3XL', 'SEPATU - UK. 38', 'PECI UK. 7', 'GAMIS LAKI2 UK. M', 'CELANA OLAHRAGA - 2XL - MAN 1', 'BAJU  OLAHRAGA - M - SD SKH NEGERI 1'] as $nama) {
            $this->assertTrue(RincianBastService::berukuran($nama), $nama);
        }
        foreach (['TAS SEKOLAH', 'DASI SMA/SMK', 'BET LOKASI MAN BARITO UTARA', 'KAOS KAKI SMP/MTS', 'JILBAB MTs', 'TOPI SMA/SMK'] as $nama) {
            $this->assertFalse(RincianBastService::berukuran($nama), $nama);
        }
        $this->assertTrue(RincianBastService::berukuran('KAOS', true));
    }

    public function test_blade_menampilkan_dua_kolom_tanpa_rincian_lama(): void
    {
        $order = $this->buatOrder('SMKN Uji', [
            ['BAJU SERAGAM SMA - UK. L', 'Baju Seragam', 1200],
            ['TAS SEKOLAH', 'Tas Sekolah', 1200],
            ['SEPATU - UK. 38', 'Sepatu', 34],
        ]);
        $co = CustomerOrder::with(['customer', 'barangs'])->findOrFail($order['order_id']);
        $sj = new \App\Models\SuratJalanCustomer();
        $sj->setRelation('customer', $co->customer);
        $sj->setRelation('customerOrder', $co);

        $html = view('outbound.surat_jalan_customers.cetak_berita_acara', ['sj' => $sj])->render();

        $this->assertStringContainsString('Jumlah seluruh barang: 2.434 pcs', $html);
        $this->assertStringContainsString('(3 kategori)', $html);
        $this->assertMatchesRegularExpression('/>1\.<\/td>\s*<td class="item-name">Baju Seragam<\/td>\s*<td class="center">1\.200<\/td>/', $html);
        $this->assertMatchesRegularExpression('/>3\.<\/td>\s*<td class="item-name">Sepatu<\/td>/', $html);
        // Tas tanpa ukuran: kolom Ukuran berisi "-".
        $this->assertMatchesRegularExpression('/Tas Sekolah<\/td>\s*<td class="center">1\.200<\/td>\s*<td class="center cek">Sesuai \/ Tidak Sesuai<\/td>\s*<td class="center cek">-<\/td>/', $html);
        $this->assertStringNotContainsString('Seragam Nasional beserta Atribut', $html);
        $this->assertStringNotContainsString('>Paket<', $html);
        // Proyek selain srg: Hasil Pemeriksaan tetap Jumlah dan Ukuran.
        $this->assertSame(2, substr_count($html, '>Ukuran</th>'));
        $this->assertStringContainsString('<th colspan="2">Hasil Pemeriksaan</th>', $html);
        $this->assertStringContainsString('<td colspan="11">', $html);
        $this->assertStringNotContainsString('Baik / Rusak', $html);
    }

    public function test_tombol_cetak_bast_ada_di_aksi_order_sekolah(): void
    {
        $order = $this->buatOrder('SMKN Uji', [['TAS SEKOLAH', 'Tas Sekolah', 10]]);

        $this->actingAs($this->admin)
            ->get(route('customer_orders.index'))
            ->assertOk()
            ->assertSee(route('customer_orders.print_bast', $order['order_id']))
            ->assertSee('Cetak BAST');
    }

    public function test_cetak_bast_dari_order_sekolah_menghasilkan_pdf_dengan_rincian_kategori(): void
    {
        $order = $this->buatOrder('SMKN 1 Uji', [
            ['BAJU SERAGAM SMA - UK. L', 'Baju Seragam', 10],
            ['TAS SEKOLAH', 'Tas Sekolah', 10],
        ]);
        $data = $this->rekamDataBast();

        $response = $this->actingAs($this->admin)->get(route('customer_orders.print_bast', $order['order_id']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="BAST-smkn-1-uji.pdf"');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame(['Baju Seragam', 'Tas Sekolah'], array_column($data['rincianBast']['baris'], 'nama'));
        $this->assertSame('SMKN 1 Uji', $data['sj']->customer->nama_customer);
        $this->assertNull($data['sj']->nama_kepala_sekolah);
    }

    public function test_cetak_bast_dari_order_memakai_penerima_surat_jalan_terbaru(): void
    {
        $order = $this->buatOrder('SMKN Uji', [['TAS SEKOLAH', 'Tas Sekolah', 10]]);
        $this->suratJalan($order, ['nama_kepala_sekolah' => 'Penerima Lama']);
        $this->suratJalan($order, ['nama_kepala_sekolah' => 'Penerima Baru']);
        $this->suratJalan($order, ['nama_kepala_sekolah' => '']);
        $data = $this->rekamDataBast();

        $this->actingAs($this->admin)->get(route('customer_orders.print_bast', $order['order_id']))->assertOk();

        $this->assertSame('Penerima Baru', $data['sj']->nama_kepala_sekolah);
    }

    public function test_cetak_bast_order_butuh_izin_lihat_order(): void
    {
        $order = $this->buatOrder('SMKN Uji', [['TAS SEKOLAH', 'Tas Sekolah', 10]]);
        $user = User::forceCreate([
            'name' => 'Tanpa Izin',
            'username' => 'tanpa_izin',
            'email' => 'tanpa@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $user->givePermissionTo(Permission::findOrCreate('view.laporan_progres', 'web'));

        $this->actingAs($user)->get(route('customer_orders.print_bast', $order['order_id']))->assertForbidden();
        $this->actingAs($this->admin)->get(route('customer_orders.print_bast', 999999))->assertNotFound();
    }

    public function test_cetak_bast_dari_surat_jalan_memakai_rincian_kategori_order(): void
    {
        $order = $this->buatOrder('SMKN Uji', [
            ['TAS SEKOLAH', 'Tas Sekolah', 10],
            ['TAS SPUNBOND', 'Tas Spunbond', 10],
            ['SEPATU - UK. 38', 'Sepatu', 10],
        ]);
        $sjId = $this->suratJalan($order);
        $data = $this->rekamDataBast();

        $response = $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_dokumen', ['id' => $sjId, 'dokumen' => 'bast']));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        // Dulu Tas Spunbond ikut terhitung sebagai "Tas" (awalan TAS) jadi Tas dobel.
        $this->assertSame(['Tas Sekolah', 'Tas Spunbond', 'Sepatu'], array_column($data['rincianBast']['baris'], 'nama'));
        $this->assertSame([10, 10, 10], array_column($data['rincianBast']['baris'], 'qty'));
    }

    // ---------------------------------------------------------------------

    /** Data yang dikirim ke blade BAST pada render terakhir. */
    private function rekamDataBast(): \ArrayObject
    {
        $data = new \ArrayObject;
        View::composer('outbound.surat_jalan_customers.cetak_berita_acara', function ($view) use ($data) {
            $data->exchangeArray($view->getData());
        });

        return $data;
    }

    /** Barang seperti di proyek srg (nama barang dan kategorinya), sengaja tidak urut. */
    private function barangSrg(): array
    {
        return [
            ['SEPATU UK. 30', 'Sepatu', 10],
            ['TAS SEKOLAH', 'Tas', 10],
            ['TAS TOTTEBAG', 'Tas', 10],
            ['PULPEN', 'Alat Tulis Sekolah', 8],
            ['BUKU TULIS', 'Alat Tulis Sekolah', 10],
            ['PENSIL 2B', 'Alat Tulis Sekolah', 10],
            ['CELANA UK. 5', 'Celana', 6],
            ['BAJU UK. 5', 'Baju', 10],
            ['ROK UK. 5', 'Rok', 4],
        ];
    }

    private function proyek(string $kode): int
    {
        return DB::table('proyeks')->where('kode', $kode)->value('id')
            ?? DB::table('proyeks')->insertGetId([
                'kode' => $kode,
                'nama_aplikasi' => strtoupper($kode),
                'tanggal_mulai' => '2026-11-30',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function order(array $order): CustomerOrder
    {
        return CustomerOrder::withoutGlobalScope('proyek')->with(['customer', 'barangs'])->findOrFail($order['order_id']);
    }

    /** @param  list<array{0: string, 1: string, 2: int}>  $baris  [nama barang, kategori, qty] */
    private function buatOrder(string $namaSekolah, array $baris, ?int $proyekId = null): array
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => $namaSekolah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $order = [
            'customer_id' => $customerId,
            'nama' => $namaSekolah,
            'order_id' => DB::table('customer_orders')->insertGetId([
                'proyek_id' => $proyekId,
                'nomor' => 'CO0001',
                'tanggal' => '2026-09-01',
                'customer_id' => $customerId,
                'is_verified' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ];
        foreach ($baris as [$namaBarang, $kategori, $qty]) {
            $this->barisOrder($order, $this->barang($namaBarang, $kategori), $qty);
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

    private function barang(string $nama, string $kategori): int
    {
        $this->kategoriIds[$kategori] ??= DB::table('kategori_barangs')->insertGetId([
            'nama_kategori_barang' => $kategori,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('barangs')->where('nama_barang', $nama)->value('id')
            ?? DB::table('barangs')->insertGetId([
                'kode_barang' => 'BRG-' . (++$this->urut),
                'nama_barang' => $nama,
                'kategori_barang_id' => $this->kategoriIds[$kategori],
                'satuan' => 'pcs',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function suratJalan(array $order, array $kolom = []): int
    {
        return DB::table('surat_jalan_customers')->insertGetId($kolom + [
            'nomor_surat_jalan' => 'SJC-UJI-' . (++$this->urut),
            'tanggal' => '2026-09-10',
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO0001',
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
