<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\KategoriBarang;
use App\Models\Proyek;
use App\Support\ProyekAktif;
use Database\Seeders\TambahPensil2bOrderSrgSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TambahPensil2bOrderSrgSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Barang> */
    private array $barang = [];

    private CustomerOrder $alfa;

    private CustomerOrder $beta;

    private CustomerOrder $tanpaAtk;

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Proyek::query()->orderBy('id')->firstOrFail()->update(['kode' => 'srg']);
        ProyekAktif::lupakanCache();

        $atk = KategoriBarang::firstOrCreate(['nama_kategori_barang' => 'Alat Tulis Sekolah']);
        $tas = KategoriBarang::firstOrCreate(['nama_kategori_barang' => 'Tas']);
        foreach ([
            ['ATK-001', 'BUKU TULIS', 'pack', $atk], ['ATK-002', 'PENSIL 2B', 'pack', $atk], ['ATK-003', 'PULPEN', 'pcs', $atk],
            ['TAS-01', 'TAS SEKOLAH', 'pcs', $tas],
        ] as [$kode, $nama, $satuan, $kategori]) {
            $this->barang[$nama] = Barang::create(['kode_barang' => $kode, 'nama_barang' => $nama, 'satuan' => $satuan,
                'kategori_barang_id' => $kategori->id]);
        }

        // Seperti hasil import 7 Desember: alat tulis tanpa PENSIL 2B.
        $this->alfa = $this->order('SD NEGERI ALFA 1', 1000, ['BUKU TULIS', 'PULPEN', 'TAS SEKOLAH']);
        $this->beta = $this->order('SD NEGERI BETA 2', 2024, ['BUKU TULIS', 'PULPEN', 'TAS SEKOLAH']);
        $this->tanpaAtk = $this->order('SD NEGERI GAMMA 3', 50, ['TAS SEKOLAH']);
    }

    public function test_menambah_pensil_sejumlah_siswa_ke_order_yang_belum_ada(): void
    {
        $hasil = (new TambahPensil2bOrderSrgSeeder())->terapkan();

        $this->assertSame(['order' => 2, 'qty' => 3024, 'dilewati' => []], $hasil);
        foreach ([[$this->alfa, 1000], [$this->beta, 2024]] as [$order, $siswa]) {
            $pensil = $this->pensil($order)->sole();
            $this->assertSame($siswa, $pensil->qty);
            $this->assertSame('pack', $pensil->satuan);
            $this->assertSame($siswa * 4, (int) $order->fresh()->jumlah_qty, 'jumlah_qty naik sebesar qty pensil.');
        }
        $this->assertSame(0, $this->pensil($this->tanpaAtk)->count(), 'Order tanpa alat tulis tidak ditambah pensil.');
        $this->assertSame(50, (int) $this->tanpaAtk->fresh()->jumlah_qty);
        $this->assertSame(4, DB::table('audits')->where('tags', TambahPensil2bOrderSrgSeeder::TAG)->count());

        // Jalankan ulang: pensil sudah ada, tidak ditambah lagi.
        $this->assertSame(['order' => 0, 'qty' => 0, 'dilewati' => []], (new TambahPensil2bOrderSrgSeeder())->terapkan());
        $this->assertSame(2, CustomerOrderBarang::where('barang_id', $this->barang['PENSIL 2B']->id)->count());
    }

    public function test_order_yang_sudah_ada_pensil_dilewati(): void
    {
        $this->alfa->barangs()->create(['barang_id' => $this->barang['PENSIL 2B']->id, 'qty' => 1000, 'satuan' => 'pack']);

        $hasil = (new TambahPensil2bOrderSrgSeeder())->terapkan();

        $this->assertSame(['order' => 1, 'qty' => 2024, 'dilewati' => []], $hasil);
        $this->assertSame(1, $this->pensil($this->alfa)->count());
        $this->assertSame(3000, (int) $this->alfa->fresh()->jumlah_qty);
    }

    public function test_order_tanpa_jumlah_siswa_dilewati(): void
    {
        $this->beta->forceFill(['jumlah_siswa' => 0])->save();

        $hasil = (new TambahPensil2bOrderSrgSeeder())->terapkan();

        $this->assertSame(1, $hasil['order']);
        $this->assertSame([$this->beta->nomor . ' SD NEGERI BETA 2 (jumlah siswa 0)'], $hasil['dilewati']);
        $this->assertSame(0, $this->pensil($this->beta)->count());
    }

    public function test_batalkan_menghapus_pensil_tambahan_selama_belum_disorting(): void
    {
        $seeder = new TambahPensil2bOrderSrgSeeder();
        $seeder->terapkan();

        $this->assertSame(2, $seeder->batalkan());
        $this->assertSame(0, CustomerOrderBarang::where('barang_id', $this->barang['PENSIL 2B']->id)->count());
        $this->assertSame(3000, (int) $this->alfa->fresh()->jumlah_qty);
        $this->assertSame(0, $seeder->batalkan());

        // Sesudah ditambah lagi lalu disorting, pembatalan ditolak.
        $seeder->terapkan();
        $pensil = $this->pensil($this->alfa)->sole();
        $pengeluaranId = DB::table('pengeluarans')->insertGetId(['proyek_id' => $this->alfa->proyek_id, 'nomor' => 'SO-1',
            'customer_order_id' => $this->alfa->id, 'customer_id' => $this->alfa->customer_id, 'tanggal' => '2026-12-10']);
        DB::table('pengeluaran_barangs')->insert(['pengeluaran_id' => $pengeluaranId, 'customer_order_barang_id' => $pensil->id,
            'barang_id' => $pensil->barang_id, 'qty' => 10]);

        $this->expectExceptionMessage('sudah masuk sorting');
        $seeder->batalkan();
    }

    public function test_tanpa_proyek_srg_atau_barang_pensil_dilewati(): void
    {
        Proyek::query()->update(['kode' => 'lain']);
        $this->assertNull((new TambahPensil2bOrderSrgSeeder())->terapkan());

        Proyek::query()->update(['kode' => 'srg']);
        $this->barang['PENSIL 2B']->delete();
        $this->assertNull((new TambahPensil2bOrderSrgSeeder())->terapkan());
        $this->assertSame(0, CustomerOrderBarang::where('barang_id', $this->barang['PENSIL 2B']->id)->count());
    }

    /** @param  list<string>  $barang  nama barang, qty = jumlah siswa */
    private function order(string $sekolah, int $siswa, array $barang): CustomerOrder
    {
        $customer = Customer::create(['nama_customer' => $sekolah, 'jumlah_siswa' => $siswa]);
        $order = CustomerOrder::create(['nomor' => 'CO-20261207-' . str_pad((string) ++$this->urut, 4, '0', STR_PAD_LEFT), 'tanggal' => '2026-12-07',
            'customer_id' => $customer->id, 'nama_customer' => $sekolah, 'jumlah_siswa' => $siswa, 'jumlah_qty' => $siswa * count($barang)]);
        foreach ($barang as $nama) {
            $order->barangs()->create(['barang_id' => $this->barang[$nama]->id, 'qty' => $siswa, 'satuan' => $this->barang[$nama]->satuan]);
        }

        return $order;
    }

    private function pensil(CustomerOrder $order)
    {
        return CustomerOrderBarang::where('customer_order_id', $order->id)->where('barang_id', $this->barang['PENSIL 2B']->id);
    }
}
