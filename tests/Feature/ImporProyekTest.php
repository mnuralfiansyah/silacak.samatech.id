<?php

namespace Tests\Feature;

use App\Models\Proyek;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Impor database proyek lama (satu branch) ke database gabungan.
 * Butuh MySQL/MariaDB dan izin membuat database "{database uji}_sumber".
 */
class ImporProyekTest extends TestCase
{
    use RefreshDatabase;

    private const KONEKSI = 'sumber_uji';

    private string $dbSumber;

    private array $id = [];

    protected function setUp(): void
    {
        parent::setUp();

        $dasar = config('database.connections.' . config('database.default'));

        if (! in_array($dasar['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Impor proyek hanya untuk MySQL/MariaDB.');
        }

        $this->dbSumber = $dasar['database'] . '_sumber';

        // DDL lewat koneksi terpisah, supaya transaksi RefreshDatabase tidak ikut ter-commit.
        config(['database.connections.sumber_admin' => array_merge($dasar, ['database' => 'information_schema'])]);

        try {
            DB::connection('sumber_admin')->statement("drop database if exists `{$this->dbSumber}`");
            DB::connection('sumber_admin')->statement("create database `{$this->dbSumber}`");
        } catch (\Throwable $e) {
            $this->markTestSkipped('Tidak bisa membuat database sumber: ' . $e->getMessage());
        }

        config(['database.connections.' . self::KONEKSI => array_merge($dasar, ['database' => $this->dbSumber])]);

        // Struktur database lama = semua migrasi kecuali migrasi khusus gabungan.
        $folder = storage_path('framework/testing/migrasi_sumber');
        File::deleteDirectory($folder);
        File::ensureDirectoryExists($folder);
        foreach (File::files(database_path('migrations')) as $file) {
            if (! str_starts_with($file->getFilename(), '2026_11_17_')) {
                File::copy($file->getPathname(), $folder . '/' . $file->getFilename());
            }
        }

        $default = config('database.default');
        Artisan::call('migrate', ['--database' => self::KONEKSI, '--path' => $folder, '--realpath' => true, '--force' => true]);
        DB::setDefaultConnection($default);
        File::deleteDirectory($folder);

        $this->isiSumber();
    }

    protected function tearDown(): void
    {
        if (isset($this->dbSumber)) {
            DB::purge(self::KONEKSI);
            DB::purge('impor_sumber');
            DB::connection('sumber_admin')->statement("drop database if exists `{$this->dbSumber}`");
            DB::purge('sumber_admin');
        }

        parent::tearDown();
    }

    private function isiSumber(): void
    {
        $s = DB::connection(self::KONEKSI);
        $now = now();
        $t = fn (array $x) => array_merge(['created_at' => $now, 'updated_at' => $now], $x);
        $pw = bcrypt('rahasia');

        $pView = $s->table('permissions')->insertGetId($t(['name' => 'impor.uji.view', 'guard_name' => 'web']));
        $rAdmin = $s->table('roles')->insertGetId($t(['name' => 'admin_impor_uji', 'guard_name' => 'web']));
        $rSekolah = $s->table('roles')->where('name', 'sekolah')->value('id')
            ?? $s->table('roles')->insertGetId($t(['name' => 'sekolah', 'guard_name' => 'web']));
        $s->table('role_has_permissions')->insert(['role_id' => $rAdmin, 'permission_id' => $pView]);

        $uAdmin = $s->table('users')->insertGetId($t(['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@lama.test', 'password' => $pw]));
        $penyedia = $s->table('penyedias')->insertGetId($t(['owner_user_id' => $uAdmin, 'nama_penyedia' => 'PT Penyedia', 'jenis' => 'penyedia', 'created_by' => $uAdmin]));
        $s->table('users')->where('id', $uAdmin)->update(['penyedia_id' => $penyedia]);

        $customer = $s->table('customers')->insertGetId($t(['nama_customer' => 'SMKN 1', 'npsn' => '30401', 'penyedia_id' => $penyedia]));
        $uSekolah = $s->table('users')->insertGetId($t(['name' => 'SMKN 1', 'username' => '30401', 'email' => '30401@lama.test', 'password' => $pw, 'customer_id' => $customer]));
        $uSekolahRole = $s->table('users')->insertGetId($t(['name' => 'SMKN 2', 'username' => 'smkn2', 'email' => 'smkn2@lama.test', 'password' => $pw]));

        foreach ([[$rAdmin, $uAdmin], [$rSekolah, $uSekolah], [$rSekolah, $uSekolahRole]] as [$r, $u]) {
            $s->table('model_has_roles')->insert(['role_id' => $r, 'model_type' => 'App\\Models\\User', 'model_id' => $u]);
        }

        $kategori = $s->table('kategori_barangs')->insertGetId($t(['nama_kategori_barang' => 'Kategori Impor Uji']));
        $barang = $s->table('barangs')->insertGetId($t(['kategori_barang_id' => $kategori, 'nama_barang' => 'Seragam', 'penyedia_id' => $penyedia]));
        $gudang = $s->table('gudangs')->insertGetId($t(['nama_gudang' => 'Gudang', 'penyedia_id' => $penyedia]));
        $co = $s->table('customer_orders')->insertGetId($t(['nomor' => 'CO-0001', 'tanggal' => '2025-08-02', 'customer_id' => $customer, 'penyedia_id' => $penyedia, 'created_by' => $uAdmin, 'created_at' => '2025-08-02 08:00:00']));
        $item = $s->table('customer_order_barangs')->insertGetId($t(['customer_order_id' => $co, 'barang_id' => $barang, 'qty' => 10]));
        $anak = $s->table('customer_order_barangs')->insertGetId($t(['customer_order_id' => $co, 'barang_id' => $barang, 'qty' => 2, 'parent_id' => $item]));
        $keluar = $s->table('pengeluarans')->insertGetId($t(['nomor' => 'PB-0001', 'tanggal' => '2025-08-03', 'customer_id' => $customer, 'customer_order_id' => $co, 'gudang_id' => $gudang]));
        $sj1 = $s->table('surat_jalan_customers')->insertGetId($t(['nomor_surat_jalan' => 'SJ-1', 'tanggal' => '2025-08-04', 'customer_order_id' => $co, 'customer_id' => $customer]));
        $sj2 = $s->table('surat_jalan_customers')->insertGetId($t(['nomor_surat_jalan' => 'SJ-2', 'tanggal' => '2025-08-04', 'customer_order_id' => $co, 'customer_id' => $customer]));
        $s->table('surat_jalan_customers')->where('id', $sj1)->update(['gabung_ke_id' => $sj2]);
        $s->table('stok_barangs')->insert($t(['barang_id' => $barang, 'gudang_id' => $gudang, 'qty' => -10, 'ref_model' => 'App\\Models\\Pengeluaran', 'ref_id' => $keluar]));
        $s->table('stok_barangs')->insert($t(['barang_id' => $barang, 'gudang_id' => $gudang, 'qty' => 5, 'ref_model' => 'App\\Models\\Pengeluaran', 'ref_id' => 999999]));
        $s->table('media')->insert($t(['mediable_type' => 'App\\Models\\SuratJalanCustomer', 'mediable_id' => $sj1, 'collection' => 'foto', 'disk' => 'public', 'path' => 'media/pengiriman/foto1.jpg']));
        $s->table('media')->insert($t(['mediable_type' => 'App\\Models\\CustomerOrder', 'mediable_id' => $co, 'collection' => 'bukti_terima_sekolah', 'disk' => 'local', 'path' => "bukti_terima_sekolah/{$co}/a.jpg"]));
        $s->table('siswas')->insert($t(['nama' => 'Budi', 'id_sekolah' => $customer]));

        foreach (['app_name' => 'SILACAK LAMA', 'company_name' => 'PT. LAMA', 'company_signer_name' => 'Direktur Lama', 'bast_contract_number' => 'KONTRAK/LAMA'] as $k => $v) {
            $s->table('settings')->insert($t(['nama_setting' => $k, 'deskripsi' => $v]));
        }

        $this->id = compact('uAdmin', 'uSekolah', 'uSekolahRole', 'customer', 'co', 'item', 'anak', 'sj1', 'sj2', 'keluar', 'penyedia');
    }

    private function idBaru(string $tabel, int $lama): int
    {
        return (int) DB::table('id_lama')->where('tabel', $tabel)->where('id_lama', $lama)->value('id_baru');
    }

    private function impor(array $opsi = []): int
    {
        return Artisan::call('proyek:impor', array_merge([
            'kode' => 'proyekuji',
            '--sumber-database' => $this->dbSumber,
            '--force' => true,
            '--url-file' => 'https://lama.test',
        ], $opsi));
    }

    public function test_mode_uji_tidak_menyimpan_apa_pun(): void
    {
        $users = DB::table('users')->count();

        $this->assertSame(0, $this->impor(['--uji' => true, '--tanpa-file' => true]), Artisan::output());
        $this->assertSame($users, DB::table('users')->count());
        $this->assertNull(Proyek::query()->where('kode', 'proyekuji')->first());
        $this->assertSame(0, DB::table('id_lama')->count());
    }

    public function test_impor_menerjemahkan_id_dan_mengunduh_foto(): void
    {
        Storage::fake('public');
        Http::fake([
            'lama.test/storage/media/pengiriman/foto1.jpg' => Http::response('isi-foto', 200),
            '*' => Http::response('', 404),
        ]);

        $hasil = $this->impor();
        $keluaran = Artisan::output();
        $this->assertSame(0, $hasil, $keluaran);

        $proyek = Proyek::query()->where('kode', 'proyekuji')->firstOrFail();
        $this->assertSame('SILACAK LAMA', $proyek->nama_aplikasi);
        $this->assertSame('PT. LAMA', $proyek->nama_perusahaan);
        $this->assertSame('Direktur Lama', $proyek->penandatangan_nama);
        $this->assertSame('KONTRAK/LAMA', $proyek->nomor_kontrak);
        $this->assertSame('2025-08-02', $proyek->tanggal_mulai->toDateString());

        // Username admin diberi awalan, akun sekolah tetap.
        $admin = DB::table('users')->find($this->idBaru('users', $this->id['uAdmin']));
        $this->assertSame('proyekuji_admin', $admin->username);
        $this->assertSame($proyek->id, (int) $admin->proyek_id);
        $this->assertSame($this->idBaru('penyedias', $this->id['penyedia']), (int) $admin->penyedia_id);
        $this->assertSame('30401', DB::table('users')->where('id', $this->idBaru('users', $this->id['uSekolah']))->value('username'));
        $this->assertSame('smkn2', DB::table('users')->where('id', $this->idBaru('users', $this->id['uSekolahRole']))->value('username'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia', $admin->password));

        // Siklus users <-> penyedias dan customers.
        $penyedia = DB::table('penyedias')->find($this->idBaru('penyedias', $this->id['penyedia']));
        $this->assertSame((int) $admin->id, (int) $penyedia->owner_user_id);
        $this->assertSame($this->idBaru('customers', $this->id['customer']), (int) DB::table('users')->where('id', $this->idBaru('users', $this->id['uSekolah']))->value('customer_id'));

        // Rujukan antar tabel dan ke baris sendiri.
        $co = DB::table('customer_orders')->find($this->idBaru('customer_orders', $this->id['co']));
        $this->assertSame($this->idBaru('customers', $this->id['customer']), (int) $co->customer_id);
        $this->assertSame((int) $admin->id, (int) $co->created_by);
        $this->assertSame($proyek->id, (int) $co->proyek_id);
        $this->assertSame($this->idBaru('customer_order_barangs', $this->id['item']), (int) DB::table('customer_order_barangs')->where('id', $this->idBaru('customer_order_barangs', $this->id['anak']))->value('parent_id'));
        $this->assertSame($this->idBaru('surat_jalan_customers', $this->id['sj2']), (int) DB::table('surat_jalan_customers')->where('id', $this->idBaru('surat_jalan_customers', $this->id['sj1']))->value('gabung_ke_id'));
        $this->assertSame($this->idBaru('customers', $this->id['customer']), (int) DB::table('siswas')->where('proyek_id', $proyek->id)->value('id_sekolah'));

        // Morph: media, stok, role.
        $this->assertSame($this->idBaru('surat_jalan_customers', $this->id['sj1']), (int) DB::table('media')->where('path', 'media/pengiriman/foto1.jpg')->value('mediable_id'));
        $stok = DB::table('stok_barangs')->where('proyek_id', $proyek->id)->orderBy('id')->get();
        $this->assertCount(2, $stok);
        $this->assertSame($this->idBaru('pengeluarans', $this->id['keluar']), (int) $stok[0]->ref_id);
        $this->assertNull($stok[1]->ref_id); // rujukan lama sudah tidak ada, mutasi stok tetap ada
        $role = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_id', $admin->id)->where('model_type', 'App\\Models\\User')->first();
        $this->assertSame('admin_impor_uji', $role->name);
        $this->assertSame($proyek->id, (int) $role->proyek_id);
        $this->assertTrue(DB::table('role_has_permissions')->where('role_id', $role->role_id)
            ->join('permissions', 'permissions.id', '=', 'permission_id')->where('permissions.name', 'impor.uji.view')->exists());

        // Login sebagai admin proyek hanya melihat data proyeknya.
        $this->actingAs(\App\Models\User::query()->findOrFail($admin->id));
        $this->assertSame([(int) $co->id], \App\Models\CustomerOrder::query()->pluck('id')->map(fn ($id) => (int) $id)->all());

        // Foto di disk public diunduh; file private hanya dilaporkan.
        Storage::disk('public')->assertExists('media/pengiriman/foto1.jpg');
        $this->assertSame('isi-foto', Storage::disk('public')->get('media/pengiriman/foto1.jpg'));
        Http::assertSentCount(1);
        $this->assertStringContainsString('disk private', $keluaran);
    }

    public function test_impor_tidak_bisa_diulang(): void
    {
        $this->assertSame(0, $this->impor(['--tanpa-file' => true]), Artisan::output());
        $jumlah = DB::table('customer_orders')->count();

        $this->assertSame(1, $this->impor(['--tanpa-file' => true]));
        $this->assertStringContainsString('sudah pernah diimpor', Artisan::output());
        $this->assertSame($jumlah, DB::table('customer_orders')->count());
    }

    public function test_akun_bentrok_membatalkan_impor_sebelum_menulis(): void
    {
        DB::table('users')->insert(['name' => 'X', 'username' => '30401', 'email' => 'lain@uji.test', 'password' => 'x']);

        $this->assertSame(1, $this->impor(['--tanpa-file' => true]));
        $this->assertStringContainsString('username 30401', Artisan::output());
        $this->assertNull(Proyek::query()->where('kode', 'proyekuji')->first());
    }
}
