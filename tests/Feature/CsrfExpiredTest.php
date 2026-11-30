<?php

namespace Tests\Feature;

use App\Support\KurirPinGate;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Token CSRF kedaluwarsa tidak boleh pernah berakhir sebagai halaman 419.
 */
class CsrfExpiredTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['kurir.pin' => '123456', 'kurir.pin_ttl' => 480]);

        // Route tiruan: CSRF asli dilewati saat testing, jadi kondisinya
        // dibuat langsung lewat exception yang sama.
        Route::middleware('web')->post('/pengiriman/uji-csrf', function () {
            throw new TokenMismatchException('CSRF token mismatch.');
        });
    }

    public function test_sesi_kurir_masih_hidup_dilanjutkan_ke_halaman_tujuan(): void
    {
        $response = $this
            ->withSession([KurirPinGate::SESSION_KEY => time()])
            ->post('/pengiriman/uji-csrf', [], ['referer' => url('/pengiriman/12/edit')]);

        $response->assertStatus(302);
        $response->assertRedirect(url('/pengiriman/12/edit'));
    }

    public function test_sesi_habis_dikembalikan_ke_halaman_pin_dengan_tujuan(): void
    {
        $response = $this->post('/pengiriman/uji-csrf', [], [
            'referer' => url('/pengiriman/12/edit'),
        ]);

        $response->assertStatus(302);
        $response->assertRedirect(route('pengiriman.pin', ['next' => url('/pengiriman/12/edit')]));
    }

    public function test_permintaan_ajax_tidak_pernah_dibalas_419(): void
    {
        $habis = $this->postJson('/pengiriman/uji-csrf', [], [
            'referer' => url('/pengiriman/12/edit'),
        ]);

        $habis->assertStatus(401);
        $habis->assertJson(['csrf_expired' => true, 'pin_ok' => false]);
        $this->assertStringContainsString('next=', $habis->json('redirect'));

        $masihHidup = $this
            ->withSession([KurirPinGate::SESSION_KEY => time()])
            ->postJson('/pengiriman/uji-csrf', [], ['referer' => url('/pengiriman/12/edit')]);

        $masihHidup->assertStatus(409);
        $masihHidup->assertJson(['csrf_expired' => true, 'pin_ok' => true]);
        $this->assertNotEmpty($masihHidup->json('token'));
    }

    public function test_tujuan_dari_host_lain_diabaikan(): void
    {
        $response = $this->post('/pengiriman/uji-csrf', [], [
            'referer' => 'https://situs-lain.example.com/pancing',
        ]);

        $response->assertRedirect(route('pengiriman.pin'));
    }

    public function test_halaman_pin_menyimpan_tujuan_dari_query_next(): void
    {
        $response = $this->get(route('pengiriman.pin', ['next' => '/pengiriman/12/edit']));

        $response->assertOk();
        $response->assertSee('name="next"', false);
        $response->assertSee(url('/pengiriman/12/edit'), false);
        $response->assertSessionHas(KurirPinGate::INTENDED_KEY, url('/pengiriman/12/edit'));
    }

    public function test_sesi_yang_sudah_lolos_pin_langsung_dilanjutkan(): void
    {
        $response = $this
            ->withSession([KurirPinGate::SESSION_KEY => time()])
            ->get(route('pengiriman.pin', ['next' => '/pengiriman/12/edit']));

        $response->assertRedirect(url('/pengiriman/12/edit'));
    }

    public function test_pin_benar_membawa_ke_tujuan_dari_field_next(): void
    {
        $response = $this->post(route('pengiriman.pin.verify'), [
            'pin' => '123456',
            'next' => '/pengiriman/12/edit',
        ]);

        $response->assertRedirect(url('/pengiriman/12/edit'));
    }

    public function test_pin_benar_kembali_ke_surat_jalan_terakhir_tanpa_mengetik(): void
    {
        // Tujuan di session sudah hilang, tapi cookie ingatan masih ada:
        // kurir langsung dikembalikan ke surat jalannya, tanpa mengetik apa pun.
        $response = $this
            ->withCookie(KurirPinGate::LAST_SHIPMENT_KEY, '12')
            ->post(route('pengiriman.pin.verify'), ['pin' => '123456']);

        $response->assertRedirect(route('pengiriman.edit', 12));
    }

    public function test_pin_benar_tanpa_petunjuk_apa_pun_ke_daftar_surat_jalan(): void
    {
        // Benar-benar tidak ada petunjuk: daftar untuk ditekan, bukan disuruh
        // scan ulang dan bukan disuruh mengetik nomor.
        $response = $this->post(route('pengiriman.pin.verify'), ['pin' => '123456']);

        $response->assertRedirect(route('pengiriman.lanjut'));
    }

    public function test_middleware_pin_membawa_tujuan_di_url(): void
    {
        // Belum lolos PIN: diarahkan ke halaman PIN lengkap dengan tujuannya.
        // Dipakai PUT supaya gerbangnya tidak perlu menyentuh database.
        $response = $this->put('/pengiriman/12/edit', [], [
            'referer' => url('/pengiriman/12/edit'),
        ]);

        $response->assertRedirect(route('pengiriman.pin', [
            'next' => url('/pengiriman/12/edit'),
        ]));
    }

    public function test_endpoint_sesi_memberi_token_baru(): void
    {
        $response = $this
            ->withSession([KurirPinGate::SESSION_KEY => time()])
            ->getJson(route('pengiriman.sesi'));

        $response->assertOk();
        $response->assertJson(['ok' => true, 'pin_ok' => true]);
        $this->assertNotEmpty($response->json('token'));
    }
}
