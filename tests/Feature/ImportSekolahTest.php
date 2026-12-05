<?php

namespace Tests\Feature;

use App\Imports\Master\SekolahImport;
use App\Models\Customer;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Permission;
use App\Models\Provinsi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportSekolahTest extends TestCase
{
    use RefreshDatabase;

    /** Judul kolom persis seperti file DAFTAR PENGIRIMAN BANJARMASIN.xlsx. */
    private const JUDUL_DAFTAR_PENGIRIMAN = [
        'No', 'Nama Sekolah', 'Kecamatan', 'Klaster area (indikatif)', 'Alamat Sekolah', 'Jumlah Siswa',
        'PIC Kepala Sekolah', 'HP PIC', 'Guru / Operator', 'HP Guru / Operator', 'Google Maps (pencarian)',
        'Catatan', 'Kode Zona',
    ];

    private Provinsi $kalsel;

    private Kota $banjarmasin;

    private Kecamatan $barat;

    private Kecamatan $utara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kalsel = Provinsi::create(['kode_propinsi' => '63', 'nama_provinsi' => 'Kalimantan Selatan']);
        $this->banjarmasin = Kota::create(['kode_kota' => '63.71', 'nama_kota' => 'KOTA BANJARMASIN']);
        $this->barat = Kecamatan::create(['kode_kecamatan' => '63.71.03', 'nama_kecamatan' => 'Banjarmasin Barat']);
        $this->utara = Kecamatan::create(['kode_kecamatan' => '63.71.04', 'nama_kecamatan' => 'Banjarmasin Utara']);
    }

    public function test_file_daftar_pengiriman_bisa_diimport_apa_adanya(): void
    {
        $file = $this->fileExcel([
            'Ringkasan' => [
                ['Kecamatan', 'Sekolah', 'Siswa/Paket', 'Kode Zona'],
                ['Banjarmasin Barat', 3, 88, 'BJM-01'],
            ],
            'Daftar Pengiriman' => [
                self::JUDUL_DAFTAR_PENGIRIMAN,
                [1, 'SD NEGERI BASIRIH 3', 'Banjarmasin Barat', 'BASIRIH', 'Jl. Banyiur Dalam RT 16', 43, 'Armini, S.Pd', '+6282255998834', 'Haris Fadilah,S.Kep', '+6281278628493', 'https://www.google.com/maps/search/?api=1&query=SD+NEGERI+BASIRIH+3', null, 'BJM-01'],
                [2, 'SD NEGERI BELITUNG SELATAN 1', 'Banjarmasin Barat', 'BELITUNG SELATAN', 'Jl. Pembangunan 1', 27, 'Emha Ridha Ramadhani, S.Pd', '+6285751051450', null, null, null, null, 'BJM-01'],
                // Kepala sekolah yang sama memegang dua sekolah: nomornya sudah dipakai akun sekolah di atas.
                [3, 'SD NEGERI BELITUNG SELATAN 2', 'Banjarmasin Barat', 'BELITUNG SELATAN', 'Jl. Pembangunan I/Manyapa', 18, 'Emha Ridha Ramadhani, S.Pd', '+6285751051450', null, null, null, null, 'BJM-01'],
                [4, 'SD NEGERI TELAGA BIRU 5', 'banjarmasin utara', 'TELAGA BIRU', 'Jl. Telaga Biru', 20, 'Kepala TB5', "+6285753918736 / '+6285824424918", 'Daru / Maulina', "+6282156183550 / '089665334049", null, 'Konfirmasi lokasi.', 'bjm-05'],
                [5, 'SD NEGERI ANTAH BERANTAH', 'Banjarmasin Entah', 'ENTAH', 'Jl. Entah', 10, 'Kepala Entah', '081255500001', null, null, null, null, 'BJM-09'],
                [6, 'SD NEGERI JUMLAH SALAH', 'Banjarmasin Barat', 'BASIRIH', 'Jl. Salah', 'banyak', 'Kepala Salah', '081255500002', null, null, null, null, 'BJM-01'],
                ['TOTAL', null, null, null, null, '=SUM(F2:F7)'],
            ],
        ]);

        $admin = $this->admin();
        $this->actingAs($admin)
            ->post(route('customers.import.submit'), ['file' => $file])
            ->assertRedirect(route('customers.import'))
            ->assertSessionHas('warning');

        $hasil = session('hasil_import');
        $this->assertCount(5, $hasil['dibuat']);
        $this->assertSame([[7, 'SD NEGERI JUMLAH SALAH', 'Jumlah Siswa harus berupa angka bulat.']], $hasil['gagal']);
        $this->assertSame(5, Customer::count());

        $basirih = Customer::where('nama_customer', 'SD NEGERI BASIRIH 3')->sole();
        $this->assertSame('6282255998834', $basirih->no_wa);
        $this->assertSame('Armini, S.Pd', $basirih->nama_kepala_sekolah);
        $this->assertSame('6282255998834', $basirih->no_wa_kepala_sekolah);
        $this->assertSame('Haris Fadilah,S.Kep', $basirih->nama_operator);
        $this->assertSame('6281278628493', $basirih->no_wa_operator);
        $this->assertSame(43, $basirih->jumlah_siswa);
        $this->assertSame('BJM-01', $basirih->kode_zona);
        $this->assertSame('BASIRIH', $basirih->klaster_area);
        $this->assertSame('Jl. Banyiur Dalam RT 16', $basirih->alamat);
        $this->assertStringStartsWith('https://www.google.com/maps/search/', $basirih->link_google_maps);
        $this->assertSame($this->barat->id, $basirih->kecamatan_id);
        $this->assertSame($this->banjarmasin->id, $basirih->kota_id);
        $this->assertSame($this->kalsel->id, $basirih->provinsi_id);

        // Akun login seperti form Tambah Sekolah: username = password = nomor WA format 62.
        $akun = User::where('customer_id', $basirih->id)->sole();
        $this->assertSame('6282255998834', $akun->username);
        $this->assertTrue($akun->hasRole('sekolah'));
        $this->assertTrue(Hash::check('6282255998834', $akun->password));

        // Dua nomor di HP PIC: nomor pertama untuk kepala sekolah, nomor kedua masuk catatan.
        $telagaBiru = Customer::where('nama_customer', 'SD NEGERI TELAGA BIRU 5')->sole();
        $this->assertSame('6285753918736', $telagaBiru->no_wa_kepala_sekolah);
        $this->assertSame('Konfirmasi lokasi.; HP PIC lain: 6285824424918', $telagaBiru->catatan);
        $this->assertSame('6282156183550 / 6289665334049', $telagaBiru->no_wa_operator);
        $this->assertSame('BJM-05', $telagaBiru->kode_zona);
        $this->assertSame($this->utara->id, $telagaBiru->kecamatan_id);

        // Kecamatan tidak dikenal: sekolah tetap tersimpan tanpa wilayah, dan dilaporkan.
        $entah = Customer::where('nama_customer', 'SD NEGERI ANTAH BERANTAH')->sole();
        $this->assertNull($entah->kecamatan_id);
        $this->assertNull($entah->kota_id);
        $this->assertContains(
            [6, 'SD NEGERI ANTAH BERANTAH', 'Kecamatan "Banjarmasin Entah" tidak ditemukan di master kecamatan.'],
            $hasil['peringatan']
        );

        // Nomor yang sudah dipakai: sekolah tersimpan, akunnya dilewati.
        $this->assertCount(4, $hasil['akun_dibuat']);
        $this->assertSame(
            [[4, 'SD NEGERI BELITUNG SELATAN 2', '6285751051450', 'nomor sudah dipakai akun SD NEGERI BELITUNG SELATAN 1']],
            $hasil['akun_dilewati']
        );
        $belitung2 = Customer::where('nama_customer', 'SD NEGERI BELITUNG SELATAN 2')->sole();
        $this->assertFalse(User::where('customer_id', $belitung2->id)->exists());

        $this->get(route('customers.import'))
            ->assertOk()
            ->assertSee('Hasil Import')
            ->assertSee('SD NEGERI JUMLAH SALAH')
            ->assertSee('nomor sudah dipakai akun SD NEGERI BELITUNG SELATAN 1');
    }

    public function test_import_ulang_memperbarui_tanpa_dobel_dan_sel_kosong_tidak_menghapus_data(): void
    {
        $lama = Customer::create([
            'nama_customer' => 'SD NEGERI BASIRIH 3',
            'npsn' => '30300001',
            'no_wa' => '6281111111111',
            'alamat' => 'Alamat lama',
            'catatan' => 'Jangan hilang',
        ]);

        $file = fn () => $this->fileExcel(['Daftar Pengiriman' => [
            self::JUDUL_DAFTAR_PENGIRIMAN,
            [1, 'sd negeri  basirih 3', 'Banjarmasin Barat', 'BASIRIH', 'Alamat baru', 50, 'Armini, S.Pd', '+6282255998834', null, null, null, null, 'BJM-01'],
        ]]);

        $this->actingAs($this->admin())
            ->post(route('customers.import.submit'), ['file' => $file()])
            ->assertSessionHas('success');

        $this->assertSame(1, Customer::count());
        $lama->refresh();
        $this->assertSame('Alamat baru', $lama->alamat);
        $this->assertSame(50, $lama->jumlah_siswa);
        $this->assertSame('Jangan hilang', $lama->catatan);
        $this->assertSame('6281111111111', $lama->no_wa, 'No WA sekolah (username akun) tidak diganti HP PIC');
        $this->assertSame('SD NEGERI BASIRIH 3', $lama->nama_customer);
        $this->assertSame($this->barat->id, $lama->kecamatan_id);
        $this->assertCount(1, session('hasil_import')['diperbarui']);
        $this->assertSame([], session('hasil_import')['akun_dibuat'], 'Sekolah lama tidak dibuatkan akun');

        $this->post(route('customers.import.submit'), ['file' => $file()]);
        $this->assertSame(1, Customer::count());
        $this->assertSame(1, session('hasil_import')['tidak_berubah']);
    }

    public function test_file_tanpa_kolom_nama_sekolah_ditolak(): void
    {
        $file = $this->fileExcel(['Sheet1' => [['Kecamatan', 'Sekolah'], ['Banjarmasin Barat', 3]]]);

        $this->actingAs($this->admin())
            ->post(route('customers.import.submit'), ['file' => $file])
            ->assertRedirect(route('customers.import'))
            ->assertSessionHas('error', fn (string $pesan) => str_contains($pesan, 'Kolom "Nama Sekolah" tidak ditemukan'));

        $this->assertSame(0, Customer::count());
    }

    public function test_template_bisa_diunduh_lalu_diisi_dan_diimport(): void
    {
        $admin = $this->admin();
        $respons = $this->actingAs($admin)->get(route('customers.template'))->assertOk();

        $import = new SekolahImport();
        $buku = IOFactory::load($respons->baseResponse->getFile()->getPathname());
        $this->assertSame(['Data Sekolah', 'Petunjuk', 'Referensi Kecamatan'], $buku->getSheetNames());
        $sheet = $buku->getSheetByName('Data Sekolah');
        $judul = $sheet->rangeToArray('A1:' . Coordinate::stringFromColumnIndex(count($import->kolom())) . '1')[0];
        $this->assertSame($import->judulTemplate(), $judul);

        // Kolom No WA Sekolah ada di template: dipakai untuk akun, bukan HP PIC.
        $baris = array_combine(array_keys($import->kolom()), array_fill(0, count($import->kolom()), null));
        $baris['nama_customer'] = 'SMP NEGERI 1 BANJARMASIN';
        $baris['npsn'] = '30304001';
        $baris['no_wa'] = '0811500100';
        $baris['kecamatan'] = 'Banjarmasin Barat';
        $baris['kota'] = 'Banjarmasin';
        $baris['nama_kepala_sekolah'] = 'Kepala SMP 1';
        $baris['no_wa_kepala_sekolah'] = '081255500003';

        $this->post(route('customers.import.submit'), [
            'file' => $this->fileExcel(['Data Sekolah' => [$judul, array_values($baris)]]),
        ])->assertSessionHas('success');

        $smp = Customer::where('npsn', '30304001')->sole();
        $this->assertSame('62811500100', $smp->no_wa);
        $this->assertSame('6281255500003', $smp->no_wa_kepala_sekolah);
        $this->assertSame($this->banjarmasin->id, $smp->kota_id);
        $this->assertSame('62811500100', User::where('customer_id', $smp->id)->sole()->username);
    }

    public function test_import_butuh_izin_tambah_sekolah(): void
    {
        $pembaca = $this->user(['view.customers']);

        $this->actingAs($pembaca)->get(route('customers.index'))->assertOk()->assertDontSee('Import Excel');
        $this->get(route('customers.import'))->assertForbidden();
        $this->post(route('customers.import.submit'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('customers.index'))->assertOk()->assertSee('Import Excel');
    }

    public function test_form_edit_menyimpan_data_pengiriman(): void
    {
        $sekolah = Customer::create(['nama_customer' => 'SD NEGERI BASIRIH 3', 'no_wa' => '6282255998834']);

        $this->actingAs($this->admin())
            ->put(route('customers.update', $sekolah), [
                'nama_customer' => 'SD NEGERI BASIRIH 3',
                'no_wa' => '6282255998834',
                'npsn' => '30300001',
                'nama_kepala_sekolah' => 'Armini, S.Pd',
                'no_wa_kepala_sekolah' => '6282255998834',
                'kode_zona' => 'bjm-01',
                'klaster_area' => 'BASIRIH',
                'jumlah_siswa' => '43',
                'nama_operator' => 'Haris Fadilah',
                'no_wa_operator' => '6281278628493',
                'link_google_maps' => 'https://maps.google.com/?q=basirih',
                'catatan' => 'Lewat gang samping',
            ])
            ->assertRedirect(route('customers.index'));

        $sekolah->refresh();
        $this->assertSame('BJM-01', $sekolah->kode_zona);
        $this->assertSame(43, $sekolah->jumlah_siswa);
        $this->assertSame('Lewat gang samping', $sekolah->catatan);

        $this->get(route('customers.show', $sekolah))->assertOk()->assertSee('Buka di Google Maps')->assertSee('Lewat gang samping');
        $this->get(route('customers.edit', $sekolah))->assertOk()->assertSee('Haris Fadilah');
    }

    private function admin(): User
    {
        return $this->user(['view.customers', 'create.customers', 'edit.customers']);
    }

    private function user(array $izin): User
    {
        $user = User::forceCreate([
            'name' => 'Admin Sekolah',
            'username' => 'admin_' . count($izin) . '_' . uniqid(),
            'email' => uniqid('admin') . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);

        foreach ($izin as $nama) {
            $user->givePermissionTo(Permission::findOrCreate($nama, 'web'));
        }

        return $user;
    }

    /** @param  array<string, list<list<mixed>>>  $sheets  judul sheet => baris */
    private function fileExcel(array $sheets): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($sheets as $judul => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($judul);
            foreach ($rows as $i => $row) {
                foreach (array_values($row) as $j => $nilai) {
                    if ($nilai === null) {
                        continue;
                    }
                    $sel = Coordinate::stringFromColumnIndex($j + 1) . ($i + 1);
                    if (is_string($nilai) && str_starts_with($nilai, '=')) {
                        $sheet->setCellValue($sel, $nilai);
                    } else {
                        $sheet->setCellValueExplicit($sel, $nilai, is_int($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                    }
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'sekolah') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'DAFTAR PENGIRIMAN.xlsx', null, null, true);
    }
}
