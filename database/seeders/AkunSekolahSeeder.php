<?php

namespace Database\Seeders;

use App\Helpers\MenuHelper;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Membuat akun login untuk setiap sekolah dari Data Sekolah (tabel customers).
 *
 *   Username = nomor sekolah (customers.no_wa) dengan pola 08, bukan 628.
 *              Contoh: 6281345618433 / +62 813-4561-8433 / 620081345618433 -> 081345618433
 *   Password = sekolah123
 *   Role     = sekolah
 *
 * Sekolah yang sudah punya akun tidak dibuatkan akun baru. Akun lamanya diubah: username
 * menjadi nomor sekolah pola 08 dan password menjadi sekolah123. Akun yang sudah sesuai
 * tidak disentuh sama sekali, jadi aman dijalankan berulang. Perlu diingat, menjalankan
 * ulang mengembalikan password akun yang sudah diganti sekolah menjadi sekolah123.
 *
 * Sekolah dilewati (tidak error, hanya dilaporkan) bila:
 *   - nomor sekolah kosong atau bukan nomor telepon;
 *   - nomornya sudah dipakai user lain, misalnya dua sekolah dengan kepala sekolah
 *     merangkap yang nomornya sama. Sekolah dengan id terkecil yang mendapat nomornya.
 *     Perbaiki nomor sekolah yang dilewati di Data Sekolah, lalu jalankan ulang seeder.
 * Sekolah yang sudah dihapus tidak dibuatkan akun.
 *
 * Semua perubahan dalam satu transaksi: kalau ada yang gagal, tidak ada yang tersimpan.
 *
 * Jalankan:
 *   php artisan db:seed --class=AkunSekolahSeeder
 *   SEEDER_DRY_RUN=true php artisan db:seed --class=AkunSekolahSeeder   (cek saja, tidak menyimpan)
 */
class AkunSekolahSeeder extends Seeder
{
    public const PASSWORD = 'sekolah123';

    private const ROLE = 'sekolah';

    /** @var array<string, list<array{0: string, 1: string, 2: string}>> */
    private array $hasil = [
        'dibuat' => [],
        'diubah' => [],
        'sudah sesuai' => [],
        'dilewati' => [],
    ];

    public function run(): void
    {
        $dryRun = filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN);

        // Customer memakai SoftDeletes, jadi sekolah yang sudah dihapus tidak ikut.
        $sekolahs = Customer::query()->orderBy('id')->get(['id', 'nama_customer', 'no_wa']);

        DB::beginTransaction();
        try {
            $role = Role::firstOrCreate(['name' => self::ROLE, 'guard_name' => 'web']);

            foreach ($sekolahs as $sekolah) {
                $this->proses($sekolah, $role);
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->lapor($sekolahs->count(), $dryRun);
    }

    /**
     * Ubah nomor telepon ke pola 08. Hasil null berarti nomornya kosong atau tidak masuk akal
     * sebagai nomor telepon (harus 9-14 digit, diawali 0 lalu bukan 0).
     */
    public static function nomorTelepon(?string $nomor): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $nomor);

        if (str_starts_with($angka, '62')) {
            $angka = substr($angka, 2);
        }

        $hasil = '0' . ltrim($angka, '0');

        return preg_match('/^0[1-9]\d{7,12}$/', $hasil) ? $hasil : null;
    }

    private function proses(Customer $sekolah, Role $role): void
    {
        $nama = (string) $sekolah->nama_customer;
        $username = self::nomorTelepon($sekolah->no_wa);

        if ($username === null) {
            $this->catat('dilewati', $nama, (string) $sekolah->no_wa, 'nomor sekolah kosong atau tidak valid');
            return;
        }

        // Kalau sekolah punya lebih dari satu akun, pakai yang username-nya sudah benar,
        // kalau tidak ada pakai yang paling lama. Akun lainnya dibiarkan.
        $akuns = User::where('customer_id', $sekolah->id)->whereNull('deleted_at')->orderBy('id')->get();
        $akun = $akuns->firstWhere('username', $username) ?? $akuns->first();

        // Login mencari user lewat username, jadi username tidak boleh dobel.
        $pemakai = User::where('username', $username)
            ->when($akun, fn ($q) => $q->where('id', '!=', $akun->id))
            ->first();

        if ($pemakai) {
            $milik = $pemakai->customer?->nama_customer ?? $pemakai->name ?? "user #{$pemakai->id}";
            $this->catat('dilewati', $nama, $username, "nomor sudah dipakai akun {$milik}");
            return;
        }

        if (! $akun) {
            $akun = User::create([
                'name' => $nama,
                'username' => $username,
                'email' => null,
                'password' => self::PASSWORD, // di-hash oleh cast 'hashed' di model User
                'customer_id' => $sekolah->id,
            ]);
            $akun->assignRole($role);
            $this->catat('dibuat', $nama, $username);
            return;
        }

        $ubah = [];
        $keterangan = [];
        if ($akun->username !== $username) {
            $ubah['username'] = $username;
            $keterangan[] = 'username lama ' . ($akun->username ?? '-');
        }
        if (! $this->passwordSudahSesuai($akun)) {
            $ubah['password'] = self::PASSWORD;
            $keterangan[] = 'password direset';
        }
        $perluRole = ! $akun->hasRole(self::ROLE);
        if ($perluRole) {
            $keterangan[] = 'role sekolah ditambahkan';
        }

        if (! $ubah && ! $perluRole) {
            $this->catat('sudah sesuai', $nama, $username);
            return;
        }

        if ($ubah) {
            $akun->forceFill($ubah)->save();
        }
        if ($perluRole) {
            $akun->assignRole($role);
        }
        MenuHelper::clearUserCache($akun->id);

        $this->catat('diubah', $nama, $username, implode(', ', $keterangan));
    }

    private function passwordSudahSesuai(User $akun): bool
    {
        try {
            return Hash::check(self::PASSWORD, (string) $akun->password);
        } catch (\RuntimeException) {
            // Hash lama dengan algoritma lain: anggap belum sesuai, nanti di-hash ulang.
            return false;
        }
    }

    private function catat(string $status, string $sekolah, string $username, string $keterangan = ''): void
    {
        $this->hasil[$status][] = [$sekolah, $username, $keterangan];
    }

    private function lapor(int $jumlahSekolah, bool $dryRun): void
    {
        if (! $this->command) {
            return;
        }

        foreach (['dibuat', 'diubah', 'dilewati'] as $status) {
            if ($this->hasil[$status]) {
                $this->command->line('');
                $this->command->line(strtoupper($status) . ':');
                $this->command->table(['Sekolah', 'Username', 'Keterangan'], $this->hasil[$status]);
            }
        }

        $this->command->line('');
        $this->command->info(sprintf(
            '%d sekolah: %d akun dibuat, %d diubah, %d sudah sesuai, %d dilewati. Password: %s',
            $jumlahSekolah,
            count($this->hasil['dibuat']),
            count($this->hasil['diubah']),
            count($this->hasil['sudah sesuai']),
            count($this->hasil['dilewati']),
            self::PASSWORD,
        ));

        if ($this->hasil['dilewati']) {
            $this->command->warn('Sekolah yang dilewati belum bisa login. Perbaiki nomor sekolahnya di Data Sekolah, lalu jalankan ulang seeder ini.');
        }

        if ($dryRun) {
            $this->command->warn('SEEDER_DRY_RUN aktif: tidak ada yang disimpan.');
        }
    }
}
