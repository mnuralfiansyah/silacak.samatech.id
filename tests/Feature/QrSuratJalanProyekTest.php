<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use App\Support\KurirPinGate;
use App\Support\ProyekAktif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * QR surat jalan di aplikasi banyak proyek: kurir membuka QR tanpa login, jadi proyeknya
 * diambil dari surat jalan itu sendiri. QR tidak boleh membuka atau mengisi surat jalan
 * proyek lain, dan nomor surat jalan yang sama di dua proyek tidak boleh tertukar.
 */
class QrSuratJalanProyekTest extends TestCase
{
    use RefreshDatabase;

    private Proyek $proyekA;

    private Proyek $proyekB;

    /** Nomor surat jalan sama persis di kedua proyek: boleh, karena nomor unik per proyek. */
    private const NOMOR = 'SJC-20261207-0001';

    private int $sjA;

    private int $sjB;

    private int $anggotaB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['kurir.pin' => '246810']);

        $this->proyekA = Proyek::query()->orderBy('id')->firstOrFail();
        $this->proyekA->update(['kode' => 'proyek_a', 'nama_aplikasi' => 'SILACAK ALFA', 'nama_perusahaan' => 'CV. ALFA']);
        $this->proyekB = Proyek::query()->create(['kode' => 'proyek_b', 'nama_aplikasi' => 'SILACAK BETA', 'nama_perusahaan' => 'CV. BETA',
            'status' => 'aktif', 'tanggal_mulai' => '2026-07-01']);
        ProyekAktif::lupakanCache();

        $this->sjA = $this->suratJalan($this->proyekA->id, 'SD NEGERI ALFA 1');
        $this->sjB = $this->suratJalan($this->proyekB->id, 'SD NEGERI BETA 2');
        // Dicetak gabungan dengan sjB: ikut selesai saat QR sjB dikonfirmasi.
        $this->anggotaB = $this->suratJalan($this->proyekB->id, 'SD NEGERI BETA 2', ['nomor_surat_jalan' => 'SJC-20261207-0002', 'gabung_ke_id' => $this->sjB]);
    }

    public function test_qr_unik_per_surat_jalan_dan_mencantumkan_proyeknya(): void
    {
        $a = SuratJalanCustomer::withoutGlobalScopes()->findOrFail($this->sjA);
        $b = SuratJalanCustomer::withoutGlobalScopes()->findOrFail($this->sjB);

        $this->assertSame($a->nomor_surat_jalan, $b->nomor_surat_jalan);
        $this->assertNotSame($a->urlQrPengiriman(), $b->urlQrPengiriman());
        $this->assertStringEndsWith('/pengiriman/' . $this->sjA . '/edit?p=' . $this->proyekA->id, $a->urlQrPengiriman());
        $this->assertStringEndsWith('/pengiriman/' . $this->sjB . '/edit?p=' . $this->proyekB->id, $b->urlQrPengiriman());
    }

    public function test_kurir_tanpa_login_membuka_qr_dengan_identitas_proyek_surat_jalannya(): void
    {
        $this->kurir()->get($this->qr($this->sjB))
            ->assertOk()
            ->assertSee('Form Pengiriman - SILACAK BETA')
            ->assertSee('SD NEGERI BETA 2')
            ->assertDontSee('SILACAK ALFA');

        $this->kurir()->get($this->qr($this->sjA))
            ->assertOk()
            ->assertSee('Form Pengiriman - SILACAK ALFA')
            ->assertSee('SD NEGERI ALFA 1');
    }

    public function test_qr_lama_tanpa_proyek_tetap_bisa_dibuka(): void
    {
        $this->kurir()->get(route('pengiriman.edit', $this->sjB))->assertOk()->assertSee('SD NEGERI BETA 2');
    }

    public function test_qr_yang_proyeknya_tidak_cocok_tidak_membuka_form(): void
    {
        $palsu = route('pengiriman.edit', $this->sjB) . '?p=' . $this->proyekA->id;

        // Sebelum PIN pun sudah ditolak, tanpa menyebut nama proyek.
        $this->get($palsu)->assertStatus(409)->assertSee('QR Tidak Cocok')->assertDontSee('CV. BETA');
        $this->kurir()->get($palsu)->assertStatus(409)->assertDontSee('name="nama_penerima"', false);
        $this->kurir()->get(route('pengiriman.edit', $this->sjB) . '?p=abc')->assertStatus(409);
    }

    public function test_kurir_menyelesaikan_qr_proyek_b_beserta_anggota_gabungannya_saja(): void
    {
        $this->kurir()->put(route('pengiriman.update', $this->sjB), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertTrue((bool) $this->kolom($this->sjB, 'is_terima'));
        $this->assertTrue((bool) $this->kolom($this->anggotaB, 'is_terima'), 'Anggota gabungan proyek yang sama ikut selesai.');
        $this->assertSame('Budi', $this->kolom($this->anggotaB, 'nama_penerima'));
        $this->assertFalse((bool) $this->kolom($this->sjA, 'is_terima'), 'Surat jalan proyek lain dengan nomor sama tidak tersentuh.');
        $this->assertSame(4, DB::table('media')->where('mediable_type', SuratJalanCustomer::class)->count());
    }

    public function test_superadmin_yang_sedang_memilih_proyek_a_tetap_bisa_mengisi_qr_proyek_b(): void
    {
        $super = $this->user('super', null);
        $super->assignRole(Role::findOrCreate('superadmin', 'web'));

        // Mode Semua Proyek: tidak dilempar ke dashboard untuk memilih proyek.
        $this->actingAs($super)->get($this->qr($this->sjB))->assertOk()->assertSee('SILACAK BETA');

        // Sedang memilih proyek A: gabungan proyek B tetap ditemukan dan ikut selesai.
        $this->actingAs($super)->withSession([ProyekAktif::SESSION_KEY => $this->proyekA->id])
            ->put(route('pengiriman.update', $this->sjB), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertTrue((bool) $this->kolom($this->anggotaB, 'is_terima'));
        $this->assertSame($this->proyekA->id, (int) session(ProyekAktif::SESSION_KEY), 'Pilihan proyek superadmin tidak berubah.');
    }

    public function test_akun_proyek_a_tidak_bisa_membuka_atau_mengisi_surat_jalan_proyek_b(): void
    {
        $adminA = $this->user('admin_a', $this->proyekA->id);

        $this->actingAs($adminA)->get($this->qr($this->sjB))
            ->assertForbidden()
            ->assertSee('Surat Jalan Proyek Lain')
            ->assertSee('CV. BETA');

        $this->actingAs($adminA)->put(route('pengiriman.update', $this->sjB), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertForbidden()
            ->assertJson(['ok' => false]);
        $this->actingAs($adminA)->postJson(route('pengiriman.terima', $this->sjB))->assertForbidden();

        $this->assertFalse((bool) $this->kolom($this->sjB, 'is_terima'));
        $this->assertSame(0, DB::table('media')->count());

        // Surat jalan proyeknya sendiri tetap bisa.
        $this->actingAs($adminA)->get($this->qr($this->sjA))->assertOk();
    }

    public function test_daftar_lanjut_mengikuti_proyek_surat_jalan_terakhir_di_browser(): void
    {
        // Belum pernah membuka surat jalan: semua proyek tampil, masing-masing dengan nama proyeknya.
        $this->kurir()->get(route('pengiriman.lanjut'))
            ->assertOk()
            ->assertSee('SD NEGERI ALFA 1')
            ->assertSee('SD NEGERI BETA 2')
            ->assertSee('CV. ALFA')
            ->assertSee('CV. BETA');

        // Pernah membuka surat jalan proyek B: hanya proyek B.
        $this->kurir()->withCookie(KurirPinGate::LAST_SHIPMENT_KEY, (string) $this->sjB)->get(route('pengiriman.lanjut'))
            ->assertOk()
            ->assertSee('SD NEGERI BETA 2')
            ->assertDontSee('SD NEGERI ALFA 1');
    }

    // ------------------------------------------------------------------ bantuan

    private function kurir(): static
    {
        return $this->withSession([KurirPinGate::SESSION_KEY => time()]);
    }

    private function qr(int $id): string
    {
        return SuratJalanCustomer::withoutGlobalScopes()->findOrFail($id)->urlQrPengiriman();
    }

    private function kolom(int $id, string $kolom): mixed
    {
        return DB::table('surat_jalan_customers')->where('id', $id)->value($kolom);
    }

    private function suratJalan(int $proyekId, string $sekolah, array $lain = []): int
    {
        return DB::table('surat_jalan_customers')->insertGetId($lain + [
            'proyek_id' => $proyekId,
            'nomor_surat_jalan' => self::NOMOR,
            'tanggal' => '2026-12-07',
            'nama_customer' => $sekolah,
            'is_terima' => 0,
            'is_verifikasi' => 1,
            'status_pengiriman' => 'verified',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function user(string $nama, ?int $proyekId): User
    {
        return User::forceCreate([
            'name' => $nama,
            'username' => $nama,
            'email' => $nama . '@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
            'proyek_id' => $proyekId,
        ]);
    }

    private function formKurir(): array
    {
        return [
            'nama_penerima' => 'Budi',
            'jabatan_penerima' => 'Guru',
            'nomor_hp_penerima' => '08123',
            'nama_kepala' => 'Pak Kepala',
            'nomor_hp_kepala' => '08124',
            'latitude' => '-0.5',
            'longitude' => '117.1',
            'photos' => [UploadedFile::fake()->image('wajah.jpg'), UploadedFile::fake()->image('sekolah.jpg')],
        ];
    }
}
