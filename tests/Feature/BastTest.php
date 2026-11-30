<?php

namespace Tests\Feature;

use App\Models\Bast;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BastTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $kotaBogor;

    private int $kotaDepok;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Role::findOrCreate('superadmin', 'web');
        $this->admin = $this->buatUser('admin_bast');
        $this->admin->assignRole('superadmin');

        $this->kotaBogor = DB::table('kotas')->insertGetId(['nama_kota' => 'Kab. Bogor', 'created_at' => now(), 'updated_at' => now()]);
        $this->kotaDepok = DB::table('kotas')->insertGetId(['nama_kota' => 'Kota Depok', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_izin_view_membuka_daftar_dan_menu_tetapi_tidak_bisa_menambah(): void
    {
        $pembaca = $this->userDenganIzin('view.basts');

        $this->actingAs($pembaca)->get(route('basts.index'))
            ->assertOk()
            ->assertSee('Serah Terima BAST')
            ->assertSee('Total Jumlah Sekolah')
            ->assertDontSee(route('basts.create'));
        $this->get(route('basts.create'))->assertForbidden();
        $this->get(route('basts.sekolah'))->assertForbidden();

        $this->assertStringContainsString('Serah Terima BAST', view('layouts.menu')->render());

        $tanpaIzin = $this->userDenganIzin('view.laporan_progres');
        $this->actingAs($tanpaIzin)->get(route('basts.index'))->assertForbidden();
    }

    public function test_tambah_bast_untuk_banyak_sekolah_beserta_dokumen(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);

        $this->actingAs($this->admin)->get(route('basts.create'))
            ->assertOk()
            ->assertSee('Pilih Sekolah')
            ->assertSee('Kab. Bogor');

        $this->post(route('basts.store'), $this->isian([$a, $b]))
            ->assertRedirect(route('basts.index'))
            ->assertSessionHasNoErrors();

        $bast = Bast::with(['customers', 'dokumens'])->sole();
        $this->assertEqualsCanonicalizing([$a, $b], $bast->customers->pluck('id')->all());
        $this->assertSame('Bu Siti', $bast->diterima_oleh);
        $this->assertSame('09:30', $bast->jam_singkat);
        $this->assertSame($this->admin->id, $bast->created_by);
        $dokumen = $bast->dokumens->sole();
        $this->assertSame('bast.pdf', $dokumen->nama);
        $this->assertSame('pdf', $dokumen->jenis);
        $this->assertSame($this->admin->id, $dokumen->created_by);
        Storage::disk('public')->assertExists($dokumen->path);

        $this->get(route('basts.index'))
            ->assertOk()
            ->assertSee('10-10-2026, 09:30 WIB')
            ->assertSee('bast.pdf')
            ->assertSee('Detail')
            ->assertSeeInOrder(['Total Jumlah Sekolah', '2']);

        $this->get(route('basts.show', $bast->id))->assertOk()->assertSee('SDN 1 Sukamaju')->assertSee('Bu Siti')->assertSee('Dokumen BAST (1)');
        $this->get(route('basts.dokumen', [$bast->id, $dokumen->id]))->assertOk();
    }

    public function test_tambah_bast_dengan_banyak_dokumen_pdf_dan_foto(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);

        $this->actingAs($this->admin)->get(route('basts.create'))
            ->assertOk()
            ->assertSee('name="dokumen[]"', false)
            ->assertSee('maks. 5 MB per file · maks. 10 file');

        $isian = $this->isian([$a]);
        $isian['dokumen'] = [
            UploadedFile::fake()->create('BAST hal 1.jpg', 300, 'image/jpeg'),
            UploadedFile::fake()->create('tanda-terima.pdf', 120, 'application/pdf'),
            UploadedFile::fake()->create('lampiran.png', 80, 'image/png'),
        ];
        $this->post(route('basts.store'), $isian)->assertRedirect(route('basts.index'))->assertSessionHasNoErrors();

        $dokumens = Bast::sole()->dokumens;
        $this->assertSame(['BAST hal 1.jpg', 'tanda-terima.pdf', 'lampiran.png'], $dokumens->pluck('nama')->all());
        $this->assertSame([1, 2, 3], $dokumens->pluck('urutan')->all());
        $this->assertSame(['gambar', 'pdf', 'gambar'], $dokumens->pluck('jenis')->all());
        $this->assertSame(300 * 1024, $dokumens[0]->ukuran);
        Storage::disk('public')->assertCount('media/bast', 3);

        $this->get(route('basts.index'))->assertOk()->assertSee('BAST hal 1.jpg')->assertSee('+2 file');
        $this->get(route('basts.show', Bast::sole()->id))->assertOk()
            ->assertSee('Dokumen BAST (3)')
            ->assertSeeInOrder(['BAST hal 1.jpg', 'tanda-terima.pdf', 'lampiran.png']);
    }

    public function test_validasi_dokumen_per_file_dan_jumlah_maksimal(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $isian = $this->isian([$a]);

        $isian['dokumen'] = [
            UploadedFile::fake()->create('rekap.xlsx', 20, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
            UploadedFile::fake()->create('benar.pdf', 100, 'application/pdf'),
        ];
        $this->actingAs($this->admin)->from(route('basts.create'))
            ->post(route('basts.store'), $isian)
            ->assertRedirect(route('basts.create'))
            ->assertSessionHasErrors([
                'dokumen.0' => 'rekap.xlsx harus berupa PDF, JPG, atau PNG.',
                'dokumen.1' => 'Ukuran besar.pdf maksimal 5 MB.',
            ])
            ->assertSessionDoesntHaveErrors('dokumen.2');

        $isian['dokumen'] = array_map(
            fn ($i) => UploadedFile::fake()->create("hal-{$i}.pdf", 10, 'application/pdf'),
            range(1, 11)
        );
        $this->from(route('basts.create'))
            ->post(route('basts.store'), $isian)
            ->assertSessionHasErrors(['dokumen' => 'Maksimal 10 dokumen per BAST.']);

        $this->assertSame(0, Bast::count());
        Storage::disk('public')->assertDirectoryEmpty('media/bast');
    }

    public function test_validasi_wajib_sekolah_dokumen_dan_penerima(): void
    {
        $this->actingAs($this->admin)
            ->from(route('basts.create'))
            ->post(route('basts.store'), ['tanggal_serah' => '2026-10-10', 'jam_serah' => '9:30'])
            ->assertRedirect(route('basts.create'))
            ->assertSessionHasErrors(['customer_ids', 'dokumen', 'diterima_oleh', 'jam_serah']);

        $this->assertSame(0, Bast::count());
    }

    public function test_sekolah_yang_sudah_punya_bast_tidak_bisa_dipilih_lagi(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);

        $this->actingAs($this->admin)->post(route('basts.store'), $this->isian([$a]))->assertSessionHasNoErrors();

        $this->from(route('basts.create'))
            ->post(route('basts.store'), $this->isian([$a, $b]))
            ->assertRedirect(route('basts.create'))
            ->assertSessionHasErrors('customer_ids');
        $this->assertSame(1, Bast::count());
        Storage::disk('public')->assertCount('media/bast', 1);
    }

    public function test_modal_hanya_menampilkan_sekolah_yang_belum_dipilih_dengan_filter_kota_cari_dan_per_halaman(): void
    {
        $sudahBast = $this->buatSekolah('SDN Sudah BAST', '1', $this->kotaBogor);
        $dicentang = $this->buatSekolah('SDN Sudah Dicentang', '2', $this->kotaBogor);
        $this->buatSekolah('SDN Bogor Belum', '3', $this->kotaBogor);
        $this->buatSekolah('SMPN Depok Belum', '4', $this->kotaDepok);
        for ($i = 10; $i < 22; $i++) {
            $this->buatSekolah("SDN Tambahan {$i}", (string) $i, $this->kotaDepok);
        }

        $this->actingAs($this->admin)->post(route('basts.store'), $this->isian([$sudahBast]))->assertSessionHasNoErrors();

        $semua = $this->getJson(route('basts.sekolah', ['kecuali' => [$dicentang], 'per_page' => 100]))->assertOk();
        $nama = collect($semua->json('data'))->pluck('nama');
        $this->assertNotContains('SDN Sudah BAST', $nama);
        $this->assertNotContains('SDN Sudah Dicentang', $nama);
        $this->assertSame(14, $semua->json('meta.total'));

        $depok = $this->getJson(route('basts.sekolah', ['kota_id' => $this->kotaDepok, 'search' => 'Depok']))->assertOk();
        $this->assertSame(['SMPN Depok Belum'], collect($depok->json('data'))->pluck('nama')->all());
        $this->assertSame('Kota Depok', $depok->json('data.0.kota'));

        $halaman = $this->getJson(route('basts.sekolah', ['per_page' => 10, 'page' => 2]))->assertOk();
        $this->assertSame(2, $halaman->json('meta.last_page'));
        $this->assertCount(5, $halaman->json('data'));

        // Per halaman di luar pilihan kembali ke 10.
        $this->assertSame(10, $this->getJson(route('basts.sekolah', ['per_page' => 7]))->json('meta.per_page'));

        // Saat edit, sekolah milik BAST itu sendiri tetap muncul.
        $bast = Bast::sole();
        $edit = $this->getJson(route('basts.sekolah', ['bast_id' => $bast->id, 'search' => 'Sudah BAST']));
        $this->assertSame(['SDN Sudah BAST'], collect($edit->json('data'))->pluck('nama')->all());
    }

    public function test_edit_bisa_mengganti_sekolah_tanpa_menyentuh_dokumen_lalu_hapus_dan_tambah_dokumen(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);
        $isian = $this->isian([$a]);
        $isian['dokumen'][] = UploadedFile::fake()->create('foto-serah.jpg', 200, 'image/jpeg');
        $this->actingAs($this->admin)->post(route('basts.store'), $isian)->assertSessionHasNoErrors();
        $bast = Bast::sole();
        [$pdfLama, $fotoLama] = $bast->dokumens->all();

        $this->get(route('basts.edit', $bast->id))->assertOk()
            ->assertSee('SDN 1 Sukamaju')
            ->assertSee('bast.pdf')
            ->assertSee('foto-serah.jpg');

        $isian = $this->isian([$a, $b]);
        unset($isian['dokumen']);
        $this->put(route('basts.update', $bast->id), $isian)->assertRedirect(route('basts.index'))->assertSessionHasNoErrors();
        $this->assertSame(2, $bast->customers()->count());
        $this->assertSame([$pdfLama->id, $fotoLama->id], $bast->dokumens()->pluck('id')->all());

        // Hapus PDF lama, tambah revisi: foto lama tetap, revisi masuk di urutan berikutnya.
        $isian['hapus_dokumen'] = [$pdfLama->id];
        $isian['dokumen'] = [UploadedFile::fake()->create('bast-revisi.pdf', 50, 'application/pdf')];
        $this->put(route('basts.update', $bast->id), $isian)->assertSessionHasNoErrors();

        $sekarang = $bast->dokumens()->get();
        $this->assertSame(['foto-serah.jpg', 'bast-revisi.pdf'], $sekarang->pluck('nama')->all());
        $this->assertSame([2, 3], $sekarang->pluck('urutan')->all());
        $this->assertDatabaseMissing('bast_dokumens', ['id' => $pdfLama->id]);
        Storage::disk('public')->assertMissing($pdfLama->path);
        Storage::disk('public')->assertExists($fotoLama->path);
        Storage::disk('public')->assertExists($sekarang[1]->path);
    }

    public function test_edit_menjaga_minimal_satu_dan_maksimal_sepuluh_dokumen(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $isian = $this->isian([$a]);
        $isian['dokumen'][] = UploadedFile::fake()->create('lampiran.pdf', 40, 'application/pdf');
        $this->actingAs($this->admin)->post(route('basts.store'), $isian)->assertSessionHasNoErrors();
        $bast = Bast::sole();
        $idLama = $bast->dokumens()->pluck('id')->all();
        unset($isian['dokumen']);

        $this->from(route('basts.edit', $bast->id))
            ->put(route('basts.update', $bast->id), $isian + ['hapus_dokumen' => $idLama])
            ->assertRedirect(route('basts.edit', $bast->id))
            ->assertSessionHasErrors('dokumen');

        $isian['dokumen'] = array_map(
            fn ($i) => UploadedFile::fake()->create("tambahan-{$i}.pdf", 10, 'application/pdf'),
            range(1, 9)
        );
        $this->from(route('basts.edit', $bast->id))
            ->put(route('basts.update', $bast->id), $isian)
            ->assertSessionHasErrors('dokumen');

        // Dokumen milik BAST lain tidak ikut terhapus walau id-nya dikirim.
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);
        $this->post(route('basts.store'), $this->isian([$b]))->assertSessionHasNoErrors();
        $dokumenLain = Bast::latest('id')->first()->dokumens()->sole();
        unset($isian['dokumen']);
        $this->put(route('basts.update', $bast->id), $isian + ['hapus_dokumen' => [$dokumenLain->id]])->assertSessionHasNoErrors();

        $this->assertSame($idLama, $bast->dokumens()->pluck('id')->all());
        $this->assertDatabaseHas('bast_dokumens', ['id' => $dokumenLain->id]);
        Storage::disk('public')->assertCount('media/bast', 3);
    }

    public function test_dokumen_hanya_bisa_dibuka_lewat_bastnya_sendiri(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);
        $isian = $this->isian([$a]);
        $isian['dokumen'][] = UploadedFile::fake()->create('foto.jpg', 30, 'image/jpeg');
        $this->actingAs($this->admin)->post(route('basts.store'), $isian)->assertSessionHasNoErrors();
        $this->post(route('basts.store'), $this->isian([$b]))->assertSessionHasNoErrors();
        [$bastA, $bastB] = Bast::orderBy('id')->get()->all();
        $fotoA = $bastA->dokumens()->where('nama', 'foto.jpg')->sole();

        $this->get(route('basts.dokumen', [$bastA->id, $fotoA->id]))->assertOk();
        $this->get(route('basts.dokumen', [$bastB->id, $fotoA->id]))->assertNotFound();

        // Tautan lama tanpa nomor dokumen membuka dokumen pertama.
        $lama = $this->get(route('basts.dokumen', $bastA->id))->assertOk();
        $this->assertStringContainsString('bast.pdf', (string) $lama->headers->get('content-disposition'));

        $tanpaIzin = $this->userDenganIzin('view.laporan_progres');
        $this->actingAs($tanpaIzin)->get(route('basts.dokumen', [$bastA->id, $fotoA->id]))->assertForbidden();
    }

    public function test_hapus_bast_membebaskan_sekolahnya(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $this->actingAs($this->admin)->post(route('basts.store'), $this->isian([$a]));
        $bast = Bast::sole();

        $this->deleteJson(route('basts.destroy', $bast->id))->assertOk()->assertJson(['success' => true]);
        $this->assertSoftDeleted('basts', ['id' => $bast->id, 'deleted_by' => $this->admin->id]);

        $this->post(route('basts.store'), $this->isian([$a]))->assertSessionHasNoErrors();
        $this->assertSame(1, Bast::count());
    }

    public function test_dashboard_menampilkan_kartu_bast_dengan_jumlah_sekolah(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);
        $this->buatSekolah('SDN 3 Belum', '20311003', $this->kotaBogor);

        $kartu = $this->kartuBast($this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent());
        $this->assertStringContainsString('<span class="angka">0</span>', $kartu);
        $this->assertStringContainsString('<span class="judul">BAST</span>', $kartu);
        $this->assertStringContainsString('Diterima User', $kartu);

        $this->post(route('basts.store'), $this->isian([$a, $b]));

        $dashboard = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('<span class="angka">2</span>', $this->kartuBast($dashboard));
        $this->assertStringContainsString('href="'.route('basts.index').'"', $dashboard);
    }

    public function test_laporan_order_sekolah_menampilkan_kartu_bast_seperti_dashboard(): void
    {
        $a = $this->buatSekolah('SDN 1 Sukamaju', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('SDN 2 Mekarsari', '20311002', $this->kotaBogor);

        $this->actingAs($this->admin)->post(route('basts.store'), $this->isian([$a, $b]))->assertSessionHasNoErrors();

        $laporan = $this->get(route('reports.customer_order'))->assertOk()->getContent();
        $this->assertStringContainsString('<span class="angka">2</span>', $this->kartuBast($laporan));
        $this->assertStringContainsString('Diterima User', $laporan);
        $this->assertStringContainsString('href="'.route('basts.index').'"', $laporan);

        $pembacaLaporan = $this->userDenganIzin('view.laporan_order_sekolah');
        $tanpaTautan = $this->actingAs($pembacaLaporan)->get(route('reports.customer_order'))->assertOk()->getContent();
        $this->assertStringContainsString('<span class="angka">2</span>', $tanpaTautan);
        $this->assertStringNotContainsString('href="'.route('basts.index').'"', $tanpaTautan);
    }

    private function kartuBast(string $html): string
    {
        $this->assertSame(1, preg_match('~class="kartu-status warna-bast">(.*?)</a>~s', $html, $cocok));

        return $cocok[1];
    }

    public function test_cari_data_laporan_order_sekolah_di_judul_desktop_dan_tombol_di_hp(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.customer_order', ['search' => 'abc', 'status' => 'sorting']))
            ->assertOk()
            ->assertSee('id="kartuFilter"', false)
            ->assertDontSee('data-card-widget="collapse"', false)
            ->assertSee('Cari Data')
            ->assertSee('2 aktif')
            ->assertSee('<span class="badge badge-primary">2</span> filter aktif', false)
            // Kotak cari desktop di judul kartu ikut terkirim bersama form isian.
            ->assertSee('id="cariDataDesktop" name="search" form="formCariData" value="abc"', false)
            ->assertSee('id="cariDataHp" name="search" value="abc"', false)
            ->assertSee('aria-controls="isiCariData"', false)
            ->assertSee('<div class="card-body" id="isiCariData">', false)
            ->assertSee('<div class="col-6 col-md">', false)
            ->assertSee('<div class="col-6 col-md-auto order-md-2">', false)
            ->assertDontSee('<div class="col-md">', false);
    }

    public function test_cari_data_hp_menampilkan_semua_sekolah_tanpa_filter(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.customer_order'))
            ->assertOk()
            ->assertSee('Semua sekolah')
            ->assertDontSee('filter aktif')
            ->assertSee('aria-label="Hapus pencarian" hidden>', false);
    }

    public function test_bast_dan_dokumennya_dibatasi_ke_penyedia_pengguna(): void
    {
        $penyediaA = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia A', 'jenis' => 'penyedia']);
        $penyediaB = DB::table('penyedias')->insertGetId(['nama_penyedia' => 'Penyedia B', 'jenis' => 'penyedia']);
        $a = $this->buatSekolah('Sekolah A', '20311001', $this->kotaBogor);
        $b = $this->buatSekolah('Sekolah B', '20311002', $this->kotaDepok);
        DB::table('customers')->where('id', $a)->update(['penyedia_id' => $penyediaA]);
        DB::table('customers')->where('id', $b)->update(['penyedia_id' => $penyediaB]);

        $this->actingAs($this->admin)->post(route('basts.store'), $this->isian([$b]))->assertSessionHasNoErrors();
        $bastLain = Bast::sole();
        $bastLain->update(['penyedia_id' => $penyediaB]);

        $user = $this->buatUser('penyedia_a');
        $user->forceFill(['penyedia_id' => $penyediaA])->save();
        foreach (['view', 'create', 'edit', 'delete'] as $aksi) {
            $user->givePermissionTo(Permission::findOrCreate($aksi.'.basts', 'web'));
        }
        $user->givePermissionTo(Permission::findOrCreate('view.dashboard', 'web'));
        $this->actingAs($user)->getJson(route('basts.sekolah'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a);
        $this->get(route('basts.index'))->assertOk()->assertViewHas('totalSekolah', 0);
        $this->get(route('basts.show', $bastLain))->assertNotFound();
        $this->get(route('basts.edit', $bastLain))->assertNotFound();
        $this->get(route('basts.dokumen', [$bastLain, $bastLain->dokumens->sole()]))->assertNotFound();
        $this->put(route('basts.update', $bastLain), $this->isian([$a]))->assertNotFound();
        $this->deleteJson(route('basts.destroy', $bastLain))->assertNotFound();
        $this->post(route('basts.store'), $this->isian([$b]))->assertSessionHasErrors('customer_ids');
        $this->post(route('basts.store'), $this->isian([$a]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('basts', ['penyedia_id' => $penyediaA]);
        $this->get(route('basts.index'))->assertOk()->assertViewHas('totalSekolah', 1);
        $this->get('/dashboard')->assertOk()->assertViewHas('kartuBast', fn ($kartu) => $kartu['angka'] === 1);
    }

    public function test_filter_bast_yang_tidak_valid_diabaikan(): void
    {
        foreach ([['tanggal_from' => ['salah'], 'tanggal_to' => '2026-02-30'], ['tanggal_from' => '2026-13-01', 'tanggal_to' => "2026-01-\001"]] as $query) {
            $this->actingAs($this->admin)->get(route('basts.index', $query))
                ->assertOk()->assertViewHas('filter', fn ($filter) => $filter['tanggal_from'] === '' && $filter['tanggal_to'] === '');
        }
        $this->getJson(route('basts.sekolah', ['search' => ['salah']]))->assertOk();
    }

    private function isian(array $customerIds): array
    {
        return [
            'customer_ids' => $customerIds,
            'tanggal_serah' => '2026-10-10',
            'jam_serah' => '09:30',
            'diterima_oleh' => 'Bu Siti',
            'dokumen' => [UploadedFile::fake()->create('bast.pdf', 100, 'application/pdf')],
        ];
    }

    private function buatSekolah(string $nama, string $npsn, int $kotaId): int
    {
        return DB::table('customers')->insertGetId([
            'nama_customer' => $nama,
            'npsn' => $npsn,
            'kota_id' => $kotaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatUser(string $username): User
    {
        return User::forceCreate([
            'name' => 'Penguji '.$username,
            'username' => $username,
            'email' => $username.'@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
    }

    private function userDenganIzin(string $permission): User
    {
        $user = $this->buatUser('penguji_'.str_replace('.', '_', $permission));
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));

        return $user;
    }
}
