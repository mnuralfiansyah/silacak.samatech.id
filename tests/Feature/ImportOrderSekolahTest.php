<?php

namespace Tests\Feature;

use App\Imports\OrderSekolah\ImportOrderSekolah;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\CustomerOrderSiswa;
use App\Models\KategoriBarang;
use App\Models\Permission;
use App\Models\Proyek;
use App\Models\Siswa;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;

class ImportOrderSekolahTest extends TestCase
{
    use RefreshDatabase;

    private const JUDUL = ['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'Ukuran Baju', 'Ukuran Celana', 'Ukuran Rok', 'Ukuran Sepatu', 'BUKU TULIS', 'TAS SEKOLAH'];

    private Proyek $proyek;

    /** @var array<string, Barang> kode => barang */
    private array $barang = [];

    private Customer $alfa;

    private Customer $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->proyek = Proyek::query()->orderBy('id')->firstOrFail();
        $this->proyek->update(['kode' => 'srg', 'nama_perusahaan' => 'Samatech Raya Group']);

        $kategori = [];
        foreach (['Alat Tulis Sekolah', 'Baju', 'Celana', 'Rok', 'Sepatu', 'Tas'] as $nama) {
            $kategori[$nama] = KategoriBarang::firstOrCreate(['nama_kategori_barang' => $nama]);
        }
        foreach ([
            ['BJU-07', 'BAJU UK. 7', 'Baju', 'pcs', null],
            ['BJU-08', 'BAJU UK. 8', 'Baju', 'pcs', null],
            ['CLN-07', 'CELANA UK. 7', 'Celana', 'pcs', 'pria'],
            ['ROK-07', 'ROK UK. 7', 'Rok', 'pcs', 'wanita'],
            ['SPT-30', 'SEPATU - UK. 30', 'Sepatu', 'pasang', null],
            ['TAS-01', 'TAS SEKOLAH', 'Tas', 'pcs', null],
            ['ATK-01', 'BUKU TULIS', 'Alat Tulis Sekolah', 'pack', null],
        ] as [$kode, $nama, $kat, $satuan, $gender]) {
            $this->barang[$kode] = Barang::create(['kode_barang' => $kode, 'nama_barang' => $nama, 'satuan' => $satuan,
                'harga' => 1000, 'gender' => $gender, 'kategori_barang_id' => $kategori[$kat]->id]);
        }

        $this->alfa = Customer::create(['nama_customer' => 'SD NEGERI ALFA 1', 'jumlah_siswa' => 3]);
        $this->beta = Customer::create(['nama_customer' => 'SD NEGERI BETA 2', 'jumlah_siswa' => 2]);
    }

    // ------------------------------------------------------------------ template

    public function test_template_satu_sheet_per_siswa_dari_master_proyek(): void
    {
        $buku = $this->unduhTemplate($this->admin());

        $this->assertSame(['Data Siswa', 'Petunjuk', 'Referensi Sekolah', 'Referensi Barang'], $buku->getSheetNames());
        $this->assertSame(self::JUDUL, $this->baris($buku->getSheetByName('Data Siswa'), 1));

        $barang = $buku->getSheetByName('Referensi Barang')->toArray(null, false, false, false);
        $this->assertContains(['Ukuran Baju', '7', 'BAJU UK. 7', 'BJU-07', 'pcs', 'Baju'], $barang);
        $this->assertContains(['Ukuran Sepatu', '30', 'SEPATU - UK. 30', 'SPT-30', 'pasang', 'Sepatu'], $barang);
        $this->assertContains(['TAS SEKOLAH', 'jumlah per siswa', 'TAS SEKOLAH', 'TAS-01', 'pcs', 'Tas'], $barang);

        $sekolah = array_column($buku->getSheetByName('Referensi Sekolah')->toArray(null, false, false, false), 0);
        $this->assertSame(['Nama Sekolah', 'SD NEGERI ALFA 1', 'SD NEGERI BETA 2'], $sekolah);

        // Dropdown ukuran berisi ukuran yang ada di master.
        $dropdown = collect($buku->getSheetByName('Data Siswa')->getDataValidationCollection())->map(fn ($v) => $v->getFormula1())->values();
        $this->assertContains('"7,8"', $dropdown, 'Ukuran Baju');
        $this->assertContains('"30"', $dropdown, 'Ukuran Sepatu');
        $this->assertContains('"L,P"', $dropdown);

        // Contoh pengisian di sheet Petunjuk bisa diimport apa adanya.
        $petunjuk = $buku->getSheetByName('Petunjuk')->toArray(null, false, false, false);
        $awal = array_search('No', array_column($petunjuk, 0), true);
        $contoh = array_slice($petunjuk, $awal, 4);
        $this->assertSame(self::JUDUL, $contoh[0]);
        $hasil = $this->pratinjau($this->admin(), $this->file($contoh[0], array_slice($contoh, 1)));
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame(1, $hasil['jumlah']['order']);
        $this->assertSame(3, $hasil['jumlah']['siswa']);
    }

    public function test_template_yang_diisi_bisa_langsung_diimport(): void
    {
        $admin = $this->admin();
        $buku = $this->unduhTemplate($admin);
        $sheet = $buku->getSheetByName('Data Siswa');
        foreach ([
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 2, 1],
            [2, 'SD NEGERI ALFA 1', 'BUDI', 'L', '8', '7', null, '30', null, 1],
            [3, 'SD NEGERI ALFA 1', 'CITRA', 'P', 7, null, '7', 30, 1, 1],
            [4, 'SD NEGERI BETA 2', 'DEWI', 'P', '8', null, '7', null, null, 1],
            [5, 'SD NEGERI BETA 2', 'EKO', 'L', '8', '7', null, null, null, 1],
        ] as $i => $isi) {
            $this->tulis($sheet, $i + 2, $isi);
        }

        $hasil = $this->pratinjau($admin, $this->simpanBuku($buku));
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame([], $hasil['peringatan']);
        $this->assertSame(['order' => 2, 'siswa' => 5, 'qty' => 15 + 6, 'kesalahan' => 0, 'peringatan' => 0, 'dilewati' => 0], $hasil['jumlah']);
        $this->assertSame(0, CustomerOrder::count(), 'Pratinjau tidak boleh menyimpan apa pun.');

        $this->simpan($admin, $hasil)
            ->assertRedirect(route('customer_orders.index'))
            ->assertSessionHas('success');

        $alfa = CustomerOrder::where('customer_id', $this->alfa->id)->sole();
        $this->assertSame($this->proyek->id, (int) $alfa->proyek_id);
        $this->assertSame('SD NEGERI ALFA 1', $alfa->nama_customer);
        $this->assertSame([2, 1, 3, 15], [(int) $alfa->jumlah_pria, (int) $alfa->jumlah_wanita, (int) $alfa->jumlah_siswa, (int) $alfa->jumlah_qty]);
        $this->assertMatchesRegularExpression('/^CO-\d{8}-\d{4}$/', $alfa->nomor);
        $this->assertSame(['ATK-01' => 3, 'BJU-07' => 2, 'BJU-08' => 1, 'CLN-07' => 2, 'ROK-07' => 1, 'SPT-30' => 3, 'TAS-01' => 3], $this->qty($alfa));
        $this->assertSame('pasang', CustomerOrderBarang::where('customer_order_id', $alfa->id)->where('barang_id', $this->barang['SPT-30']->id)->value('satuan'));

        $beta = CustomerOrder::where('customer_id', $this->beta->id)->sole();
        $this->assertSame(['BJU-08' => 2, 'CLN-07' => 1, 'ROK-07' => 1, 'TAS-01' => 2], $this->qty($beta));
        $this->assertSame([1, 1], [(int) $beta->jumlah_pria, (int) $beta->jumlah_wanita]);

        $citra = Siswa::where('nama', 'CITRA')->sole();
        $this->assertSame([$this->proyek->id, $this->alfa->id, 'P'], [(int) $citra->proyek_id, (int) $citra->id_sekolah, $citra->jenis_kelamin]);
        $pivot = CustomerOrderSiswa::where('siswa_id', $citra->id)->sole();
        $this->assertSame($alfa->id, (int) $pivot->customer_order_id);
        $this->assertSame(['7', null, '7', '30'], [$pivot->ukuran_baju, $pivot->ukuran_celana, $pivot->ukuran_rok, $pivot->ukuran_sepatu]);
        $this->assertTrue($pivot->is_tas);
        $this->assertFalse($pivot->is_jilbab);

        // Berkas sementara dan sesi pratinjau dibersihkan; halaman order menampilkan Data Siswa hasil import.
        $this->assertNull(session('import_order_sekolah'));
        $this->assertSame([], Storage::disk('local')->files('import-order-sekolah'));
        $this->actingAs($admin)->get(route('customer_orders.show', $alfa->id))->assertOk()->assertSee('CITRA');
    }

    public function test_format_kolom_l_dan_p_terpisah_seperti_file_mentah(): void
    {
        $admin = $this->admin();
        $hasil = $this->pratinjau($admin, $this->file(
            ['NO', 'NAMA SEKOLAH', 'NAMA', 'L', 'P', 'BAJU', 'CELANA', 'ROK', 'SEPATU', 'TAS SEKOLAH', 'BUKU TULIS', 'STATUS'],
            [
                [1, 'SD Negeri Alfa 1', 'AHMAD', 1, 0, 7, 7, null, 30, 1, 1, 'OK'],
                [2, 'SD NEGERI ALFA 1', 'CITRA', 0, 1, 8, null, 7, 30, 1, 1, 'OK'],
                [3, 'SD NEGERI ALFA 1', 'DINA', 0, 1, 'UK. 7', '-', 7, 30, 1, 1, 'OK'],
                [null, null, null, 0, 0],
                [null, 'TOTAL', null, 1, 2, null, null, null, null, 3, 3],
            ],
        ));

        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame(['Kolom diabaikan: STATUS.'], array_column($hasil['peringatan'], 'pesan'));
        $this->assertSame(['Baris total dilewati.'], array_column($hasil['dilewati'], 'pesan'));
        $o = $hasil['order'][0];
        $this->assertSame([1, 2, 3], [$o['jumlah_pria'], $o['jumlah_wanita'], count($o['siswa'])]);
        $this->assertSame(2, $o['barang'][$this->barang['BJU-07']->id]);
        $this->assertSame(2, $o['barang'][$this->barang['ROK-07']->id]);
        $this->assertSame(1, $o['barang'][$this->barang['CLN-07']->id]);
    }

    // ------------------------------------------------------------------ kesalahan membatalkan semua

    public function test_judul_kolom_yang_tidak_dikenal_ditolak(): void
    {
        $hasil = $this->pratinjau($this->admin(), $this->file(
            ['No', 'Nama Sekolah', 'Nama Siswa', 'Ukuran Baju', 'BARANG ASING'],
            [[1, 'SD NEGERI ALFA 1', 'AHMAD', '7', 1]],
        ));

        $pesan = array_column($hasil['kesalahan'], 'pesan');
        $this->assertContains('Kolom tidak dikenali: "BARANG ASING". Judul kolom harus sama dengan template terbaru (download ulang template bila master barang berubah).', $pesan);
        $this->assertContains('Kolom "L/P" tidak ditemukan.', $pesan);
        $this->assertSame([], $hasil['order']);
    }

    public function test_satu_kesalahan_menolak_seluruh_file(): void
    {
        $admin = $this->admin();
        $file = $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 1, 1],
            [2, 'SD NEGERI ALFA 1', 'BUDI', 'L', '7', '12', null, '30', 1, 1],
            [3, 'SD NEGERI ALFA 1', 'BAYU', 'L', '8', '12', null, '30', 1, 1],
            [4, 'SD NEGERI TIDAK ADA', 'CITRA', 'P', '7', null, '7', '30', 1, 1],
            [5, 'SD NEGERI BETA 2', 'DEWI', 'X', '7', null, '7', '30', 1, 1],
            [6, 'SD NEGERI BETA 2', null, 'P', '7', null, '7', '30', 1, 1],
            [7, 'SD NEGERI BETA 2', 'EKO', 'L', '7', '7', null, '30', '2,5', 1],
            [null, 'TOTAL', null, null, null, null, null, null, 7, 7],
        ]);

        $hasil = $this->pratinjau($admin, $file);
        $pesan = array_column($hasil['kesalahan'], 'pesan');
        $this->assertContains('Ukuran Celana "12" tidak ada di master barang (2 siswa, baris 3, 4). Ukuran yang ada: 7.', $pesan);
        $this->assertTrue(collect($pesan)->contains(fn ($p) => str_starts_with($p, 'Sekolah "SD NEGERI TIDAK ADA" tidak ditemukan di proyek ini.')));
        $this->assertContains('L/P tidak dikenali ("X"). Isi L atau P.', $pesan);
        $this->assertContains('Nama Siswa wajib diisi.', $pesan);
        $this->assertContains('Jumlah BUKU TULIS "2,5" harus angka bulat.', $pesan);
        $this->assertCount(5, $pesan);
        $this->assertSame('Baris total dilewati.', $hasil['dilewati'][0]['pesan']);

        $this->actingAs($admin)->get(route('customer_orders.import'))
            ->assertOk()
            ->assertSee('File belum bisa disimpan')
            ->assertSee('SD NEGERI TIDAK ADA');

        $this->simpan($admin, $hasil)->assertRedirect(route('customer_orders.import'))->assertSessionHas('error');
        $this->assertSame(0, CustomerOrder::withTrashed()->count());
    }

    public function test_peringatan_tidak_menghalangi_simpan(): void
    {
        $admin = $this->admin();
        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 1, 1],
            [2, 'SD NEGERI ALFA 1', 'BUDI', 'L', '8', '7', null, null, 1, 1],
            [3, 'SD NEGERI ALFA 1', 'Ahmad', 'L', '7', '7', null, '30', 1, 1],
            [4, 'SD NEGERI ALFA 1', 'CANDRA', 'L', '7', '7', '7', '30', 1, 1],
            [5, 'SD NEGERI BETA 2', 'DEWI', 'P', null, null, null, null, null, null],
            [6, 'SD NEGERI BETA 2', 'EKA', 'P', '7', null, '7', null, null, 1],
        ]));

        $this->assertSame([], $hasil['kesalahan']);
        $pesan = array_column($hasil['peringatan'], 'pesan');
        $this->assertContains('1 siswa tanpa ukuran sepatu: BUDI (baris 3).', $pesan);
        $this->assertContains('Nama siswa sama: AHMAD (baris 2, 4), jenis kelamin dan ukurannya juga sama persis. Pastikan bukan data ganda.', $pesan);
        $this->assertContains('Jumlah siswa di file (4) berbeda dengan jumlah siswa di master sekolah (3).', $pesan);
        $this->assertContains('Siswa laki-laki punya ukuran rok 7.', $pesan);
        $this->assertContains('Siswa ini tidak memesan barang apa pun (semua kolom barang kosong).', $pesan);
        // DEWI tidak memesan apa pun: tidak dilaporkan lagi sebagai "tanpa ukuran" untuk tiap jenis.
        $this->assertFalse(collect($pesan)->contains(fn ($p) => str_contains($p, 'tanpa ukuran') && str_contains($p, 'DEWI')));
        $this->assertCount(5, $pesan);

        $this->simpan($admin, $hasil)->assertRedirect(route('customer_orders.index'));
        $this->assertSame(2, CustomerOrder::count());
        $this->assertSame(6, CustomerOrderSiswa::count());
    }

    public function test_sekolah_yang_sudah_punya_order_ditolak(): void
    {
        CustomerOrder::create(['nomor' => 'CO-LAMA-1', 'tanggal' => '2026-12-01', 'customer_id' => $this->alfa->id, 'nama_customer' => 'SD NEGERI ALFA 1']);
        $admin = $this->admin();

        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', null, null, null, null, 1],
            [2, 'SD NEGERI BETA 2', 'DEWI', 'P', '7', null, null, null, null, 1],
        ]));

        $this->assertSame(['Sekolah ini sudah punya order (CO-LAMA-1). Hapus siswanya dari file, atau hapus order lamanya dulu bila memang ingin diganti.'],
            array_column($hasil['kesalahan'], 'pesan'));
        $this->assertSame('SD NEGERI ALFA 1', $hasil['kesalahan'][0]['data']);
    }

    public function test_gagal_di_tengah_penyimpanan_membatalkan_semua_order(): void
    {
        $admin = $this->admin();
        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', null, null, null, null, 1],
            [2, 'SD NEGERI BETA 2', 'DEWI', 'P', '7', null, null, null, null, 1],
        ]));
        $this->assertSame([], $hasil['kesalahan']);

        // Order pertama sudah tersimpan ketika siswa order kedua gagal disimpan.
        $ke = 0;
        CustomerOrderSiswa::creating(function () use (&$ke) {
            if (++$ke === 2) {
                throw new RuntimeException('disk penuh (uji)');
            }
        });

        $this->simpan($admin, $hasil)
            ->assertRedirect(route('customer_orders.import'))
            ->assertSessionHas('error', 'Import dibatalkan, tidak ada data yang disimpan: disk penuh (uji)');

        $this->assertSame(0, CustomerOrder::withTrashed()->count());
        $this->assertSame(0, CustomerOrderBarang::withTrashed()->count());
        $this->assertSame(0, CustomerOrderSiswa::withTrashed()->count());
        $this->assertSame(0, Siswa::withTrashed()->count());
        // Pratinjau tetap ada supaya bisa dicoba lagi.
        $this->assertNotNull(session('import_order_sekolah'));
    }

    public function test_simpan_ditolak_bila_data_berubah_sejak_pratinjau(): void
    {
        $admin = $this->admin();
        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL, [[1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', null, null, null, null, 1]]));

        $hasil['sidik'] = str_repeat('0', 64);
        $this->simpan($admin, $hasil)->assertRedirect(route('customer_orders.import'))->assertSessionHas('warning');
        $this->assertSame(0, CustomerOrder::count());

        // Token lama tidak berlaku setelah pratinjau dibatalkan.
        $token = session('import_order_sekolah')['token'];
        $this->actingAs($admin)->post(route('customer_orders.import.batal'))->assertRedirect(route('customer_orders.import'));
        $this->assertSame([], Storage::disk('local')->files('import-order-sekolah'));
        $this->actingAs($admin)->post(route('customer_orders.import.simpan'), ['token' => $token, 'sidik' => 'x'])
            ->assertSessionHas('error');
        $this->assertSame(0, CustomerOrder::count());
    }

    public function test_barang_dan_sekolah_proyek_lain_tidak_dikenali(): void
    {
        $proyekB = Proyek::query()->create(['kode' => 'proyek_b', 'nama_aplikasi' => 'B', 'nama_perusahaan' => 'CV. B',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01']);
        ProyekAktif::lupakanCache();
        $adminB = $this->admin($proyekB->id);
        ProyekAktif::pakai($proyekB->id, function () {
            Customer::create(['nama_customer' => 'SD NEGERI GAMMA 3']);
            Barang::create(['kode_barang' => 'B-TAS', 'nama_barang' => 'TAS RANSEL', 'satuan' => 'pcs', 'harga' => 1]);
        });

        $hasil = $this->pratinjau($adminB, $this->file(['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'TAS SEKOLAH'],
            [[1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', 1]]));
        $this->assertContains('Kolom tidak dikenali: "TAS SEKOLAH". Judul kolom harus sama dengan template terbaru (download ulang template bila master barang berubah).',
            array_column($hasil['kesalahan'], 'pesan'));

        $hasil = $this->pratinjau($adminB, $this->file(['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'TAS RANSEL'],
            [[1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', 1]]));
        $this->assertTrue(collect($hasil['kesalahan'])->contains(fn ($k) => str_starts_with($k['pesan'], 'Sekolah "SD NEGERI ALFA 1" tidak ditemukan di proyek ini')));

        $buku = $this->unduhTemplate($adminB);
        $this->assertSame(['No', 'Nama Sekolah', 'Nama Siswa', 'L/P', 'TAS RANSEL'], $this->baris($buku->getSheetByName('Data Siswa'), 1));
        $this->assertSame(['Nama Sekolah', 'SD NEGERI GAMMA 3'], array_column($buku->getSheetByName('Referensi Sekolah')->toArray(null, false, false, false), 0));
    }

    public function test_ukuran_siswa_hasil_import_bisa_diubah_dan_qty_barang_ikut_menyesuaikan(): void
    {
        $admin = $this->admin(izin: ['view.customer_orders', 'create.customer_orders', 'edit.customer_orders']);
        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 1, 1],
            [2, 'SD NEGERI ALFA 1', 'CITRA', 'P', '7', null, '7', '30', null, 1],
        ]));
        $this->simpan($admin, $hasil)->assertRedirect(route('customer_orders.index'));
        $alfa = CustomerOrder::where('customer_id', $this->alfa->id)->sole();
        $this->assertSame(['ATK-01' => 1, 'BJU-07' => 2, 'CLN-07' => 1, 'ROK-07' => 1, 'SPT-30' => 2, 'TAS-01' => 2], $this->qty($alfa));

        $pivot = fn (string $nama) => CustomerOrderSiswa::query()->where('customer_order_id', $alfa->id)
            ->whereHas('siswa', fn ($q) => $q->where('nama', $nama))->sole();
        $ahmad = $pivot('AHMAD');
        $citra = $pivot('CITRA');

        $this->actingAs($admin)->get(route('customer_orders.show', $alfa->id))->assertSee(route('customer_orders.ukuran_siswa.edit', $alfa->id));
        $this->actingAs($admin)->get(route('customer_orders.ukuran_siswa.edit', $alfa->id))
            ->assertOk()->assertSee('CITRA')->assertSee('name="ukuran[' . $citra->id . '][baju]"', false);

        // Ukuran yang tidak ada di master: ditolak, tidak ada yang berubah.
        $this->actingAs($admin)->put(route('customer_orders.ukuran_siswa.update', $alfa->id), [
            'ukuran' => [$citra->id => ['baju' => '8'], $ahmad->id => ['sepatu' => '99']],
        ])->assertSessionHas('error');
        $this->assertSame('7', $citra->fresh()->ukuran_baju);

        // CITRA baju 7 -> 8 (barang baru di order), AHMAD tidak jadi pesan celana (baris jadi 0, dihapus).
        $this->actingAs($admin)->put(route('customer_orders.ukuran_siswa.update', $alfa->id), [
            'ukuran' => [$citra->id => ['baju' => '8', 'rok' => '7', 'sepatu' => '30'], $ahmad->id => ['baju' => '7', 'celana' => '']],
        ])->assertRedirect(route('customer_orders.show', $alfa->id))->assertSessionHas('success');

        $this->assertSame('8', $citra->fresh()->ukuran_baju);
        $this->assertNull($ahmad->fresh()->ukuran_celana);
        $this->assertSame(['ATK-01' => 1, 'BJU-07' => 1, 'BJU-08' => 1, 'ROK-07' => 1, 'SPT-30' => 2, 'TAS-01' => 2], $this->qty($alfa->fresh()));
        $this->assertSame(8, (int) $alfa->fresh()->jumlah_qty);
        $this->assertSame('pcs', CustomerOrderBarang::where('customer_order_id', $alfa->id)->where('barang_id', $this->barang['BJU-08']->id)->value('satuan'));

        // Order yang sudah diverifikasi tidak bisa diubah.
        $alfa->forceFill(['is_verified' => true])->save();
        $this->actingAs($admin)->get(route('customer_orders.ukuran_siswa.edit', $alfa->id))->assertRedirect(route('customer_orders.show', $alfa->id));
        $this->actingAs($admin)->put(route('customer_orders.ukuran_siswa.update', $alfa->id), ['ukuran' => [$citra->id => ['baju' => '7']]])
            ->assertSessionHas('error');
        $this->assertSame('8', $citra->fresh()->ukuran_baju);
    }

    public function test_cocokkan_excel_manual_dengan_data_sistem_dan_rekap_barang(): void
    {
        $admin = $this->admin(izin: ['view.customer_orders', 'create.customer_orders', 'edit.customer_orders']);
        $baris = [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 1, 1],
            [2, 'SD NEGERI ALFA 1', 'CITRA', 'P', '7', null, '7', '30', null, 1],
            [3, 'SD NEGERI BETA 2', 'DEWI', 'P', '8', null, '7', null, null, 1],
        ];
        $this->simpan($admin, $this->pratinjau($admin, $this->file(self::JUDUL, $baris)))->assertRedirect(route('customer_orders.index'));
        $cocokkan = fn (array $isi) => $this->actingAs($admin)
            ->post(route('customer_orders.cocokkan.proses'), ['file' => $this->file(self::JUDUL, $isi)])
            ->assertOk()->viewData('hasil');

        // File yang sama dengan yang diimport: semua cocok, tidak ada yang berubah.
        $hasil = $cocokkan($baris);
        $this->assertSame(['sekolah' => 2, 'cocok' => 2, 'beda' => 0, 'tanpa_order' => 0, 'hanya_di_sistem' => 0, 'baris_tidak_terbaca' => 0], $hasil['jumlah']);
        $this->assertSame(2, CustomerOrder::count());

        // Ukuran CITRA diperbaiki di sistem (7 -> 8): file lama sekarang berbeda, lengkap dengan rinciannya.
        $alfa = CustomerOrder::where('customer_id', $this->alfa->id)->sole();
        $citra = CustomerOrderSiswa::where('customer_order_id', $alfa->id)->whereHas('siswa', fn ($q) => $q->where('nama', 'CITRA'))->sole();
        $this->actingAs($admin)->put(route('customer_orders.ukuran_siswa.update', $alfa->id), ['ukuran' => [$citra->id => ['baju' => '8']]]);

        $baris[0][5] = '12'; // ukuran di luar master tetap dibandingkan
        $baris[] = [4, 'SD NEGERI BETA 2', 'EKO', 'L', '8', null, null, null, null, 1];
        $hasil = $cocokkan($baris);
        $this->assertSame(['sekolah' => 2, 'cocok' => 0, 'beda' => 2, 'tanpa_order' => 0, 'hanya_di_sistem' => 0, 'baris_tidak_terbaca' => 0], $hasil['jumlah']);

        $sekolah = collect($hasil['sekolah'])->keyBy('nama');
        $this->assertSame([
            ['nama' => 'BAJU UK. 7', 'file' => 2, 'sistem' => 1],
            ['nama' => 'BAJU UK. 8', 'file' => 0, 'sistem' => 1],
            ['nama' => 'CELANA UK. 7', 'file' => 0, 'sistem' => 1],
        ], $sekolah['SD NEGERI ALFA 1']['barang']);
        $this->assertEqualsCanonicalizing([
            ['nama' => 'AHMAD', 'pesan' => 'Baris 2. Ukuran Celana: file 12, sistem 7.'],
            ['nama' => 'CITRA', 'pesan' => 'Baris 3. Ukuran Baju: file 7, sistem 8.'],
        ], $sekolah['SD NEGERI ALFA 1']['siswa']);
        $this->assertSame(['file' => [1, 1, 2], 'sistem' => [0, 1, 1]], $sekolah['SD NEGERI BETA 2']['lp']);
        $this->assertSame([['nama' => 'EKO', 'pesan' => 'Ada di file (baris 5), tidak ada di Data Siswa sistem.']], $sekolah['SD NEGERI BETA 2']['siswa']);

        $this->actingAs($admin)->post(route('customer_orders.cocokkan.proses'), ['file' => $this->file(self::JUDUL, $baris)])
            ->assertSee('Sekolah yang berbeda')->assertSee('Ukuran Baju: file 7, sistem 8');

        // Sekolah di file yang belum punya order.
        $gamma = Customer::create(['nama_customer' => 'SD NEGERI GAMMA 3']);
        $hasil = $cocokkan([[1, 'SD NEGERI GAMMA 3', 'FAJAR', 'L', '7', null, null, null, null, 1]]);
        $this->assertSame('tanpa_order', $hasil['sekolah'][0]['status']);
        $this->assertSame(2, $hasil['jumlah']['hanya_di_sistem']);
        $this->assertSame($gamma->id, $hasil['sekolah'][0]['customer_id']);

        // Rekap barang per order, kolom seperti sheet Ringkasan.
        $respon = $this->actingAs($admin)->get(route('customer_orders.rekap_barang'))->assertOk();
        $rekap = IOFactory::load($respon->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false, false);
        $judul = $rekap[0];
        $this->assertSame(['No', 'Nomor Order', 'Nama Sekolah', 'L', 'P', 'Jumlah Siswa', 'Data Siswa'], array_slice($judul, 0, 7));
        $kolom = array_flip($judul);
        // (int): tes lain bisa mengganti value binder global PhpSpreadsheet, sehingga pembaca
        // mengembalikan angka sebagai teks.
        $baAlfa = collect($rekap)->first(fn ($r) => $r[2] === 'SD NEGERI ALFA 1');
        $nilai = fn (string $judulKolom, ?array $r = null) => (int) ($r ?? $baAlfa)[$kolom[$judulKolom]];
        $this->assertSame([1, 1, 2, 2], [$nilai('L'), $nilai('P'), $nilai('Data Siswa'), $nilai('TAS SEKOLAH')]);
        $this->assertSame([1, 1], [$nilai('Baju 7'), $nilai('Baju 8')]);
        $this->assertSame('TOTAL', end($rekap)[2]);
        $this->assertSame(3, $nilai('TAS SEKOLAH', end($rekap)));
    }

    // ------------------------------------------------------------------ format per sekolah (tanpa siswa)

    private const JUDUL_SEKOLAH = ['No', 'Nama Sekolah', 'Siswa L', 'Siswa P', 'Jumlah Siswa', 'Baju 7', 'Baju 8', 'Celana 7', 'Rok 7', 'Sepatu 30', 'BUKU TULIS', 'TAS SEKOLAH'];

    public function test_template_per_sekolah_diisi_lalu_diimport_tanpa_data_siswa(): void
    {
        $admin = $this->admin(izin: ['view.customer_orders', 'create.customer_orders', 'edit.customer_orders']);
        $respon = $this->actingAs($admin)->get(route('customer_orders.import.template', ['format' => 'sekolah']))->assertOk();
        $this->assertStringContainsString('per_sekolah', $respon->headers->get('Content-Disposition'));
        $buku = IOFactory::load($respon->baseResponse->getFile()->getPathname());
        $this->assertSame(['Order Sekolah', 'Petunjuk', 'Referensi Sekolah', 'Referensi Barang'], $buku->getSheetNames());
        $sheet = $buku->getSheetByName('Order Sekolah');
        $this->assertSame(self::JUDUL_SEKOLAH, $this->baris($sheet, 1));

        $this->tulis($sheet, 2, [1, 'SD NEGERI ALFA 1', 2, 1, null, 2, 1, 2, 1, 3, 3, 3]);
        $this->tulis($sheet, 3, [2, 'SD NEGERI BETA 2', 1, 1, null, null, null, null, null, null, null, 2]);

        $hasil = $this->pratinjau($admin, $this->simpanBuku($buku));
        $this->assertSame('sekolah', $hasil['format']);
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame([], $hasil['peringatan']);
        $this->assertSame([2, 17], [$hasil['jumlah']['order'], $hasil['jumlah']['qty']]);
        $this->actingAs($admin)->get(route('customer_orders.import'))->assertSee('Format per sekolah');

        $this->simpan($admin, $hasil)->assertRedirect(route('customer_orders.index'))->assertSessionHas('success');

        $alfa = CustomerOrder::where('customer_id', $this->alfa->id)->sole();
        $this->assertSame([2, 1, 3, 15], [(int) $alfa->jumlah_pria, (int) $alfa->jumlah_wanita, (int) $alfa->jumlah_siswa, (int) $alfa->jumlah_qty]);
        $this->assertSame(['ATK-01' => 3, 'BJU-07' => 2, 'BJU-08' => 1, 'CLN-07' => 2, 'ROK-07' => 1, 'SPT-30' => 3, 'TAS-01' => 3], $this->qty($alfa));
        $this->assertSame(['TAS-01' => 2], $this->qty(CustomerOrder::where('customer_id', $this->beta->id)->sole()));
        $this->assertSame(0, CustomerOrderSiswa::count());
        $this->assertSame(0, Siswa::count());

        // Tanpa Data Siswa: tombol Ukuran Siswa tidak muncul, order tetap bisa diubah lewat Ubah.
        $this->actingAs($admin)->get(route('customer_orders.show', $alfa->id))->assertOk()
            ->assertDontSee(route('customer_orders.ukuran_siswa.edit', $alfa->id))->assertSee(route('customer_orders.edit', $alfa->id));
    }

    public function test_format_per_sekolah_kesalahan_dan_peringatan(): void
    {
        $admin = $this->admin();

        $hasil = $this->pratinjau($admin, $this->file(['Nama Sekolah', 'Siswa L', 'Siswa P', 'Baju 7', 'BARANG X'], [['SD NEGERI ALFA 1', 1, 1, 2, 1]]));
        $this->assertSame('sekolah', $hasil['format']);
        $this->assertStringStartsWith('Kolom tidak dikenali: "BARANG X".', $hasil['kesalahan'][0]['pesan']);

        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL_SEKOLAH, [
            [1, 'SD NEGERI ALFA 1', 2, 1, null, 5, null, 3, null, null, null, 3],
            [2, 'SD NEGERI TIDAK ADA', 1, 1, null, 1],
            [3, 'SD NEGERI ALFA 1', 1, 1, null, 1],
            [4, 'SD NEGERI BETA 2', null, null, null, null, null, null, null, null, null, '2,5'],
            [5, 'SD NEGERI BETA 2', 1, 1],
            [null, 'TOTAL', 5, 4, null, 6],
        ]));
        $pesan = array_column($hasil['kesalahan'], 'pesan');
        $this->assertTrue(collect($pesan)->contains(fn ($p) => str_starts_with($p, 'Sekolah "SD NEGERI TIDAK ADA" tidak ditemukan di proyek ini.')));
        $this->assertContains('Sekolah ini sudah ada di baris 2. Satu sekolah satu baris.', $pesan);
        $this->assertContains('Qty TAS SEKOLAH "2,5" harus angka bulat.', $pesan);
        $this->assertContains('Sekolah ini sudah ada di baris 5. Satu sekolah satu baris.', $pesan);
        $this->assertSame(['Baris total dilewati.'], array_column($hasil['dilewati'], 'pesan'));

        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL_SEKOLAH, [
            [1, 'SD NEGERI ALFA 1', 2, 1, null, 5, null, 3, null, null, null, 3],
            [2, 'SD NEGERI BETA 2', null, null, null, null, null, null, null, null, null, 2],
        ]));
        $this->assertSame([], $hasil['kesalahan']);
        $this->assertSame([
            'Qty ukuran baju (5) lebih banyak dari jumlah siswa (3).',
            'Qty ukuran celana (3) lebih banyak dari jumlah siswa L (2).',
            'Jumlah siswa belum diisi (Siswa L/P atau Jumlah Siswa), jadi jumlah siswa order 0.',
        ], array_column($hasil['peringatan'], 'pesan'));

        $hasil = $this->pratinjau($admin, $this->file(self::JUDUL_SEKOLAH, [[1, 'SD NEGERI ALFA 1', 2, 1]]));
        $this->assertSame(['Tidak ada barang yang dipesan untuk sekolah ini.'], array_column($hasil['kesalahan'], 'pesan'));
    }

    public function test_file_rekap_barang_bisa_dipakai_untuk_cocokkan_per_sekolah(): void
    {
        $admin = $this->admin(izin: ['view.customer_orders', 'create.customer_orders', 'edit.customer_orders']);
        $this->simpan($admin, $this->pratinjau($admin, $this->file(self::JUDUL, [
            [1, 'SD NEGERI ALFA 1', 'AHMAD', 'L', '7', '7', null, '30', 1, 1],
            [2, 'SD NEGERI ALFA 1', 'CITRA', 'P', '8', null, '7', '30', null, 1],
        ])));

        $rekap = $this->actingAs($admin)->get(route('customer_orders.rekap_barang'))->assertOk()->baseResponse->getFile()->getPathname();
        $berkas = new UploadedFile($rekap, 'rekap.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $hasil = $this->actingAs($admin)->post(route('customer_orders.cocokkan.proses'), ['file' => $berkas])->assertOk()->viewData('hasil');

        $this->assertSame('sekolah', $hasil['baca']['format']);
        $this->assertSame([], $hasil['baca']['kesalahan']);
        $this->assertSame(1, $hasil['jumlah']['cocok']);
        $this->assertSame(0, $hasil['jumlah']['beda']);
        $this->assertSame([], $hasil['sekolah'][0]['siswa'], 'File per sekolah tidak membandingkan daftar siswa.');
    }

    public function test_tanpa_izin_tambah_order_tidak_bisa_import(): void
    {
        $user = $this->admin(izin: ['view.customer_orders']);
        $this->actingAs($user)->get(route('customer_orders.import'))->assertForbidden();
        $this->actingAs($user)->get(route('customer_orders.import.template'))->assertForbidden();
    }

    public function test_pembacaan_sel(): void
    {
        $this->assertSame([1234, null], ImportOrderSekolah::bilangan('1.234'));
        $this->assertSame([3, null], ImportOrderSekolah::bilangan(3.0));
        $this->assertSame([0, null], ImportOrderSekolah::bilangan(null));
        $this->assertSame([0, '"2,5" harus angka bulat.'], ImportOrderSekolah::bilangan('2,5'));
        $this->assertNotNull(ImportOrderSekolah::bilangan('-1')[1]);
        $this->assertNotNull(ImportOrderSekolah::bilangan('dua')[1]);

        $this->assertTrue(ImportOrderSekolah::centang('1'));
        $this->assertTrue(ImportOrderSekolah::centang('✓'));
        $this->assertFalse(ImportOrderSekolah::centang('0'));
        $this->assertFalse(ImportOrderSekolah::centang(null));
        $this->assertNull(ImportOrderSekolah::centang('mungkin'));

        $this->assertSame('7', ImportOrderSekolah::ukuran('UK. 7'));
        $this->assertSame('XL', ImportOrderSekolah::ukuran(' xl '));
        $this->assertNull(ImportOrderSekolah::ukuran('-'));
        $this->assertSame('L', ImportOrderSekolah::jenisKelamin('Laki-laki'));
        $this->assertSame('P', ImportOrderSekolah::jenisKelamin('perempuan'));
    }

    // ------------------------------------------------------------------ bantuan

    private function admin(?int $proyekId = null, array $izin = ['view.customer_orders', 'create.customer_orders']): User
    {
        $user = User::forceCreate([
            'name' => 'Admin Order',
            'username' => uniqid('admin_'),
            'email' => uniqid('admin') . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
            'proyek_id' => $proyekId ?? $this->proyek->id,
        ]);
        foreach ($izin as $nama) {
            $user->givePermissionTo(Permission::findOrCreate($nama, 'web'));
        }

        return $user;
    }

    private function unduhTemplate(User $user): Spreadsheet
    {
        $respon = $this->actingAs($user)->get(route('customer_orders.import.template'));
        $respon->assertOk();

        return IOFactory::load($respon->baseResponse->getFile()->getPathname());
    }

    private function baris(Worksheet $sheet, int $nomor): array
    {
        return array_values(array_filter($sheet->toArray(null, false, false, false)[$nomor - 1], fn ($v) => $v !== null));
    }

    /** @return array<string, int> kode barang => qty */
    private function qty(CustomerOrder $order): array
    {
        return $order->barangs()->with('barang')->get()->mapWithKeys(fn ($i) => [$i->barang->kode_barang => (int) $i->qty])->sortKeys()->all();
    }

    /** Unggah file ke pratinjau, lalu kembalikan hasil pemeriksaan yang ditampilkan halaman import. */
    private function pratinjau(User $user, UploadedFile $file): array
    {
        $this->actingAs($user)->post(route('customer_orders.import.pratinjau'), ['file' => $file])
            ->assertRedirect(route('customer_orders.import'));

        $respon = $this->actingAs($user)->get(route('customer_orders.import'));
        $respon->assertOk()->assertSee('Pratinjau');

        return $respon->viewData('hasil');
    }

    private function simpan(User $user, array $hasil)
    {
        return $this->actingAs($user)->post(route('customer_orders.import.simpan'), [
            'token' => session('import_order_sekolah')['token'],
            'sidik' => $hasil['sidik'],
        ]);
    }

    /** File impor buatan sendiri: sheet Data Siswa dengan judul dan baris yang diberikan. */
    private function file(array $judul, array $baris): UploadedFile
    {
        $buku = new Spreadsheet();
        $sheet = $buku->getActiveSheet()->setTitle('Data Siswa');
        $this->tulis($sheet, 1, $judul);
        foreach ($baris as $i => $isi) {
            $this->tulis($sheet, $i + 2, $isi);
        }

        return $this->simpanBuku($buku);
    }

    private function tulis(Worksheet $sheet, int $baris, array $nilai): void
    {
        foreach (array_values($nilai) as $k => $v) {
            if ($v === null) {
                continue;
            }
            $sel = Coordinate::stringFromColumnIndex($k + 1) . $baris;
            $sheet->setCellValueExplicit($sel, $v, is_int($v) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
        }
    }

    private function simpanBuku(Spreadsheet $buku): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'order') . '.xlsx';
        (new Xlsx($buku))->save($path);

        return new UploadedFile($path, 'order-sekolah.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
