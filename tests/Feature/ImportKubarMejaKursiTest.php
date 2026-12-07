<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use App\Models\Kecamatan;
use App\Models\KategoriBarang;
use App\Models\Kota;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\Provinsi;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Import order dinamis per proyek: proyek kubar hanya punya barang meja dan kursi (tanpa ukuran).
 * Template dan import mengikuti master barang proyek itu, baik format per siswa maupun per
 * sekolah, dan file CPCL (daftar sekolah + jumlah peserta) bisa dipakai untuk master sekolah.
 */
class ImportKubarMejaKursiTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $srg;

    private Proyek $kubar;

    private User $adminKubar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Provinsi::create(['kode_propinsi' => '64', 'nama_provinsi' => 'Kalimantan Timur']);
        Kota::create(['kode_kota' => '64.07', 'nama_kota' => 'Kutai Barat']);
        Kecamatan::create(['kode_kecamatan' => '64.07.15', 'nama_kecamatan' => 'Linggang Bigung']);
        Kecamatan::create(['kode_kecamatan' => '64.07.09', 'nama_kecamatan' => 'Muara Lawa']);

        $this->srg = Proyek::query()->orderBy('id')->firstOrFail();
        $this->srg->update(['kode' => 'srg']);
        $this->kubar = Proyek::query()->create(['kode' => 'kubar', 'nama_aplikasi' => 'Kubar', 'nama_perusahaan' => 'Kubar',
            'status' => 'aktif', 'tanggal_mulai' => '2026-12-07']);
        ProyekAktif::lupakanCache();

        ProyekAktif::pakai($this->srg->id, function () {
            $baju = KategoriBarang::firstOrCreate(['nama_kategori_barang' => 'Baju']);
            Barang::create(['kode_barang' => 'BJU-07', 'nama_barang' => 'BAJU UK. 7', 'satuan' => 'pcs', 'kategori_barang_id' => $baju->id]);
        });
        ProyekAktif::pakai($this->kubar->id, function () {
            $mebel = KategoriBarang::create(['nama_kategori_barang' => 'Meja Kursi']);
            Barang::create(['kode_barang' => 'MJ-SD', 'nama_barang' => 'MEJA SISWA SD', 'satuan' => 'unit', 'kategori_barang_id' => $mebel->id]);
            Barang::create(['kode_barang' => 'KR-SD', 'nama_barang' => 'KURSI SISWA SD', 'satuan' => 'unit', 'kategori_barang_id' => $mebel->id]);
        });

        $this->adminKubar = $this->admin('admin_kubar', $this->kubar);
    }

    public function test_file_cpcl_dipakai_langsung_untuk_master_sekolah_kubar(): void
    {
        $file = $this->file('SD', [
            ['No', 'Nama Sekolah', 'Jenjang', 'Alamat', 'Desa/Kelurahan', 'Kecamatan', 'Zona', 'Status', 'Jumlah Peserta', 'Alokasi Meja Kursi', null],
            [null, null, null, null, null, null, null, null, null, 'Murni', 'Perubahan'],
            [1, 'SD NEGERI 001 LINGGANG BIGUNG', 'SD', 'Jl. Tugu Rt. III', 'Linggang Bigung', 'Linggang Bigung', 'Zona 3', 'NEGERI', 246, 100, 50],
            [2, 'SD NEGERI 009 LINGGANG BIGUNG', 'SD', 'Jalan Pendidikan', 'Linggang Bigung Baru', 'Linggang Bigung', 'Zona 3', 'NEGERI', 36, 50, 40],
            [3, 'SMP NEGERI 1 MUARA LAWA', 'SMP', 'Jl.balon', 'Lambing', 'Muara Lawa', 'Zona 2', 'NEGERI', 332, 90, 120],
            ['JUMLAH', null, null, null, null, null, null, null, '=SUM(I3:I5)', '=SUM(J3:J5)', '=SUM(K3:K5)'],
        ]);

        $this->actingAs($this->adminKubar)->post(route('customers.import.submit'), ['file' => $file])
            ->assertRedirect(route('customers.import'));
        $hasil = session('hasil_import');
        $this->assertCount(3, $hasil['dibuat']);
        $this->assertSame([], $hasil['gagal']);

        $sekolah = DB::table('customers')->whereNull('deleted_at')->orderBy('nama_customer')->get()->keyBy('nama_customer');
        $this->assertSame(3, $sekolah->count());
        $sd = $sekolah['SD NEGERI 001 LINGGANG BIGUNG'];
        // Kode zona dirapikan jadi huruf besar oleh import master sekolah.
        $this->assertSame([$this->kubar->id, 'SD', 246, 'ZONA 3', 'Jl. Tugu Rt. III'],
            [(int) $sd->proyek_id, $sd->jenis_sekolah, (int) $sd->jumlah_siswa, $sd->kode_zona, $sd->alamat]);
        $this->assertSame('Linggang Bigung', Kecamatan::find($sd->kecamatan_id)->nama_kecamatan);
        $this->assertSame('SMP', $sekolah['SMP NEGERI 1 MUARA LAWA']->jenis_sekolah);
    }

    public function test_template_mengikuti_barang_proyek_masing_masing(): void
    {
        $judul = fn (User $user, array $query) => array_values(array_filter(IOFactory::load(
            $this->actingAs($user)->get(route('customer_orders.import.template', $query))->assertOk()->baseResponse->getFile()->getPathname()
        )->getActiveSheet()->toArray(null, false, false, false)[0], fn ($v) => $v !== null));

        $this->assertSame(['No', 'Nama Sekolah', 'Siswa L', 'Siswa P', 'Jumlah Siswa', 'KURSI SISWA SD', 'MEJA SISWA SD'],
            $judul($this->adminKubar, ['format' => 'sekolah']));
        $this->assertSame(['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'KURSI SISWA SD', 'MEJA SISWA SD'], $judul($this->adminKubar, []));

        // Proyek lain hanya melihat barangnya sendiri.
        $this->assertSame(['No', 'Nama Sekolah', 'Siswa L', 'Siswa P', 'Jumlah Siswa', 'Baju 7'], $judul($this->admin('admin_srg', $this->srg), ['format' => 'sekolah']));
    }

    public function test_order_meja_kursi_per_sekolah_hanya_dengan_jumlah_siswa(): void
    {
        $this->sekolah('SD NEGERI 001 LINGGANG BIGUNG', 246);
        $this->sekolah('SD NEGERI 009 LINGGANG BIGUNG', 36);

        $file = $this->file('Order Sekolah', [
            ['No', 'Nama Sekolah', 'Siswa L', 'Siswa P', 'Jumlah Siswa', 'KURSI SISWA SD', 'MEJA SISWA SD'],
            [1, 'SD NEGERI 001 LINGGANG BIGUNG', null, null, 246, 150, 150],
            [2, 'SD NEGERI 009 LINGGANG BIGUNG', null, null, 36, 90, 90],
        ]);
        $hasil = $this->pratinjau($file);
        $this->assertSame('sekolah', $hasil['format']);
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame([], $hasil['peringatan']);
        $this->assertSame(['order' => 2, 'qty' => 480], ['order' => $hasil['jumlah']['order'], 'qty' => $hasil['jumlah']['qty']]);

        $this->simpan($hasil)->assertRedirect(route('customer_orders.index'))->assertSessionHas('success');

        $order = ProyekAktif::pakai($this->kubar->id, fn () => CustomerOrder::query()->where('nama_customer', 'SD NEGERI 001 LINGGANG BIGUNG')->sole());
        $this->assertSame([$this->kubar->id, 0, 0, 246, 300], [(int) $order->proyek_id, (int) $order->jumlah_pria, (int) $order->jumlah_wanita,
            (int) $order->jumlah_siswa, (int) $order->jumlah_qty]);
        $this->assertSame(['KR-SD' => 150, 'MJ-SD' => 150], $this->qty($order));
        $this->assertSame(0, CustomerOrderSiswa::count());

        // Dicocokkan dengan file yang sama: semua cocok (termasuk jumlah siswa).
        $cek = $this->actingAs($this->adminKubar)->post(route('customer_orders.cocokkan.proses'), ['file' => $file])->assertOk()->viewData('hasil');
        $this->assertSame(2, $cek['jumlah']['cocok']);
    }

    public function test_order_meja_kursi_per_siswa_tetap_bisa(): void
    {
        $this->sekolah('SD NEGERI 009 LINGGANG BIGUNG', 36);

        $hasil = $this->pratinjau($this->file('Data Siswa', [
            ['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'KURSI SISWA SD', 'MEJA SISWA SD'],
            [1, 'SD NEGERI 009 LINGGANG BIGUNG', 'ANDI', 'L', 1, 1],
            [2, 'SD NEGERI 009 LINGGANG BIGUNG', 'BUNGA', 'P', 1, 1],
        ]));
        $this->assertSame('siswa', $hasil['format']);
        $this->assertSame([], $hasil['kesalahan']);
        $this->simpan($hasil)->assertRedirect(route('customer_orders.index'));

        $order = ProyekAktif::pakai($this->kubar->id, fn () => CustomerOrder::query()->sole());
        $this->assertSame([1, 1, 2], [(int) $order->jumlah_pria, (int) $order->jumlah_wanita, (int) $order->jumlah_siswa]);
        $this->assertSame(['KR-SD' => 2, 'MJ-SD' => 2], $this->qty($order));
        $this->assertSame(2, CustomerOrderSiswa::count());
    }

    // ------------------------------------------------------------------ bantuan

    private function admin(string $nama, Proyek $proyek): User
    {
        $user = User::forceCreate(['name' => $nama, 'username' => $nama, 'email' => $nama . '@uji.test', 'password' => bcrypt('rahasia'),
            'email_verified_at' => now(), 'proyek_id' => $proyek->id]);
        foreach (['view.customers', 'create.customers', 'edit.customers', 'view.customer_orders', 'create.customer_orders', 'edit.customer_orders'] as $izin) {
            $user->givePermissionTo(Permission::findOrCreate($izin, 'web'));
        }

        return $user;
    }

    private function sekolah(string $nama, int $siswa): void
    {
        ProyekAktif::pakai($this->kubar->id, fn () => Customer::create(['nama_customer' => $nama, 'jumlah_siswa' => $siswa]));
    }

    private function pratinjau(UploadedFile $file): array
    {
        $this->actingAs($this->adminKubar)->post(route('customer_orders.import.pratinjau'), ['file' => $file])
            ->assertRedirect(route('customer_orders.import'));

        return $this->actingAs($this->adminKubar)->get(route('customer_orders.import'))->assertOk()->viewData('hasil');
    }

    private function simpan(array $hasil)
    {
        return $this->actingAs($this->adminKubar)->post(route('customer_orders.import.simpan'), [
            'token' => session('import_order_sekolah')['token'],
            'sidik' => $hasil['sidik'],
        ]);
    }

    /** @return array<string, int> kode barang => qty */
    private function qty(CustomerOrder $order): array
    {
        return DB::table('customer_order_barangs as i')->join('barangs as b', 'b.id', '=', 'i.barang_id')
            ->where('i.customer_order_id', $order->id)->whereNull('i.deleted_at')->orderBy('b.kode_barang')
            ->pluck('i.qty', 'b.kode_barang')->map(fn ($q) => (int) $q)->all();
    }

    private function file(string $sheet, array $baris): UploadedFile
    {
        $buku = new Spreadsheet();
        $ws = $buku->getActiveSheet()->setTitle($sheet);
        foreach ($baris as $i => $isi) {
            $this->tulis($ws, $i + 1, $isi);
        }
        $path = tempnam(sys_get_temp_dir(), 'kubar') . '.xlsx';
        (new Xlsx($buku))->save($path);

        return new UploadedFile($path, 'kubar.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function tulis(Worksheet $sheet, int $baris, array $nilai): void
    {
        foreach (array_values($nilai) as $k => $v) {
            if ($v === null) {
                continue;
            }
            $sel = Coordinate::stringFromColumnIndex($k + 1) . $baris;
            if (is_string($v) && str_starts_with($v, '=')) {
                $sheet->setCellValue($sel, $v);
            } else {
                $sheet->setCellValueExplicit($sel, $v, is_int($v) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
    }
}
