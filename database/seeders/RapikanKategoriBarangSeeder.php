<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Kategori yang disepakati 29 Oktober 2026. Nasional dan olahraga digabung ke
 * Baju/Celana; Tas Sekolah, Tas Spunbond, Tas, dan Sepatu tetap terpisah.
 * Dipanggil migration 2026_10_29_000001_rapikan_kategori_barang agar ikut deploy.
 *
 * Manual: php artisan db:seed --class=RapikanKategoriBarangSeeder
 * Pratinjau tanpa menulis: SEEDER_DRY_RUN=true php artisan db:seed --class=RapikanKategoriBarangSeeder
 */
class RapikanKategoriBarangSeeder extends Seeder
{
    private const PENANDA = 'rapikan-kategori-barang-2026-10-29';

    private const KATEGORI = [
        'Tas Spunbond' => ['fas fa-shopping-bag', 'chip-tas'],
        'Gamis' => ['fas fa-mosque', 'chip-baju'],
        'Peci' => ['fas fa-hat-cowboy', 'chip-default'],
        'Jilbab' => ['fas fa-user-circle', 'chip-default'],
        'Alat Tulis Sekolah' => ['fas fa-pencil-alt', 'chip-default'],
        'Bet Sekolah' => ['fas fa-id-badge', 'chip-default'],
        'Baju' => ['fas fa-tshirt', 'chip-baju'],
        'Celana' => ['fas fa-male', 'chip-celana'],
        'Rok' => ['fas fa-female', 'chip-rok'],
        'Batik' => ['fas fa-swatchbook', 'chip-batik'],
        'Rompi' => ['fas fa-user-tie', 'chip-rompi'],
        'Dasi' => ['fas fa-user-tie', 'chip-default'],
        'Kaos Kaki' => ['fas fa-socks', 'chip-default'],
        'Topi' => ['fas fa-hat-cowboy', 'chip-default'],
        'Tas Sekolah' => ['fas fa-shopping-bag', 'chip-tas'],
        'Tas' => ['fas fa-shopping-bag', 'chip-tas'],
        'Sepatu' => ['fas fa-shoe-prints', 'chip-sepatu'],
    ];

    private const ALIAS = [
        'Baju' => ['Baju Nasional', 'Baju Olahraga'],
        'Celana' => ['Celana Nasional', 'Celana Olahraga'],
        'Alat Tulis Sekolah' => ['ATS'],
    ];

    public function run(): void
    {
        $this->terapkan(filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN));
    }

    /** Nama menjadi acuan utama, termasuk kode jilbab JL03 dan awalan PRIA/WANITA. */
    public function kategoriUntuk(string $nama): ?string
    {
        $nama = $this->normalisasi($nama);
        $nama = preg_replace('/^V\d+\s*-\s*/', '', $nama);
        $nama = preg_replace('/^(?:PRIA|WANITA)\s*-\s*/', '', $nama);

        // Jenis yang lebih spesifik diperiksa lebih dulu: ROMPI BATIK bukan Batik,
        // BAJU BATIK bukan Baju, dan TAS SPUNBOND bukan Tas Sekolah/Tas.
        $aturan = [
            'Rompi' => '/^ROMPI\b/',
            'Batik' => '/^(?:BAJU\s+)?BATIK\b/',
            'Tas Spunbond' => '/^TAS\s+SPUNBOND\b/',
            'Tas Sekolah' => '/^TAS\s+SEKOLAH\b/',
            'Tas' => '/^TAS\b/',
            'Gamis' => '/^GAMIS\b/',
            'Peci' => '/^PECI\b/',
            'Jilbab' => '/^JILBAB\b/',
            'Alat Tulis Sekolah' => '/^(?:ALAT\s+TULIS\s+SEKOLAH|ATS|ATK)\b/',
            'Bet Sekolah' => '/^BET\b/',
            'Baju' => '/^BAJU\b/',
            'Celana' => '/^CELANA\b/',
            'Rok' => '/^ROK\b/',
            'Dasi' => '/^DASI\b/',
            'Kaos Kaki' => '/^KAOS\s+KAKI\b/',
            'Topi' => '/^TOPI\b/',
            'Sepatu' => '/^SEPATU\b/',
        ];

        foreach ($aturan as $kategori => $pola) {
            if (preg_match($pola, $nama)) {
                return $kategori;
            }
        }

        return null;
    }

    /** Barang yang tidak dikenali dan barang terhapus tidak diubah. */
    public function terapkan(bool $dryRun = false): array
    {
        $hasil = DB::transaction(function () use ($dryRun) {
            $query = DB::table('barangs')->whereNull('deleted_at')->orderBy('id');
            $barangs = ($dryRun ? $query : $query->lockForUpdate())->get();
            $hasil = ['kategori' => array_fill_keys(array_keys(self::KATEGORI), 0), 'barang_diubah' => 0, 'tidak_dikenali' => []];
            $kelompok = [];
            foreach ($barangs as $barang) {
                $nama = $this->kategoriUntuk((string) $barang->nama_barang);
                if ($nama === null) {
                    $hasil['tidak_dikenali'][] = $barang->id;

                    continue;
                }
                $hasil['kategori'][$nama]++;
                $kelompok[($barang->penyedia_id ?? 'global').'|'.$nama][] = $barang;
            }

            // Pratinjau hanya membaca, termasuk saat master kategori belum ada.
            if ($dryRun) {
                return $hasil;
            }

            $userId = DB::table('users')->where('email', 'superadmin@superadmin.com')->value('id')
                ?? DB::table('users')->min('id');
            $penyediaIds = $barangs->pluck('penyedia_id')->unique()->values()->all() ?: [null];
            foreach ($penyediaIds as $penyediaId) {
                foreach (array_keys(self::KATEGORI) as $nama) {
                    $kategoriId = $this->kategori($nama, $penyediaId, $userId);
                    $rows = $kelompok[($penyediaId ?? 'global').'|'.$nama] ?? [];
                    $berubah = array_values(array_filter($rows, fn (object $row) => $row->kategori_barang_id === null || (int) $row->kategori_barang_id !== $kategoriId));
                    foreach (array_chunk($berubah, 500) as $putaran) {
                        $subkategoriIds = array_filter(array_column($putaran, 'sub_kategori_barang_id'));
                        if ($subkategoriIds !== [] && DB::table('sub_kategori_barangs')->whereIn('id', $subkategoriIds)
                            ->where(fn ($query) => $query->whereNull('kategori_barang_id')->orWhere('kategori_barang_id', '!=', $kategoriId))->exists()) {
                            throw new RuntimeException('Subkategori barang belum sesuai dengan kategori '.$nama.'; sesuaikan subkategori dahulu.');
                        }
                        $baru = ['kategori_barang_id' => $kategoriId, 'last_updated_by' => $userId, 'updated_at' => now()->toDateTimeString()];
                        DB::table('barangs')->whereIn('id', array_column($putaran, 'id'))->update($baru);
                        $this->catat(Barang::class, 'updated', array_map(fn (object $row) => [
                            $row->id, array_intersect_key((array) $row, $baru), $baru,
                        ], $putaran), $userId);
                        $hasil['barang_diubah'] += count($putaran);
                    }
                }

                // Arsipkan alias yang sudah kosong. Jangan hapus fisik: FK kategori
                // memakai CASCADE, dan barang terhapus/subkategori tetap diperiksa.
                $alias = array_map($this->normalisasi(...), array_merge(...array_values(self::ALIAS)));
                $lama = DB::table('kategori_barangs')->where('penyedia_id', $penyediaId)->whereNull('deleted_at')->get();
                foreach ($lama as $kategori) {
                    if (in_array($this->normalisasi((string) $kategori->nama_kategori_barang), $alias, true) && ! $this->dipakai($kategori->id)) {
                        $this->ubahKategori($kategori, ['deleted_at' => now()->toDateTimeString(), 'deleted_by' => $userId], $userId);
                    }
                }
            }

            return $hasil;
        });

        $pesan = ($dryRun ? 'PRATINJAU: ' : 'Selesai: ').array_sum($hasil['kategori']).' barang dikenali; '
            .$hasil['barang_diubah'].' barang diubah; '.count($hasil['tidak_dikenali']).' barang tidak dikenali.';
        foreach ($hasil['kategori'] as $nama => $jumlah) {
            $pesan .= PHP_EOL.'  '.$nama.': '.$jumlah;
        }
        if ($hasil['tidak_dikenali'] !== []) {
            $pesan .= PHP_EOL.'  Periksa barang id: '.implode(', ', $hasil['tidak_dikenali']);
        }
        $this->lapor($pesan);

        return $hasil;
    }

    /** Kembalikan hanya nilai yang masih sama dengan hasil seeder. */
    public function batalkan(): void
    {
        DB::transaction(function () {
            $audits = DB::table('audits')->where('tags', self::PENANDA)->orderByDesc('id')->lockForUpdate()->get();
            foreach ($audits as $audit) {
                $table = $audit->auditable_type === Barang::class ? 'barangs' : 'kategori_barangs';
                $baru = json_decode($audit->new_values, true, 512, JSON_THROW_ON_ERROR);
                $row = DB::table($table)->where('id', $audit->auditable_id)->lockForUpdate()->first();
                if ($row) {
                    $query = DB::table($table)->where('id', $audit->auditable_id)->where($baru);
                    if (! $query->exists() || ($audit->event === 'created' && $this->dipakai($audit->auditable_id))) {
                        $this->lapor('Rollback melewati '.$table.' id '.$audit->auditable_id.': sudah berubah atau masih dipakai.');

                        continue;
                    }
                    if ($audit->event === 'created') {
                        $query->delete();
                    } else {
                        $query->update(json_decode($audit->old_values, true, 512, JSON_THROW_ON_ERROR));
                    }
                }
                DB::table('audits')->where('id', $audit->id)->delete();
            }
        });
    }

    private function kategori(string $nama, ?int $penyediaId, ?int $userId): int
    {
        $semua = DB::table('kategori_barangs')->where('penyedia_id', $penyediaId)->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->get();
        $ada = null;
        foreach ([$nama, ...(self::ALIAS[$nama] ?? [])] as $pilihan) {
            $cocok = $semua->filter(fn (object $row) => $this->normalisasi((string) $row->nama_kategori_barang) === $this->normalisasi($pilihan));
            if ($cocok->count() > 1) {
                throw new RuntimeException('Kategori '.$pilihan.' duplikat untuk penyedia '.($penyediaId ?? 'global').'; periksa dahulu.');
            }
            if ($ada = $cocok->first()) {
                break;
            }
        }
        [$icon, $class] = self::KATEGORI[$nama];
        if ($ada) {
            $perubahan = ['nama_kategori_barang' => $nama];
            foreach (compact('icon', 'class') as $kolom => $nilai) {
                if (trim((string) $ada->{$kolom}) === '') {
                    $perubahan[$kolom] = $nilai;
                }
            }
            $this->ubahKategori($ada, $perubahan, $userId);

            return (int) $ada->id;
        }

        $baru = ['nama_kategori_barang' => $nama, 'penyedia_id' => $penyediaId, 'icon' => $icon, 'class' => $class,
            'deskripsi' => null, 'created_by' => $userId, 'last_updated_by' => $userId,
            'deleted_at' => null, 'deleted_by' => null, 'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()];
        $id = DB::table('kategori_barangs')->insertGetId($baru);
        $this->catat(KategoriBarang::class, 'created', [[$id, [], $baru]], $userId);

        return $id;
    }

    private function ubahKategori(object $row, array $perubahan, ?int $userId): void
    {
        $perubahan = array_filter($perubahan, fn ($nilai, $kolom) => $row->{$kolom} !== $nilai, ARRAY_FILTER_USE_BOTH);
        if ($perubahan === []) {
            return;
        }
        $baru = $perubahan + ['last_updated_by' => $userId, 'updated_at' => now()->toDateTimeString()];
        DB::table('kategori_barangs')->where('id', $row->id)->update($baru);
        $this->catat(KategoriBarang::class, 'updated', [[$row->id, array_intersect_key((array) $row, $baru), $baru]], $userId);
    }

    private function dipakai(int $id): bool
    {
        return DB::table('barangs')->where('kategori_barang_id', $id)->exists()
            || DB::table('sub_kategori_barangs')->where('kategori_barang_id', $id)->exists();
    }

    private function catat(string $model, string $event, array $perubahan, ?int $userId): void
    {
        DB::table('audits')->insert(array_map(fn (array $row) => [
            'user_type' => $userId ? User::class : null, 'user_id' => $userId,
            'event' => $event, 'auditable_type' => $model, 'auditable_id' => $row[0],
            'old_values' => json_encode($row[1], JSON_THROW_ON_ERROR), 'new_values' => json_encode($row[2], JSON_THROW_ON_ERROR),
            'url' => 'console', 'tags' => self::PENANDA, 'created_at' => now(), 'updated_at' => now(),
        ], $perubahan));
    }

    private function normalisasi(string $nama): string
    {
        return strtoupper(trim(preg_replace('/\s+/u', ' ', $nama)));
    }

    private function lapor(string $pesan): void
    {
        if ($this->command) {
            $this->command->info($pesan);
        } elseif (app()->runningInConsole() && ! app()->runningUnitTests()) {
            (new ConsoleOutput)->writeln(PHP_EOL.'  '.$pesan);
        }
    }
}
