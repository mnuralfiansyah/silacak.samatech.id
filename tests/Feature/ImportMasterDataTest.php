<?php

namespace Tests\Feature;

use App\Models\Ekspedisi;
use App\Models\Gudang;
use App\Models\KategoriBarang;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Kurir;
use App\Models\Penyedia;
use App\Models\Permission;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportMasterDataTest extends TestCase
{
    use RefreshDatabase;

    /** Semua master data yang punya import (Barang punya import sendiri). */
    private const MASTER = ['kategori_barangs', 'vendors', 'ekspedisis', 'kurirs', 'customers', 'siswas', 'gudangs', 'kotas', 'kecamatans'];

    public function test_template_setiap_master_bisa_diisi_contohnya_lalu_diimport_tanpa_error(): void
    {
        $admin = $this->user(self::MASTER);
        // Acuan untuk contoh Kurir (ekspedisi) dan Sekolah (kecamatan).
        Ekspedisi::create(['nama_ekspedisi' => 'JNE Express']);
        Kecamatan::create(['kode_kecamatan' => '63.71.03', 'nama_kecamatan' => 'Banjarmasin Barat']);
        // Beberapa migration mengisi data awal (mis. kategori barang), jadi yang dihitung adalah tambahannya.
        $model = [KategoriBarang::class, Vendor::class, Gudang::class, Kurir::class, Siswa::class];
        $awal = array_map(fn (string $m) => $m::count(), $model);

        foreach (self::MASTER as $rute) {
            $this->actingAs($admin)->get(route("{$rute}.import"))
                ->assertOk()->assertSee('Download Template');

            $respons = $this->get(route("{$rute}.template"))->assertOk();
            $buku = IOFactory::load($respons->baseResponse->getFile()->getPathname());
            $this->assertStringStartsWith('Data ', $buku->getSheet(0)->getTitle(), $rute);
            $this->assertContains('Petunjuk', $buku->getSheetNames(), $rute);

            // Isi baris 2 sheet Data dengan contoh dari sheet Petunjuk, lalu unggah file itu.
            $contoh = $this->contohDariPetunjuk($buku->getSheetByName('Petunjuk'));
            $data = $buku->getSheet(0);
            $terisi = 0;
            foreach ($data->rangeToArray('A1:' . $data->getHighestColumn() . '1')[0] as $i => $judul) {
                if (($contoh[$judul] ?? '') !== '') {
                    $data->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . '2', $contoh[$judul], DataType::TYPE_STRING);
                    $terisi++;
                }
            }
            $this->assertGreaterThan(0, $terisi, $rute);

            $this->post(route("{$rute}.import.submit"), ['file' => $this->simpan($buku)])
                ->assertRedirect(route("{$rute}.import"))
                ->assertSessionHas('success');

            $hasil = session('hasil_import');
            $this->assertSame([], $hasil['gagal'], $rute);
            $this->assertSame(1, count($hasil['dibuat']) + count($hasil['diperbarui']) + $hasil['tidak_berubah'], $rute);
        }

        foreach ($model as $i => $m) {
            $this->assertSame($awal[$i] + 1, $m::count(), $m);
        }
        $this->assertTrue(User::where('username', '6281298765432')->sole()->hasRole('kurir'));
    }

    public function test_import_mengikuti_penyedia_user_yang_login(): void
    {
        [$penyediaA, $penyediaB] = [$this->penyedia('Penyedia A'), $this->penyedia('Penyedia B')];
        $userA = $this->user(['vendors', 'kurirs'], $penyediaA->id);

        $vendorB = Vendor::create(['kode_vendor' => 'VND-B', 'nama_vendor' => 'CV Sama', 'alamat' => 'Alamat B', 'penyedia_id' => $penyediaB->id]);
        $vendorA = Vendor::create(['nama_vendor' => 'CV Milik A', 'alamat' => 'Alamat lama', 'penyedia_id' => $penyediaA->id]);

        $this->actingAs($userA)->post(route('vendors.import.submit'), ['file' => $this->excel([
            ['Kode Vendor', 'Nama Vendor', 'No WA', 'Alamat'],
            ['VND-B', 'CV Rebut Kode', null, null],
            [null, 'CV Sama', '0812-3456-7890', 'Alamat A'],
            [null, 'cv milik a', null, 'Alamat baru'],
        ])]);

        $hasil = session('hasil_import');
        $this->assertSame([[2, 'CV Rebut Kode', 'Kode Vendor "VND-B" sudah dipakai data lain.']], $hasil['gagal']);
        $this->assertSame([[3, 'CV Sama']], $hasil['dibuat']);
        $this->assertSame([[4, 'cv milik a']], $hasil['diperbarui']);

        // Vendor penyedia lain tidak tersentuh; vendor baru milik penyedia user yang login.
        $this->assertSame('Alamat B', $vendorB->fresh()->alamat);
        $baru = Vendor::where('nama_vendor', 'CV Sama')->where('penyedia_id', $penyediaA->id)->sole();
        $this->assertSame('6281234567890', $baru->no_wa);
        $this->assertSame('Alamat baru', $vendorA->fresh()->alamat);
        $this->assertSame('CV Milik A', $vendorA->fresh()->nama_vendor);

        // Kurir: hanya ekspedisi milik penyedia sendiri yang bisa dipilih.
        Ekspedisi::create(['kode_ekspedisi' => 'EKA', 'nama_ekspedisi' => 'Ekspedisi A', 'penyedia_id' => $penyediaA->id]);
        Ekspedisi::create(['nama_ekspedisi' => 'Ekspedisi B', 'penyedia_id' => $penyediaB->id]);

        $buku = IOFactory::load($this->get(route('kurirs.template'))->assertOk()->baseResponse->getFile()->getPathname());
        $this->assertSame([['Nama Ekspedisi'], ['Ekspedisi A']], $buku->getSheetByName('Referensi Ekspedisi')->toArray());
        $this->assertSame(
            "'Referensi Ekspedisi'!\$A\$2:\$A\$2",
            $buku->getSheet(0)->getDataValidation('C2')->getFormula1()
        );

        $this->post(route('kurirs.import.submit'), ['file' => $this->excel([
            ['Nama Kurir', 'No WA', 'Ekspedisi', 'Alamat', 'Password'],
            ['Kurir Satu', '0812 1111 2222', 'EKA', 'Jl. Satu', null],
            ['Kurir Dua', '081233334444', 'Ekspedisi B', null, null],
            ['Kurir Tiga', '081255556666', 'ekspedisi a', null, 'rahasia1'],
            ['Kurir Empat', '081266667777', 'Ekspedisi A', null, '123'],
        ])]);

        $hasil = session('hasil_import');
        $this->assertSame([[2, 'Kurir Satu'], [4, 'Kurir Tiga']], $hasil['dibuat']);
        $this->assertSame([
            [3, 'Kurir Dua', 'Ekspedisi "Ekspedisi B" tidak ditemukan. Tambahkan dulu di menu Ekspedisi, atau pilih dari sheet Referensi Ekspedisi.'],
            [5, 'Kurir Empat', 'Password minimal 6 karakter.'],
        ], $hasil['gagal']);

        $kurir = Kurir::where('no_wa', '6281211112222')->sole();
        $this->assertSame($penyediaA->id, $kurir->penyedia_id);
        $this->assertSame('Ekspedisi A', $kurir->ekspedisi->nama_ekspedisi);
        $akun = User::findOrFail($kurir->user_id);
        $this->assertSame('6281211112222', $akun->username);
        $this->assertTrue($akun->hasRole('kurir'));
        $this->assertTrue(Hash::check('6281211112222', $akun->password));
        $this->assertTrue(Hash::check('rahasia1', User::where('username', '6281255556666')->sole()->password));

        // Import ulang: kurir lama diperbarui, akunnya tidak diubah.
        $this->post(route('kurirs.import.submit'), ['file' => $this->excel([
            ['No WA', 'Nama Kurir', 'Ekspedisi'],
            ['6281211112222', 'Kurir Satu Baru', 'Ekspedisi A'],
        ])]);
        $this->assertSame([[2, 'Kurir Satu Baru']], session('hasil_import')['diperbarui']);
        $this->assertSame('Kurir Satu Baru', $kurir->fresh()->nama_kurir);
        $this->assertSame(2, Kurir::count());
        $this->assertSame(1, User::where('username', '6281211112222')->count());
    }

    public function test_import_siswa_menerima_template_lama_dan_tanggal_excel(): void
    {
        $penyedia = $this->penyedia('Penyedia A');
        $lain = Siswa::create(['nisn' => '0011', 'nama' => 'Siswa Lain', 'nama_lengkap' => 'Siswa Lain', 'penyedia_id' => $this->penyedia('Penyedia B')->id]);
        $user = $this->user(['siswas'], $penyedia->id);

        $tanggal = ExcelDate::PHPToExcel(new \DateTime('2012-05-21'));
        $this->actingAs($user)->post(route('siswas.import.submit'), ['file' => $this->excel([
            ['nisn', 'nama_lengkap', 'tanggal_lahir', 'ayah_pekerjaan', 'tahun_masuk', 'tinggi_badan'],
            ['0011', 'Ahmad Fauzi', $tanggal, 'Petani', '2024', '145'],
            ['0012', 'Budi', '21/05/2012', null, null, null],
            ['0013', 'Citra', 'bukan tanggal', null, null, null],
        ])])->assertSessionHas('warning');

        $hasil = session('hasil_import');
        $this->assertSame([[4, 'Citra', 'Tanggal Lahir bukan tanggal yang valid.']], $hasil['gagal']);

        // NISN sama milik penyedia lain tidak ditimpa: siswa baru dibuat untuk penyedia user ini.
        $this->assertSame('Siswa Lain', $lain->fresh()->nama_lengkap);
        $ahmad = Siswa::where('nisn', '0011')->where('penyedia_id', $penyedia->id)->sole();
        $this->assertSame('Ahmad Fauzi', $ahmad->nama);
        $this->assertSame('2012-05-21', $ahmad->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('Petani', $ahmad->pekerjaan_ayah);
        $this->assertSame(2024, $ahmad->tahun_masuk);
        $this->assertSame('2012-05-21', Siswa::where('nisn', '0012')->sole()->tanggal_lahir->format('Y-m-d'));

        // Template baru memakai judul yang mudah dibaca, dan tetap cocok saat diimport ulang.
        $this->post(route('siswas.import.submit'), ['file' => $this->excel([
            ['NISN', 'Nama Lengkap', 'Pekerjaan Ayah'],
            ['0011', 'Ahmad Fauzi', 'Nelayan'],
        ])]);
        $this->assertSame([[2, 'Ahmad Fauzi']], session('hasil_import')['diperbarui']);
        $this->assertSame('Nelayan', $ahmad->fresh()->pekerjaan_ayah);
        $this->assertSame(3, Siswa::count());
    }

    public function test_kota_dan_kecamatan_dicocokkan_lewat_kode(): void
    {
        $admin = $this->user(['kotas', 'kecamatans']);
        $kota = Kota::create(['kode_kota' => '63.71', 'nama_kota' => 'Banjarmasin']);
        Kecamatan::create(['kode_kecamatan' => '63.71.01', 'nama_kecamatan' => 'Tengah']);
        $tengahLain = Kecamatan::create(['kode_kecamatan' => '63.72.01', 'nama_kecamatan' => 'Tengah']);

        $this->actingAs($admin)->post(route('kotas.import.submit'), ['file' => $this->excel([
            ['Kode Kota', 'Nama Kota'],
            ['63.71', 'KOTA BANJARMASIN'],
            ['63.72', 'KOTA BANJARBARU'],
        ])]);
        $this->assertSame('KOTA BANJARMASIN', $kota->fresh()->nama_kota);
        $this->assertSame(2, Kota::count());

        $this->post(route('kecamatans.import.submit'), ['file' => $this->excel([
            ['Kode Kecamatan', 'Nama Kecamatan'],
            [null, 'Tengah'],
            ['63.72.01', 'Banjarbaru Tengah'],
        ])]);
        $this->assertSame([[2, 'Tengah', 'Ada 2 data bernama "Tengah"; isi kolom Kode Kecamatan supaya bisa dibedakan.']], session('hasil_import')['gagal']);
        $this->assertSame('Banjarbaru Tengah', $tengahLain->fresh()->nama_kecamatan);
        $this->assertSame(2, Kecamatan::count());
    }

    public function test_file_yang_salah_ditolak_tanpa_menyimpan_apa_pun(): void
    {
        $admin = $this->user(['gudangs']);

        $this->actingAs($admin)->post(route('gudangs.import.submit'), ['file' => $this->excel([
            ['Lokasi', 'Kapasitas'],
        ], [['Deskripsi'], ['Gudang tanpa nama']])])
            ->assertRedirect(route('gudangs.import'))
            ->assertSessionHas('error', fn (?string $pesan) => str_contains((string) $pesan, 'Kolom "Nama Gudang" tidak ditemukan'));

        $this->post(route('gudangs.import.submit'), ['file' => $this->excel([['Nama Gudang', 'Deskripsi']])])
            ->assertSessionHas('warning', fn (?string $pesan) => str_contains((string) $pesan, 'Tidak ada data yang diimport'))
            ->assertSessionMissing('hasil_import');

        $rusak = UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan file excel');
        $this->post(route('gudangs.import.submit'), ['file' => $rusak])
            ->assertSessionHas('error', fn (?string $pesan) => str_starts_with((string) $pesan, 'File tidak bisa dibaca'));
        $this->post(route('gudangs.import.submit'), ['file' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Gudang::count());
    }

    public function test_import_butuh_izin_tambah_dan_template_cukup_izin_lihat(): void
    {
        $pembaca = User::forceCreate([
            'name' => 'Pembaca', 'username' => 'pembaca', 'email' => 'pembaca@uji.test',
            'password' => bcrypt('rahasia'), 'email_verified_at' => now(),
        ]);
        $pembaca->givePermissionTo(Permission::findOrCreate('view.vendors', 'web'));

        $this->actingAs($pembaca)->get(route('vendors.index'))->assertOk()
            ->assertSee(route('vendors.template'))->assertDontSee(route('vendors.import'));
        $this->get(route('vendors.template'))->assertOk();
        $this->get(route('vendors.import'))->assertForbidden();
        $this->post(route('vendors.import.submit'))->assertForbidden();

        $this->actingAs($this->user(['vendors']))->get(route('vendors.index'))->assertOk()
            ->assertSee(route('vendors.import'));
    }

    /** @return array<string, string> judul kolom => contoh */
    private function contohDariPetunjuk($sheet): array
    {
        $contoh = [];
        $mulai = false;
        foreach ($sheet->toArray(null, false, false, false) as $baris) {
            if ($mulai && filled($baris[0] ?? null)) {
                $contoh[$baris[0]] = (string) ($baris[3] ?? '');
            }
            $mulai = $mulai || (($baris[0] ?? null) === 'Kolom' && ($baris[1] ?? null) === 'Wajib');
        }

        return $contoh;
    }

    /** @param list<string> $rute */
    private function user(array $rute, ?int $penyediaId = null): User
    {
        $user = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => uniqid('admin_'),
            'email' => uniqid('admin') . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
            'penyedia_id' => $penyediaId,
        ]);

        foreach ($rute as $r) {
            foreach (['view', 'create'] as $aksi) {
                $user->givePermissionTo(Permission::findOrCreate("{$aksi}.{$r}", 'web'));
            }
        }

        return $user;
    }

    private function penyedia(string $nama): Penyedia
    {
        return Penyedia::create(['nama_penyedia' => $nama, 'jenis' => 'penyedia']);
    }

    /** @param list<list<mixed>> ...$sheets baris setiap sheet; sel string ditulis sebagai teks */
    private function excel(array ...$sheets): UploadedFile
    {
        $buku = new Spreadsheet();
        $buku->removeSheetByIndex(0);
        foreach ($sheets as $n => $rows) {
            $sheet = $buku->createSheet();
            $sheet->setTitle('Sheet' . ($n + 1));
            foreach ($rows as $i => $row) {
                foreach (array_values($row) as $j => $nilai) {
                    if ($nilai !== null) {
                        $sheet->setCellValueExplicit(
                            Coordinate::stringFromColumnIndex($j + 1) . ($i + 1),
                            $nilai,
                            is_string($nilai) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC
                        );
                    }
                }
            }
        }

        return $this->simpan($buku);
    }

    private function simpan(Spreadsheet $buku): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'master') . '.xlsx';
        (new Xlsx($buku))->save($path);

        return new UploadedFile($path, 'import.xlsx', null, null, true);
    }
}
