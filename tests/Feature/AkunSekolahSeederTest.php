<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\AkunSekolahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AkunSekolahSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_diubah_ke_pola_08(): void
    {
        $this->assertSame('081345618433', AkunSekolahSeeder::nomorTelepon('6281345618433'));
        $this->assertSame('081345618433', AkunSekolahSeeder::nomorTelepon('+62 813-4561-8433'));
        $this->assertSame('081345618433', AkunSekolahSeeder::nomorTelepon('620081345618433'));
        $this->assertSame('081345618433', AkunSekolahSeeder::nomorTelepon('081345618433'));
        $this->assertSame('081345618433', AkunSekolahSeeder::nomorTelepon('81345618433'));
        $this->assertSame('0541741234', AkunSekolahSeeder::nomorTelepon('(0541) 741234'));
        $this->assertNull(AkunSekolahSeeder::nomorTelepon(null));
        $this->assertNull(AkunSekolahSeeder::nomorTelepon(''));
        $this->assertNull(AkunSekolahSeeder::nomorTelepon('62'));
        $this->assertNull(AkunSekolahSeeder::nomorTelepon('-'));
        $this->assertNull(AkunSekolahSeeder::nomorTelepon('12345'));
    }

    public function test_membuat_akun_sekolah_dengan_nomor_sekolah_dan_password_default(): void
    {
        $sekolah = $this->sekolah('SMAN 1 CONTOH', '6281345618433');

        $this->jalankan();

        $akun = User::where('customer_id', $sekolah->id)->sole();
        $this->assertSame('081345618433', $akun->username);
        $this->assertSame('SMAN 1 CONTOH', $akun->name);
        $this->assertNull($akun->email);
        $this->assertTrue($akun->hasRole('sekolah'));
        $this->assertTrue(Auth::validate(['username' => '081345618433', 'password' => 'sekolah123']));
    }

    public function test_akun_baru_bisa_login_lewat_form_login(): void
    {
        $this->sekolah('SMAN 1 CONTOH', '6281345618433');
        $this->jalankan();

        $this->post('/login', ['email' => '081345618433', 'password' => 'sekolah123'])
            ->assertRedirect(route('verifikasi_sekolah.index'));
        $this->assertAuthenticated();
    }

    public function test_akun_lama_pola_628_diubah_tanpa_membuat_akun_baru(): void
    {
        $sekolah = $this->sekolah('SMAN 2 CONTOH', '6282150704209');
        $lama = User::create([
            'name' => 'SMAN 2 CONTOH',
            'username' => '6282150704209',
            'password' => '6282150704209',
            'customer_id' => $sekolah->id,
        ]);

        $this->jalankan();

        $this->assertSame(1, User::where('customer_id', $sekolah->id)->count());
        $lama->refresh();
        $this->assertSame('082150704209', $lama->username);
        $this->assertTrue(Auth::validate(['username' => '082150704209', 'password' => 'sekolah123']));
        $this->assertFalse(Auth::validate(['username' => '6282150704209', 'password' => '6282150704209']));
        $this->assertTrue($lama->hasRole('sekolah'));
    }

    public function test_dijalankan_ulang_tidak_mengubah_apa_pun(): void
    {
        $this->sekolah('SMAN 3 CONTOH', '6285247746235');
        $this->jalankan();
        $sebelum = DB::table('users')->orderBy('id')->get()->toArray();
        $this->travel(5)->minutes();

        $this->jalankan();

        $this->assertEquals($sebelum, DB::table('users')->orderBy('id')->get()->toArray());
    }

    public function test_nomor_dobel_kosong_dan_sekolah_terhapus_dilewati_tanpa_error(): void
    {
        $pertama = $this->sekolah('SMAN 1 MUARA TEWEH', '6281345618433');
        $dobel = $this->sekolah('SMKN 2 GUNUNG TIMANG', '620081345618433');
        $kosong = $this->sekolah('SMP TANPA NOMOR', null);
        $terhapus = $this->sekolah('SEKOLAH CONTOH', '085251334317');
        $terhapus->delete();

        $this->jalankan();

        $this->assertSame('081345618433', User::where('customer_id', $pertama->id)->value('username'));
        $this->assertFalse(User::where('customer_id', $dobel->id)->exists());
        $this->assertFalse(User::where('customer_id', $kosong->id)->exists());
        $this->assertFalse(User::where('customer_id', $terhapus->id)->exists());
        $this->assertSame(1, User::where('username', '081345618433')->count());
    }

    public function test_nomor_yang_sudah_dipakai_user_lain_tidak_ditimpa(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => '085248825662', 'password' => 'rahasia123']);
        $sekolah = $this->sekolah('SMK NEGERI 1 TEWEH TIMUR', '6285248825662');

        $this->jalankan();

        $this->assertFalse(User::where('customer_id', $sekolah->id)->exists());
        $this->assertTrue(Auth::validate(['username' => '085248825662', 'password' => 'rahasia123']));
        $this->assertSame($admin->id, User::where('username', '085248825662')->sole()->id);
    }

    public function test_dry_run_tidak_menyimpan_apa_pun(): void
    {
        $this->sekolah('SMAN 4 CONTOH', '6281258348137');
        $_ENV['SEEDER_DRY_RUN'] = 'true';
        putenv('SEEDER_DRY_RUN=true');

        try {
            $this->jalankan();
        } finally {
            unset($_ENV['SEEDER_DRY_RUN']);
            putenv('SEEDER_DRY_RUN');
        }

        $this->assertSame(0, User::whereNotNull('customer_id')->count());
    }

    private function sekolah(string $nama, ?string $nomor): Customer
    {
        return Customer::create(['nama_customer' => $nama, 'no_wa' => $nomor]);
    }

    private function jalankan(): void
    {
        $this->artisan('db:seed', ['--class' => AkunSekolahSeeder::class])->assertSuccessful();
    }
}
