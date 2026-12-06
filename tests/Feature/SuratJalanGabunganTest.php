<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use App\Services\SuratJalanGabunganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use SimpleSoftwareIO\QrCode\Generator;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Cetak gabungan surat jalan: beberapa surat jalan satu order & sekolah dicetak
 * jadi satu dengan QR induk, dan anggota ikut selesai saat induk diterima.
 */
class SuratJalanGabunganTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $kurirId;

    private array $barangIds = [];

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Role::findOrCreate('superadmin', 'web');
        $this->admin = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => 'admin_uji',
            'email' => 'admin@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('superadmin');

        $this->kurirId = DB::table('kurirs')->insertGetId([
            'nama_kurir' => 'Kurir Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------------
    // Halaman detail: surat jalan lain untuk order yang sama
    // ---------------------------------------------------------------------

    public function test_detail_menampilkan_semua_surat_jalan_satu_order_tanpa_sekolah_lain(): void
    {
        // Semua order memakai nomor CO0001, jadi yang dicocokkan id order, bukan nomornya.
        $orderA = $this->buatOrder('SMKN 1', ['BAJU' => 10, 'TAS' => 4]);
        DB::table('customer_orders')->where('id', $orderA['order_id'])->update(['jumlah_qty' => 14]);
        $orderB = $this->buatOrder('SMKN 2', ['BAJU' => 10]);
        $a1 = $this->buatSuratJalan($orderA, ['BAJU' => 6], ['tanggal' => '2026-09-14']);
        $a2 = $this->buatSuratJalan($orderA, ['BAJU' => 4, 'TAS' => 4], ['tanggal' => '2026-09-25']);
        $dihapus = $this->buatSuratJalan($orderA, ['BAJU' => 1], ['tanggal' => '2026-09-20']);
        $dihapus->delete();
        $b1 = $this->buatSuratJalan($orderB, ['BAJU' => 10]);
        $this->gabung($a1, [$a2]);

        $response = $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.show', $a2->id))
            ->assertOk();

        $daftar = $response->viewData('suratJalanSatuOrder');
        $this->assertSame([$a1->id, $dihapus->id, $a2->id], $daftar->pluck('id')->all());
        $this->assertNotContains($b1->id, $daftar->pluck('id')->all());
        $this->assertSame([6, 1, 8], $daftar->pluck('qty_barang')->all());

        $response->assertSee('2 surat jalan');
        $response->assertSee('+ 1 sudah dihapus');
        $response->assertSee('Surat Jalan untuk Order Ini');
        $response->assertSeeInOrder([$a1->nomor_surat_jalan, 'Induk', $dihapus->nomor_surat_jalan, 'Dihapus', $a2->nomor_surat_jalan, 'sedang dibuka', 'Ikut ' . $a1->nomor_surat_jalan]);
        $response->assertSee('14 / 14');
        $response->assertDontSee($b1->nomor_surat_jalan);
    }

    public function test_detail_satu_surat_jalan_tidak_menampilkan_daftar(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $sj = $this->buatSuratJalan($order, ['BAJU' => 10]);
        $this->buatSuratJalan($this->buatOrder('SMKN 2', ['BAJU' => 10]), ['BAJU' => 10]);

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.show', $sj->id))
            ->assertOk()
            ->assertSee('1 (hanya surat jalan ini)')
            ->assertDontSee('Surat Jalan untuk Order Ini');
    }

    // ---------------------------------------------------------------------
    // Pop-up: daftar surat jalan
    // ---------------------------------------------------------------------

    public function test_popup_hanya_menampilkan_surat_jalan_order_dan_sekolah_yang_sama(): void
    {
        // Semua order memakai nomor CO0001 seperti di data produksi.
        $orderA = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $orderB = $this->buatOrder('SMKN 2', ['BAJU' => 10]);
        $a1 = $this->buatSuratJalan($orderA, ['BAJU' => 5], ['tanggal' => '2026-09-14']);
        $a2 = $this->buatSuratJalan($orderA, ['BAJU' => 5], ['tanggal' => '2026-09-25']);
        $b1 = $this->buatSuratJalan($orderB, ['BAJU' => 5], ['tanggal' => '2026-09-10']);

        $response = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.gabungan', $a2->id))
            ->assertOk();

        $ids = collect($response->json('surat_jalans'))->pluck('id')->all();
        $this->assertSame([$a1->id, $a2->id], $ids);
        $this->assertNotContains($b1->id, $ids);
        $this->assertSame($a2->id, $response->json('dibuka_id'));
        // Induk yang disarankan: surat jalan tertua (yang QR-nya kemungkinan sudah tercetak).
        $this->assertSame($a1->id, $response->json('induk_id'));
        $this->assertSame([], $response->json('anggota_ids'));
    }

    public function test_popup_menyarankan_induk_dari_kelompok_yang_sudah_ada(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $lama = $this->buatSuratJalan($order, ['BAJU' => 5], ['tanggal' => '2026-09-14']);
        $baru = $this->buatSuratJalan($order, ['BAJU' => 5], ['tanggal' => '2026-09-25']);
        $this->gabung($baru, [$lama]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.gabungan', $lama->id))
            ->assertOk();

        $this->assertSame($baru->id, $response->json('induk_id'));
        $this->assertSame([$lama->id], $response->json('anggota_ids'));
    }

    public function test_popup_menampilkan_sorting_dan_kategori_barang_tiap_surat_jalan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['TAS' => 10, 'BAJU' => 20, 'CELANA' => 20, 'PIN' => 5]);
        $this->kategori('TAS', 'Tas');
        $this->kategori('BAJU', 'Seragam');
        $this->kategori('CELANA', 'Seragam');
        // PIN sengaja tanpa kategori.
        $lama = $this->buatSuratJalan($order, ['TAS' => 10], ['tanggal' => '2026-09-10', 'koli' => 2]);
        $this->tambahSorting($lama, $order, ['BAJU' => 8, 'CELANA' => 6], 3, '2026-09-11');
        $baru = $this->buatSuratJalan($order, ['BAJU' => 12, 'PIN' => 5], ['tanggal' => '2026-09-25', 'koli' => 1]);

        $suratJalans = collect($this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.gabungan', $baru->id))
            ->assertOk()
            ->json('surat_jalans'))->keyBy('id');

        $nomorLama = $lama->pengeluarans()->orderBy('pengeluarans.tanggal')->pluck('pengeluarans.nomor')->all();
        $this->assertSame([
            ['nomor' => $nomorLama[0], 'tanggal_text' => '10/09/2026', 'jumlah_koli' => 2, 'kategori' => [['nama' => 'Tas', 'qty' => 10]]],
            ['nomor' => $nomorLama[1], 'tanggal_text' => '11/09/2026', 'jumlah_koli' => 3, 'kategori' => [['nama' => 'Seragam', 'qty' => 14]]],
        ], $suratJalans[$lama->id]['sortings']);
        $this->assertSame([['nama' => 'Seragam', 'qty' => 14], ['nama' => 'Tas', 'qty' => 10]], $suratJalans[$lama->id]['kategori']);
        $this->assertSame([['nama' => 'Seragam', 'qty' => 12], ['nama' => 'Tanpa Kategori', 'qty' => 5]], $suratJalans[$baru->id]['kategori']);
    }

    public function test_ringkasan_kategori_tidak_menghitung_baris_induk_varian_dua_kali(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $this->kategori('BAJU', 'Seragam');
        $bajuId = $this->barang('BAJU');
        $sj = $this->buatSuratJalan($order, []);
        $pengeluaranId = DB::table('surat_jalan_customer_pengeluaran')->where('surat_jalan_customer_id', $sj->id)->value('pengeluaran_id');
        $root = $this->barisPengeluaran($pengeluaranId, $bajuId, 10, $order['lines']['BAJU']);
        $this->barisPengeluaran($pengeluaranId, $bajuId, 4, $order['lines']['BAJU'], $root);
        $this->barisPengeluaran($pengeluaranId, $bajuId, 6, $order['lines']['BAJU'], $root);

        $response = $this->actingAs($this->admin)
            ->getJson(route('surat_jalan_customers.gabungan', $sj->id))
            ->assertOk();

        $this->assertSame([['nama' => 'Seragam', 'qty' => 10]], $response->json('surat_jalans.0.kategori'));
        $this->assertSame([['nama' => 'Seragam', 'qty' => 10]], $response->json('surat_jalans.0.sortings.0.kategori'));
    }

    // ---------------------------------------------------------------------
    // Simpan gabungan
    // ---------------------------------------------------------------------

    public function test_simpan_gabungan_menandai_anggota_ke_induk(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['BAJU' => 6]);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 4]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $induk->id), ['anggota_ids' => [$anggota->id]])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(route('surat_jalan_customers.print_gabungan', $induk->id), $response->json('print_url'));
        $this->assertSame($induk->id, (int) $anggota->fresh()->gabung_ke_id);
        $this->assertNull($induk->fresh()->gabung_ke_id);
    }

    public function test_surat_jalan_belum_diverifikasi_boleh_digabung_tapi_pengiriman_menunggu_verifikasi(): void
    {
        // Pola data produksi: SJ lama sudah diverifikasi, SJ kedua (seragam) belum.
        $order = $this->buatOrder('SMKN 16', ['TAS' => 30, 'BAJU' => 30]);
        $lama = $this->buatSuratJalan($order, ['TAS' => 30], ['tanggal' => '2026-09-14', 'koli' => 15]);
        $kedua = $this->buatSuratJalan($order, ['BAJU' => 30], ['tanggal' => '2026-09-25', 'koli' => 3, 'verified' => false]);

        // Boleh digabung dan dicetak walau belum diverifikasi.
        $this->gabung($lama, [$kedua]);
        $this->assertSame($lama->id, (int) $kedua->fresh()->gabung_ke_id);
        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', ['id' => $lama->id, 'dokumen' => ['bast']]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Tapi pengiriman belum bisa dikonfirmasi lewat jalur mana pun.
        $this->actingAs($this->admin)
            ->get(route('pengiriman.edit', $lama->id))
            ->assertStatus(422)
            ->assertSee($kedua->nomor_surat_jalan);
        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $lama->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertStatus(422);
        $this->actingAs($this->admin)
            ->postJson(route('pengiriman.terima', $lama->id))
            ->assertStatus(422);
        $this->assertFalse($lama->fresh()->is_terima);
        $this->assertFalse($kedua->fresh()->is_terima);

        // Setelah diverifikasi, satu konfirmasi menyelesaikan keduanya.
        $this->verifikasi($kedua);
        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $lama->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk();
        $this->assertTrue($lama->fresh()->is_terima);
        $this->assertTrue($kedua->fresh()->is_terima);
    }

    public function test_tolak_anggota_dari_sekolah_lain_walau_nomor_order_sama(): void
    {
        $orderA = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $orderB = $this->buatOrder('SMKN 2', ['BAJU' => 10]);
        $a = $this->buatSuratJalan($orderA, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($orderB, ['BAJU' => 5]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => [$b->id]])
            ->assertStatus(422)
            ->assertJsonFragment(['errors' => ['Surat jalan #' . $b->id . ' bukan milik order dan sekolah yang sama, atau sudah dihapus.']]);

        $this->assertNull($b->fresh()->gabung_ke_id);
    }

    public function test_tolak_anggota_atau_induk_yang_sudah_diterima(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $belum = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $selesai = $this->buatSuratJalan($order, ['BAJU' => 5], ['terima' => true]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $belum->id), ['anggota_ids' => [$selesai->id]])
            ->assertStatus(422);
        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $selesai->id), ['anggota_ids' => [$belum->id]])
            ->assertStatus(422);

        $this->assertNull($belum->fresh()->gabung_ke_id);
        $this->assertNull($selesai->fresh()->gabung_ke_id);
    }

    public function test_tolak_surat_jalan_yang_sedang_ikut_gabungan_lain(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 40]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $c = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($a, [$b]);

        // B anggota gabungan A, A induk gabungan: keduanya tidak boleh diambil gabungan C.
        foreach ([$b, $a] as $milikLain) {
            $this->actingAs($this->admin)
                ->postJson(route('surat_jalan_customers.gabungan.simpan', $c->id), ['anggota_ids' => [$milikLain->id]])
                ->assertStatus(422);
        }

        $this->assertSame($a->id, (int) $b->fresh()->gabung_ke_id);
        $this->assertNull($a->fresh()->gabung_ke_id);
        $this->assertNull($c->fresh()->gabung_ke_id);
    }

    public function test_ubah_gabungan_melepas_anggota_yang_tidak_dicentang_dan_bisa_dibatalkan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 30]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $c = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($a, [$b, $c]);

        $this->gabung($a, [$b]);
        $this->assertSame($a->id, (int) $b->fresh()->gabung_ke_id);
        $this->assertNull($c->fresh()->gabung_ke_id);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => []])
            ->assertOk()
            ->assertJsonFragment(['message' => 'Gabungan dilepas. Surat Jalan ' . $a->nomor_surat_jalan . ' dicetak sendiri.']);
        $this->assertNull($b->fresh()->gabung_ke_id);
    }

    public function test_tukar_induk_dalam_kelompok_yang_sama(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 20]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($a, [$b]);

        $this->gabung($b, [$a]);

        $this->assertNull($b->fresh()->gabung_ke_id);
        $this->assertSame($b->id, (int) $a->fresh()->gabung_ke_id);
    }

    public function test_input_anggota_yang_aneh_diabaikan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 20]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => ['abc', '', $b->id, $b->id, $a->id]])
            ->assertOk();

        $this->assertSame($a->id, (int) $b->fresh()->gabung_ke_id);
        $this->assertNull($a->fresh()->gabung_ke_id);
    }

    public function test_simpan_ditolak_tanpa_hak_edit(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 20]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $tanpaHak = User::forceCreate([
            'name' => 'Staf',
            'username' => 'staf_uji',
            'email' => 'staf@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);

        $this->actingAs($tanpaHak)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => [$b->id]])
            ->assertForbidden();

        $this->assertNull($b->fresh()->gabung_ke_id);
    }

    // ---------------------------------------------------------------------
    // Qty surat jalan tidak boleh melebihi order
    // ---------------------------------------------------------------------

    public function test_tolak_gabungan_bila_qty_melebihi_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10, 'CELANA' => 10]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 6, 'CELANA' => 10]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => [$b->id]])
            ->assertStatus(422)
            ->assertJsonFragment(['errors' => ['BAJU: dikirim 11, order hanya 10.']]);

        $this->assertNull($b->fresh()->gabung_ke_id);
    }

    public function test_qty_tepat_sama_dengan_order_boleh_digabung(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 6]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 4]);

        $this->gabung($a, [$b]);

        $this->assertSame($a->id, (int) $b->fresh()->gabung_ke_id);
    }

    public function test_tolak_barang_yang_tidak_ada_di_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['TOPI' => 2]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => [$b->id]])
            ->assertStatus(422)
            ->assertJsonFragment(['errors' => ['TOPI: dikirim 2, tapi barang ini tidak ada di order.']]);
    }

    public function test_barang_milik_order_lain_dianggap_tidak_ada_di_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $orderLain = $this->buatOrder('SMKN 2', ['BAJU' => 10]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 2]);
        // Baris pengeluaran B salah menunjuk baris order sekolah lain.
        DB::table('pengeluaran_barangs')
            ->whereIn('pengeluaran_id', $b->pengeluarans()->pluck('pengeluarans.id'))
            ->update(['customer_order_barang_id' => $orderLain['lines']['BAJU']]);

        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $a->id), ['anggota_ids' => [$b->id]])
            ->assertStatus(422)
            ->assertJsonFragment(['errors' => ['BAJU: dikirim 2, tapi barang ini tidak ada di order.']]);
    }

    public function test_qty_varian_dihitung_per_varian_tanpa_menghitung_induknya_dua_kali(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $bajuId = $this->barang('BAJU');
        $s = DB::table('barang_varians')->insertGetId(['barang_id' => $bajuId, 'nama_varian' => 'S', 'created_at' => now(), 'updated_at' => now()]);
        $m = DB::table('barang_varians')->insertGetId(['barang_id' => $bajuId, 'nama_varian' => 'M', 'created_at' => now(), 'updated_at' => now()]);
        $cobS = $this->barisOrder($order, $bajuId, 4, $order['lines']['BAJU'], $s);
        $cobM = $this->barisOrder($order, $bajuId, 6, $order['lines']['BAJU'], $m);

        $pengeluaranId = $this->pengeluaran($order);
        $root = $this->barisPengeluaran($pengeluaranId, $bajuId, 11, $order['lines']['BAJU']);
        $this->barisPengeluaran($pengeluaranId, $bajuId, 4, $cobS, $root, $s);
        $this->barisPengeluaran($pengeluaranId, $bajuId, 7, $cobM, $root, $m);

        $pengeluarans = \App\Models\Pengeluaran::with('barangs.barang', 'barangs.varianBarang')->whereKey($pengeluaranId)->get();
        $pelanggaran = app(SuratJalanGabunganService::class)->periksaQty($order['order_id'], $pengeluarans);

        // Hanya varian M yang lebih; baris induk (11) tidak ikut dihitung lagi.
        $this->assertSame(['BAJU (M): dikirim 7, order hanya 6.'], $pelanggaran);
    }

    // ---------------------------------------------------------------------
    // Cetak
    // ---------------------------------------------------------------------

    public function test_cetak_gabungan_menghasilkan_satu_pdf_dengan_qr_induk_dan_semua_barang(): void
    {
        $order = $this->buatOrder('SMKN 1', ['TAS' => 10, 'BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['TAS' => 10], ['koli' => 15, 'rincian_koli' => 'Tas 15 koli']);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 10], ['koli' => 3]);
        $this->gabung($induk, [$anggota]);

        $qr = $this->rekamQr();
        $dataSuratJalan = [];
        View::composer('outbound.surat_jalan_customers.pdf', function ($view) use (&$dataSuratJalan) {
            $dataSuratJalan[] = $view->getData();
        });

        $response = $this->actingAs($this->admin)->get(route('surat_jalan_customers.print_gabungan', $induk->id));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('SJC-GABUNGAN-' . $induk->nomor_surat_jalan, $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $urlInduk = rtrim(config('app.url'), '/') . '/pengiriman/' . $induk->id . '/edit';
        $this->assertContains($urlInduk, $qr->urls);
        $this->assertNotContains(rtrim(config('app.url'), '/') . '/pengiriman/' . $anggota->id . '/edit', $qr->urls);

        $data = end($dataSuratJalan);
        $this->assertSame($induk->id, $data['sj']->id);
        $this->assertSame($induk->nomor_surat_jalan . ' + ' . $anggota->nomor_surat_jalan, $data['sj']->nomor_surat_jalan);
        $this->assertSame(18, $data['sj']->jumlah_koli);
        $this->assertSame(['BAJU', 'TAS'], $data['allBarangs']->pluck('barang.nama_barang')->sort()->values()->all());
        $this->assertSame(20, (int) $data['allBarangs']->sum('qty'));

        // Salinan cetak tidak pernah tersimpan: data induk di database tetap.
        $this->assertSame(15, (int) $induk->fresh()->jumlah_koli);
        $this->assertSame($induk->nomor_surat_jalan, $induk->fresh()->nomor_surat_jalan);
    }

    public function test_data_cetak_menggabung_rincian_koli_dan_catatan(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['BAJU' => 5], ['koli' => 2, 'rincian_koli' => 'Baju 2', 'catatan' => 'Hati-hati']);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 5], ['koli' => 1, 'rincian_koli' => '', 'catatan' => 'Susulan']);

        $cetak = app(SuratJalanGabunganService::class)->suratJalanUntukCetak($induk, collect([$induk, $anggota]));

        $this->assertSame(3, $cetak->jumlah_koli);
        $this->assertSame($induk->nomor_surat_jalan . ': Baju 2', $cetak->rincian_koli);
        $this->assertSame($induk->nomor_surat_jalan . ': Hati-hati; ' . $anggota->nomor_surat_jalan . ': Susulan', $cetak->catatan);
        $this->assertSame(2, $induk->jumlah_koli);
    }

    public function test_cetak_gabungan_dari_anggota_diarahkan_ke_induk(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($induk, [$anggota]);

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', $anggota->id))
            ->assertRedirect(route('surat_jalan_customers.print_gabungan', $induk->id));
    }

    public function test_cetak_gabungan_dibatalkan_bila_qty_berubah_jadi_melebihi_order(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($induk, [$anggota]);
        // Data berubah setelah digabung: qty anggota jadi lebih.
        DB::table('pengeluaran_barangs')
            ->whereIn('pengeluaran_id', $anggota->pengeluarans()->pluck('pengeluarans.id'))
            ->update(['qty' => 7]);

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', $induk->id))
            ->assertRedirect(route('surat_jalan_customers.index'))
            ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'BAJU: dikirim 12, order hanya 10.'));
    }

    public function test_cetak_gabungan_tanpa_pilihan_sama_dengan_cetak_semua(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $view = $this->rekamView();

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', $induk->id))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="SJC-GABUNGAN-' . $induk->nomor_surat_jalan . '.pdf"');

        $this->assertSame(['cetak_berita_acara', 'checklist_barang', 'data_siswa', 'pdf'], $this->namaDokumen($view));
    }

    public function test_cetak_gabungan_hanya_dokumen_yang_dicentang(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $view = $this->rekamView();

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', ['id' => $induk->id, 'dokumen' => ['data_siswa', 'bast']]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertSame(['cetak_berita_acara', 'data_siswa'], $this->namaDokumen($view));
    }

    public function test_cetak_gabungan_membaca_format_url_dari_popup(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $view = $this->rekamView();

        // Persis seperti URL yang dibentuk JS pop-up (URLSearchParams dengan "dokumen[]").
        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', $induk->id) . '?dokumen%5B%5D=checklist_barang&dokumen%5B%5D=checklist_barang_v2')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertSame(['checklist_barang', 'checklist_barang_v2'], $this->namaDokumen($view));
    }

    public function test_cetak_gabungan_satu_dokumen_v2_dengan_qr_induk(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $view = $this->rekamView();
        $qr = $this->rekamQr();

        $response = $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', ['id' => $induk->id, 'dokumen' => ['surat_jalan_v2']]))
            ->assertOk();

        $this->assertSame('inline; filename="SJC-GABUNGAN-' . $induk->nomor_surat_jalan . '-SJ-V2.pdf"', $response->headers->get('Content-Disposition'));
        $this->assertSame(['pdf_v2'], $this->namaDokumen($view));
        $this->assertSame([rtrim(config('app.url'), '/') . '/pengiriman/' . $induk->id . '/edit'], array_values(array_unique($qr->urls)));
    }

    public function test_cetak_gabungan_ditolak_bila_tidak_ada_dokumen_yang_valid(): void
    {
        [$induk] = $this->kelompokSiapKirim();

        foreach ([['ngawur'], '', [['bast']]] as $dokumen) {
            $this->actingAs($this->admin)
                ->get(route('surat_jalan_customers.print_gabungan', ['id' => $induk->id, 'dokumen' => $dokumen]))
                ->assertRedirect(route('surat_jalan_customers.index'))
                ->assertSessionHas('error', 'Pilih minimal satu dokumen untuk cetak gabungan.');
        }
    }

    public function test_cetak_gabungan_dari_anggota_membawa_pilihan_dokumen(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.print_gabungan', ['id' => $anggota->id, 'dokumen' => ['bast']]))
            ->assertRedirect(route('surat_jalan_customers.print_gabungan', ['id' => $induk->id, 'dokumen' => ['bast']]));
    }

    public function test_cetak_biasa_tetap_menghasilkan_pdf(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $sj = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $qr = $this->rekamQr();

        $response = $this->actingAs($this->admin)->get(route('surat_jalan_customers.print', $sj->id));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertContains(rtrim(config('app.url'), '/') . '/pengiriman/' . $sj->id . '/edit', $qr->urls);
    }

    // ---------------------------------------------------------------------
    // Kurir menyelesaikan pengiriman
    // ---------------------------------------------------------------------

    public function test_kurir_menyelesaikan_induk_ikut_menyelesaikan_anggota_dengan_data_dan_foto_sama(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true, 'redirect' => route('pengiriman.show', $induk->id)]);

        $induk->refresh();
        $anggota->refresh();
        foreach ([$induk, $anggota] as $sj) {
            $this->assertTrue($sj->is_terima);
            $this->assertSame('Budi', $sj->nama_penerima);
            $this->assertSame('Guru', $sj->nama_jabatan_penerima);
            $this->assertSame('08123', $sj->nomor_hp_penerima);
            $this->assertSame('Pak Kepala', $sj->nama_kepala_sekolah);
            $this->assertSame('-0.5', (string) $sj->latitude);
            $this->assertNotNull($sj->tanggal_terkirim);
        }

        $fotoInduk = $induk->images()->orderBy('id')->pluck('path')->all();
        $fotoAnggota = $anggota->images()->orderBy('id')->pluck('path')->all();
        $this->assertCount(2, $fotoInduk);
        $this->assertSame($fotoInduk, $fotoAnggota);
        foreach ($fotoInduk as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_kurir_diblokir_bila_anggota_belum_diverifikasi(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();
        // Verifikasi anggota dibatalkan setelah digabung.
        $anggota->forceFill(['status_pengiriman' => null, 'is_verifikasi' => 0])->save();

        $this->actingAs($this->admin)
            ->get(route('pengiriman.edit', $induk->id))
            ->assertStatus(422)
            ->assertSee($anggota->nomor_surat_jalan);

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->assertFalse($induk->fresh()->is_terima);
        $this->assertFalse($anggota->fresh()->is_terima);
        $this->assertSame(0, Media::count());
    }

    public function test_jabatan_penerima_sampai_100_karakter_diterima(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $jabatan = 'Wakil Kepala Sekolah Bidang Kurikulum';

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), ['jabatan_penerima' => $jabatan] + $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame($jabatan, $induk->fresh()->nama_jabatan_penerima);
    }

    public function test_pesan_validasi_form_kurir_berbahasa_indonesia(): void
    {
        [$induk] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), [
                'nama_penerima' => '',
                'jabatan_penerima' => str_repeat('a', 101),
            ] + $this->formKurir(), ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('errors.nama_penerima.0', 'Nama penerima wajib diisi.')
            ->assertJsonPath('errors.jabatan_penerima.0', 'Jabatan penerima maksimal 100 karakter.');

        $this->assertFalse($induk->fresh()->is_terima);
    }

    public function test_foto_yang_gagal_terunggah_pesannya_menyebut_urutan_foto(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        // Seperti foto yang melebihi upload_max_filesize di server.
        $gagal = new UploadedFile(
            UploadedFile::fake()->image('wajah.jpg')->getPathname(),
            'wajah.jpg',
            'image/jpeg',
            UPLOAD_ERR_INI_SIZE,
            true
        );

        $response = $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), [
                'photos' => [$gagal, UploadedFile::fake()->image('sekolah.jpg')],
            ] + $this->formKurir(), ['Accept' => 'application/json'])
            ->assertStatus(422);

        $this->assertSame(
            ['Foto ke-1 gagal terunggah ke server. Kirim ulang; kalau tetap gagal, ambil ulang fotonya.'],
            $response->json('errors')['photos.0']
        );
        $this->assertFalse($induk->fresh()->is_terima);
    }

    public function test_error_saat_menyimpan_dicatat_dengan_kode_ref_yang_tampil_di_layar(): void
    {
        [$induk] = $this->kelompokSiapKirim();
        $this->partialMock(SuratJalanGabunganService::class, function ($mock) {
            $mock->shouldReceive('selesaikanAnggota')->andThrow(new \RuntimeException('Disk penuh'));
        });
        Log::spy();

        $response = $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertStatus(500)
            ->assertJsonPath('message', 'Gagal konfirmasi: Disk penuh');

        $ref = $response->json('ref');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $ref);
        Log::shouldHaveReceived('error')->once()->withArgs(
            fn ($pesan, $konteks) => $pesan === 'Gagal konfirmasi pengiriman'
                && $konteks['ref'] === $ref
                && (int) $konteks['surat_jalan_id'] === $induk->id
                && $konteks['exception'] instanceof \RuntimeException
        );
        $this->assertFalse($induk->fresh()->is_terima);
    }

    public function test_scan_qr_anggota_diarahkan_ke_form_induk(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->get(route('pengiriman.edit', $anggota->id))
            ->assertRedirect(route('pengiriman.edit', $induk->id));
    }

    public function test_form_kurir_induk_menampilkan_surat_jalan_yang_ikut_selesai(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->get(route('pengiriman.edit', $induk->id))
            ->assertOk()
            ->assertSee('Konfirmasi ini sekaligus menyelesaikan surat jalan')
            ->assertSee($anggota->nomor_surat_jalan);
    }

    public function test_anggota_yang_sudah_diterima_sendiri_tidak_ditimpa(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();
        $anggota->forceFill(['is_terima' => true, 'nama_penerima' => 'Penerima Lama'])->save();

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertSame('Penerima Lama', $anggota->fresh()->nama_penerima);
        $this->assertSame(0, $anggota->images()->count());
        $this->assertSame('Budi', $induk->fresh()->nama_penerima);
    }

    public function test_kiriman_ganda_tidak_menggandakan_foto(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk();
        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir('Orang Lain'), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true, 'redirect' => route('pengiriman.show', $induk->id)]);

        $this->assertSame(2, $induk->images()->count());
        $this->assertSame(2, $anggota->images()->count());
        $this->assertSame('Budi', $induk->fresh()->nama_penerima);
    }

    public function test_surat_jalan_tanpa_gabungan_tetap_selesai_sendiri(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $a = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $b = $this->buatSuratJalan($order, ['BAJU' => 5]);

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $a->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertTrue($a->fresh()->is_terima);
        $this->assertFalse($b->fresh()->is_terima);
        $this->assertNull($b->fresh()->nama_penerima);
    }

    public function test_endpoint_terima_ikut_menyelesaikan_anggota(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->postJson(route('pengiriman.terima', $induk->id))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertTrue($induk->fresh()->is_terima);
        $this->assertTrue($anggota->fresh()->is_terima);
    }

    // ---------------------------------------------------------------------
    // Admin
    // ---------------------------------------------------------------------

    public function test_admin_menyelesaikan_induk_ikut_menyelesaikan_anggota(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->post(route('surat_jalan_customers.complete', $induk->id), [
                'nama_penerima' => 'Bu Sari',
                'jabatan_penerima' => 'TU',
                'nomor_hp_penerima' => '0812',
                'photos' => [UploadedFile::fake()->image('bukti.jpg')],
                'pdfs' => [UploadedFile::fake()->create('bast.pdf', 20, 'application/pdf')],
            ])
            ->assertRedirect(route('surat_jalan_customers.show', $induk->id))
            ->assertSessionHas('success');

        $anggota->refresh();
        $this->assertTrue($anggota->is_terima);
        $this->assertSame('Bu Sari', $anggota->nama_penerima);
        $this->assertSame('TU', $anggota->nama_jabatan_penerima);
        $this->assertNotNull($anggota->tanggal_terima);
        $this->assertSame(1, $anggota->images()->count());
        $this->assertSame(1, $anggota->deliveryPdfs()->count());
        $this->assertSame($induk->deliveryPdfs()->value('path'), $anggota->deliveryPdfs()->value('path'));
    }

    public function test_admin_selesaikan_ditolak_bila_anggota_belum_diverifikasi(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();
        $anggota->forceFill(['status_pengiriman' => null, 'is_verifikasi' => 0])->save();

        $this->actingAs($this->admin)
            ->post(route('surat_jalan_customers.complete', $induk->id), [
                'nama_penerima' => 'Bu Sari',
                'jabatan_penerima' => 'TU',
                'nomor_hp_penerima' => '0812',
                'photos' => [UploadedFile::fake()->image('bukti.jpg')],
                'pdfs' => [UploadedFile::fake()->create('bast.pdf', 20, 'application/pdf')],
            ])
            ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, $anggota->nomor_surat_jalan));

        $this->assertFalse($induk->fresh()->is_terima);
        $this->assertFalse($anggota->fresh()->is_terima);
        $this->assertSame(0, Media::count());
    }

    public function test_hapus_induk_melepas_anggota(): void
    {
        $order = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['BAJU' => 5], ['verified' => false]);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 5]);
        $this->gabung($induk, [$anggota]);

        $this->actingAs($this->admin)
            ->deleteJson(route('surat_jalan_customers.destroy', $induk->id))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSoftDeleted('surat_jalan_customers', ['id' => $induk->id]);
        $this->assertNull($anggota->fresh()->gabung_ke_id);
    }

    public function test_anggota_yang_dihapus_tidak_ikut_diselesaikan(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();
        $this->actingAs($this->admin)->postJson(route('surat_jalan_customers.unverify', $anggota->id))->assertOk();
        $this->actingAs($this->admin)->deleteJson(route('surat_jalan_customers.destroy', $anggota->id))->assertOk();

        $this->assertNull(SuratJalanCustomer::withTrashed()->find($anggota->id)->gabung_ke_id);

        $this->actingAs($this->admin)
            ->put(route('pengiriman.update', $induk->id), $this->formKurir(), ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertTrue($induk->fresh()->is_terima);
        $this->assertFalse((bool) SuratJalanCustomer::withTrashed()->find($anggota->id)->is_terima);
    }

    public function test_index_menampilkan_menu_gabungan_hanya_untuk_order_dengan_lebih_dari_satu_surat_jalan(): void
    {
        $orderGanda = $this->buatOrder('SMKN 1', ['BAJU' => 10]);
        $orderTunggal = $this->buatOrder('SMKN 2', ['BAJU' => 10]);
        $induk = $this->buatSuratJalan($orderGanda, ['BAJU' => 5]);
        $anggota = $this->buatSuratJalan($orderGanda, ['BAJU' => 5]);
        $tunggal = $this->buatSuratJalan($orderTunggal, ['BAJU' => 5]);
        $this->gabung($induk, [$anggota]);

        $response = $this->actingAs($this->admin)->get(route('surat_jalan_customers.index'));

        $response->assertOk()
            ->assertSee(route('surat_jalan_customers.gabungan', $induk->id), false)
            ->assertSee(route('surat_jalan_customers.gabungan', $anggota->id), false)
            ->assertDontSee(route('surat_jalan_customers.gabungan', $tunggal->id), false)
            ->assertSee('Gabung ke ' . $induk->nomor_surat_jalan)
            ->assertSee('Induk gabungan (2 SJ)');

        // Pilihan dokumen di pop-up: "Semua" plus tiap dokumen, V2 tidak ikut tercentang bawaan.
        $response->assertSee('id="gabungan-dokumen-semua" checked', false);
        foreach (['bast', 'surat_jalan', 'data_siswa', 'checklist_barang'] as $kunci) {
            $response->assertSee('value="' . $kunci . '" data-semua="1" checked', false);
        }
        foreach (['surat_jalan_v2', 'checklist_barang_v2'] as $kunci) {
            $response->assertSee('value="' . $kunci . '" data-semua="0"', false);
            $response->assertDontSee('value="' . $kunci . '" data-semua="0" checked', false);
        }
    }

    public function test_detail_menampilkan_info_gabungan(): void
    {
        [$induk, $anggota] = $this->kelompokSiapKirim();

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.show', $anggota->id))
            ->assertOk()
            ->assertSee('Ikut surat jalan')
            ->assertSee($induk->nomor_surat_jalan);

        $this->actingAs($this->admin)
            ->get(route('surat_jalan_customers.show', $induk->id))
            ->assertOk()
            ->assertSee('Induk (QR dipakai) untuk:')
            ->assertSee($anggota->nomor_surat_jalan);
    }

    // ---------------------------------------------------------------------
    // Pembantu
    // ---------------------------------------------------------------------

    /** Order CO0001 untuk satu sekolah, dengan qty per nama barang. */
    private function buatOrder(string $namaSekolah, array $qtyOrder): array
    {
        $customerId = DB::table('customers')->insertGetId([
            'nama_customer' => $namaSekolah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_orders')->insertGetId([
            'nomor' => 'CO0001',
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $namaSekolah,
            'is_verified' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order = ['customer_id' => $customerId, 'order_id' => $orderId, 'nama' => $namaSekolah, 'lines' => []];
        foreach ($qtyOrder as $nama => $qty) {
            $order['lines'][$nama] = $this->barisOrder($order, $this->barang($nama), $qty);
        }

        return $order;
    }

    private function barisOrder(array $order, int $barangId, int $qty, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('customer_order_barangs')->insertGetId([
            'customer_order_id' => $order['order_id'],
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barang(string $nama): int
    {
        return $this->barangIds[$nama] ??= DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-' . (count($this->barangIds) + 1),
            'nama_barang' => $nama,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pengeluaran(array $order, string $tanggal = '2026-09-10', int $koli = 1): int
    {
        return DB::table('pengeluarans')->insertGetId([
            'nomor' => 'OUT-' . (++$this->urut),
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => $tanggal,
            'is_verified' => 1,
            'jumlah_koli' => $koli,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function barisPengeluaran(int $pengeluaranId, int $barangId, int $qty, ?int $customerOrderBarangId, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $pengeluaranId,
            'customer_order_barang_id' => $customerOrderBarangId,
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Surat jalan dengan satu pengeluaran berisi qty per nama barang. */
    private function buatSuratJalan(array $order, array $qtyKirim, array $opsi = []): SuratJalanCustomer
    {
        $tanggal = $opsi['tanggal'] ?? '2026-09-10';
        $koli = $opsi['koli'] ?? 1;
        $pengeluaranId = $this->pengeluaran($order, $tanggal, $koli);
        foreach ($qtyKirim as $nama => $qty) {
            $this->barisPengeluaran($pengeluaranId, $this->barang($nama), $qty, $order['lines'][$nama] ?? null);
        }

        $terverifikasi = $opsi['verified'] ?? true;
        $id = DB::table('surat_jalan_customers')->insertGetId([
            'nomor_surat_jalan' => 'SJC-UJI-' . str_pad((string) (++$this->urut), 4, '0', STR_PAD_LEFT),
            'tanggal' => $tanggal,
            'customer_order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO0001',
            'kurir_id' => $this->kurirId,
            'nama_kurir' => 'Kurir Uji',
            'jumlah_koli' => $koli,
            'rincian_koli' => $opsi['rincian_koli'] ?? '',
            'catatan' => $opsi['catatan'] ?? null,
            'status_pengiriman' => $terverifikasi ? 'verified' : null,
            'is_verifikasi' => $terverifikasi ? 1 : 0,
            'is_terima' => ($opsi['terima'] ?? false) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('surat_jalan_customer_pengeluaran')->insert([
            'surat_jalan_customer_id' => $id,
            'pengeluaran_id' => $pengeluaranId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return SuratJalanCustomer::findOrFail($id);
    }

    private function kategori(string $namaBarang, string $namaKategori): void
    {
        $kategoriId = DB::table('kategori_barangs')->where('nama_kategori_barang', $namaKategori)->value('id')
            ?? DB::table('kategori_barangs')->insertGetId([
                'nama_kategori_barang' => $namaKategori,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        DB::table('barangs')->where('id', $this->barang($namaBarang))->update(['kategori_barang_id' => $kategoriId]);
    }

    /** Tambah satu sorting (pengeluaran) lagi ke surat jalan. */
    private function tambahSorting(SuratJalanCustomer $sj, array $order, array $qtyKirim, int $koli, string $tanggal): void
    {
        $pengeluaranId = $this->pengeluaran($order, $tanggal, $koli);
        foreach ($qtyKirim as $nama => $qty) {
            $this->barisPengeluaran($pengeluaranId, $this->barang($nama), $qty, $order['lines'][$nama] ?? null);
        }
        DB::table('surat_jalan_customer_pengeluaran')->insert([
            'surat_jalan_customer_id' => $sj->id,
            'pengeluaran_id' => $pengeluaranId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Dua surat jalan terverifikasi satu order yang sudah digabung. */
    private function kelompokSiapKirim(): array
    {
        $order = $this->buatOrder('SMKN 1', ['TAS' => 10, 'BAJU' => 10]);
        $induk = $this->buatSuratJalan($order, ['TAS' => 10], ['tanggal' => '2026-09-14']);
        $anggota = $this->buatSuratJalan($order, ['BAJU' => 10], ['tanggal' => '2026-09-25']);
        $this->gabung($induk, [$anggota]);

        return [$induk->fresh(), $anggota->fresh()];
    }

    private function gabung(SuratJalanCustomer $induk, array $anggota): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('surat_jalan_customers.gabungan.simpan', $induk->id), [
                'anggota_ids' => array_map(fn (SuratJalanCustomer $sj) => $sj->id, $anggota),
            ])
            ->assertOk();
    }

    private function verifikasi(SuratJalanCustomer $sj): void
    {
        $this->actingAs($this->admin)->postJson(route('surat_jalan_customers.verify', $sj->id))->assertOk();
    }

    private function formKurir(string $namaPenerima = 'Budi'): array
    {
        return [
            'nama_penerima' => $namaPenerima,
            'jabatan_penerima' => 'Guru',
            'nomor_hp_penerima' => '08123',
            'nama_kepala' => 'Pak Kepala',
            'nomor_hp_kepala' => '08124',
            'latitude' => '-0.5',
            'longitude' => '117.1',
            'photos' => [
                UploadedFile::fake()->image('wajah.jpg'),
                UploadedFile::fake()->image('sekolah.jpg'),
            ],
        ];
    }

    /** Catat nama view cetak surat jalan yang dirender. */
    private function rekamView(): \ArrayObject
    {
        $nama = new \ArrayObject;
        View::composer('outbound.surat_jalan_customers.*', function ($view) use ($nama) {
            $nama[] = $view->name();
        });

        return $nama;
    }

    /** Nama dokumen unik yang dirender, tanpa awalan folder, urut abjad. */
    private function namaDokumen(\ArrayObject $view): array
    {
        return collect($view->getArrayCopy())
            ->map(fn (string $nama) => str_replace('outbound.surat_jalan_customers.', '', $nama))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /** Ganti generator QR dengan perekam supaya URL yang dicetak bisa diperiksa. */
    private function rekamQr(): object
    {
        $perekam = new class
        {
            public array $urls = [];

            public function __call($method, $args)
            {
                return $this;
            }

            public function generate($teks)
            {
                $this->urls[] = $teks;

                // PNG 1x1 transparan.
                return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
            }
        };
        $this->app->instance(Generator::class, $perekam);

        return $perekam;
    }
}
