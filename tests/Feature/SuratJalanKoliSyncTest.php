<?php

namespace Tests\Feature;

use App\Models\Pengeluaran;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuratJalanKoliSyncTest extends TestCase
{
    use RefreshDatabase;

    private int $customerId;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'Sekolah Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_perubahan_sorting_menjumlahkan_semua_sorting_di_surat_jalan_gabungan(): void
    {
        $pertama = $this->sorting(1);
        $kedua = $this->sorting(1);
        $suratJalan = $this->suratJalan(2, [$pertama, $kedua], [
            'nomor_pengeluaran_barang' => $pertama->nomor,
            'status_pengiriman' => 'verified',
            'is_terima' => 1,
        ]);

        $pertama->jumlah_koli = 5;
        $pertama->save();

        $this->assertSame(6, $suratJalan->fresh()->jumlah_koli);
        $this->assertSame(1, (int) $kedua->fresh()->jumlah_koli);
        $this->assertSame('verified', $suratJalan->fresh()->status_pengiriman);
        $this->assertSame(1, (int) $suratJalan->fresh()->is_terima);

        $kedua->jumlah_koli = 2;
        $kedua->save();
        $this->assertSame(7, $suratJalan->fresh()->jumlah_koli);

        $pertama->jumlah_koli = 2;
        $pertama->save();
        $this->assertSame(4, $suratJalan->fresh()->jumlah_koli);
    }

    public function test_satu_sorting_yang_dipakai_beberapa_surat_jalan_memperbarui_masing_masing_total(): void
    {
        $dipakaiBersama = $this->sorting(1);
        $tambahan = $this->sorting(2);
        $pertama = $this->suratJalan(1, [$dipakaiBersama]);
        $kedua = $this->suratJalan(3, [$dipakaiBersama, $tambahan]);

        $dipakaiBersama->update(['jumlah_koli' => 4]);

        $this->assertSame(4, $pertama->fresh()->jumlah_koli);
        $this->assertSame(6, $kedua->fresh()->jumlah_koli);
    }

    public function test_surat_jalan_lama_tanpa_pivot_ditemukan_dari_nomor_atau_baris_sorting(): void
    {
        $dariNomor = $this->sorting(2);
        $suratJalanNomor = $this->suratJalan(2, [], [
            'nomor_pengeluaran_barang' => $dariNomor->nomor,
        ]);

        $dariBaris = $this->sorting(3);
        $barangId = DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-UJI',
            'nama_barang' => 'Barang Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $barisId = DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $dariBaris->id,
            'barang_id' => $barangId,
            'qty' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $suratJalanBaris = $this->suratJalan(3, [], [
            'pengeluaran_barang_id' => $barisId,
        ]);

        $dariNomor->update(['jumlah_koli' => 5]);
        $dariBaris->update(['jumlah_koli' => 6]);

        $this->assertSame(5, $suratJalanNomor->fresh()->jumlah_koli);
        $this->assertSame(6, $suratJalanBaris->fresh()->jumlah_koli);
    }

    public function test_surat_jalan_dihapus_dan_tidak_terkait_tidak_berubah(): void
    {
        $sorting = $this->sorting(1);
        $aktif = $this->suratJalan(1, [$sorting]);
        $terhapus = $this->suratJalan(1, [$sorting]);
        $terhapus->delete();
        $takTerkait = $this->suratJalan(9, [$this->sorting(9)]);

        $sorting->update(['jumlah_koli' => 4]);

        $this->assertSame(4, $aktif->fresh()->jumlah_koli);
        $this->assertSame(1, (int) DB::table('surat_jalan_customers')->where('id', $terhapus->id)->value('jumlah_koli'));
        $this->assertSame(9, $takTerkait->fresh()->jumlah_koli);
    }

    public function test_perubahan_kolom_lain_atau_nilai_koli_yang_sama_tidak_menulis_ulang_surat_jalan(): void
    {
        $sorting = $this->sorting(1);
        $suratJalan = $this->suratJalan(7, [$sorting]);
        $jumlahUpdate = 0;
        SuratJalanCustomer::updated(function () use (&$jumlahUpdate) {
            $jumlahUpdate++;
        });

        $sorting->update(['catatan' => 'Catatan baru']);
        $sorting->update(['jumlah_koli' => 1]);

        $this->assertSame(0, $jumlahUpdate);
        $this->assertSame(7, $suratJalan->fresh()->jumlah_koli);
    }

    public function test_endpoint_ubah_koli_menyimpan_sorting_dan_surat_jalan_bersama(): void
    {
        $admin = $this->admin();

        $sorting = $this->sorting(1);
        $suratJalan = $this->suratJalan(1, [$sorting]);

        $this->actingAs($admin)
            ->patchJson(route('pengeluaran_barangs.update_koli', $sorting->id), ['jumlah_koli' => 5])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(5, (int) $sorting->fresh()->jumlah_koli);
        $this->assertSame(5, $suratJalan->fresh()->jumlah_koli);
        $this->assertSame($admin->id, (int) $suratJalan->fresh()->last_updated_by);

        $this->patchJson(route('pengeluaran_barangs.update_koli', $sorting->id), ['jumlah_koli' => 0])
            ->assertUnprocessable();
        $this->assertSame(5, $suratJalan->fresh()->jumlah_koli);
    }

    public function test_kegagalan_sinkronisasi_membatalkan_perubahan_koli_sorting(): void
    {
        $sorting = $this->sorting(1);
        $suratJalan = $this->suratJalan(1, [$sorting]);
        SuratJalanCustomer::saving(function (SuratJalanCustomer $model) {
            if ($model->isDirty('jumlah_koli')) {
                throw new \RuntimeException('Simulasi gagal simpan surat jalan');
            }
        });

        $this->actingAs($this->admin())
            ->patchJson(route('pengeluaran_barangs.update_koli', $sorting->id), ['jumlah_koli' => 5])
            ->assertInternalServerError();

        $this->assertSame(1, (int) $sorting->fresh()->jumlah_koli);
        $this->assertSame(1, $suratJalan->fresh()->jumlah_koli);
    }

    private function admin(): User
    {
        Role::findOrCreate('superadmin', 'web');
        $admin = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => 'admin_koli_uji',
            'email' => 'admin_koli@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $admin->assignRole('superadmin');

        return $admin;
    }

    private function sorting(int $koli): Pengeluaran
    {
        return Pengeluaran::create([
            'nomor' => 'OUT-UJI-' . (++$this->sequence),
            'customer_id' => $this->customerId,
            'tanggal' => '2026-10-07',
            'jumlah_koli' => $koli,
        ]);
    }

    private function suratJalan(int $koli, array $sortings, array $fields = []): SuratJalanCustomer
    {
        $suratJalan = SuratJalanCustomer::create(array_merge([
            'nomor_surat_jalan' => 'SJC-UJI-' . (++$this->sequence),
            'tanggal' => '2026-10-07',
            'customer_id' => $this->customerId,
            'jumlah_koli' => $koli,
        ], $fields));

        foreach ($sortings as $sorting) {
            $suratJalan->pengeluarans()->attach($sorting->id);
        }

        return $suratJalan;
    }
}
