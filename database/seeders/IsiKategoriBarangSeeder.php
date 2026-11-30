<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Mengisi kategori barang yang masih kosong (kategori_barang_id NULL) ke 9 kategori: Baju
 * Nasional, Celana Nasional, Rok, Baju Olahraga, Celana Olahraga, Batik, Rompi, Tas, dan
 * Sepatu. Barang dikenali dari awalan kodenya dan namanya, sesuai mockup yang disetujui
 * 15 Oktober 2026 (1.666 barang Barito Utara, semuanya masuk tepat satu kategori).
 *
 * Barang yang sudah punya kategori tidak disentuh. Kategori dicari dulu berdasarkan nama
 * (dan penyedia barangnya); hanya kategori yang benar-benar dipakai yang dibuat, jadi
 * database tanpa barang seperti ini tidak berubah. Setiap perubahan dicatat di tabel audits
 * (tags = PENANDA), dan catatan itu dipakai untuk membatalkan.
 *
 * Dijalankan oleh migration 2026_10_15_000002_isi_kategori_barang, jadi hanya sekali.
 * Bisa juga manual:
 *   php artisan db:seed --class=IsiKategoriBarangSeeder
 *   SEEDER_DRY_RUN=true php artisan db:seed --class=IsiKategoriBarangSeeder
 */
class IsiKategoriBarangSeeder extends Seeder
{
    /** Penanda baris audit perubahan seeder ini, dipakai untuk membatalkan. */
    private const PENANDA = 'isi-kategori-barang';

    /**
     * Kategori, urut seperti di mockup. Barang masuk kategori pertama yang cocok: awalan kode
     * (huruf sebelum angka atau tanda hubung, misalnya N001 => N, OL-001 => OL) sama, dan nama
     * barang (huruf besar, spasi ganda dirapikan) cocok dengan polanya.
     */
    private const KATEGORI = [
        'Baju Nasional' => ['kode' => 'N', 'nama' => '/BAJU/', 'icon' => 'fas fa-tshirt', 'class' => 'chip-baju'],
        'Celana Nasional' => ['kode' => 'N', 'nama' => '/CELANA/', 'icon' => 'fas fa-male', 'class' => 'chip-celana'],
        'Rok' => ['kode' => 'N', 'nama' => '/^ROK\b/', 'icon' => 'fas fa-female', 'class' => 'chip-rok'],
        'Baju Olahraga' => ['kode' => 'OL', 'nama' => '/^BAJU OLAHRAGA\b/', 'icon' => 'fas fa-running', 'class' => 'chip-baju-olahraga'],
        'Celana Olahraga' => ['kode' => 'OL', 'nama' => '/^CELANA OLAHRAGA\b/', 'icon' => 'fas fa-futbol', 'class' => 'chip-celana-olahraga'],
        'Batik' => ['kode' => 'BT', 'nama' => '/BATIK/', 'icon' => 'fas fa-swatchbook', 'class' => 'chip-batik'],
        'Rompi' => ['kode' => 'RP', 'nama' => '/^ROMPI\b/', 'icon' => 'fas fa-user-tie', 'class' => 'chip-rompi'],
        'Tas' => ['kode' => 'TS', 'nama' => '/^TAS\b/', 'icon' => 'fas fa-shopping-bag', 'class' => 'chip-tas'],
        'Sepatu' => ['kode' => 'SP', 'nama' => '/^SEPATU\b/', 'icon' => 'fas fa-shoe-prints', 'class' => 'chip-sepatu'],
    ];

    /** Jumlah id per kueri update, supaya daftar id tidak terlalu panjang. */
    private const PER_PUTARAN = 500;

    public function run(): void
    {
        $this->terapkan(filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * Isi kategori barang yang masih kosong. Barang yang sudah berkategori dilewati, jadi aman
     * dijalankan ulang.
     */
    public function terapkan(bool $dryRun = false): void
    {
        if (! Schema::hasTable('barangs') || ! Schema::hasTable('kategori_barangs')) {
            return;
        }

        $kosong = DB::table('barangs')->whereNull('kategori_barang_id')->orderBy('id')->get(['id', 'kode_barang', 'nama_barang', 'penyedia_id']);
        if ($kosong->isEmpty()) {
            $this->lapor('info', 'Semua barang sudah punya kategori, tidak ada yang diubah.');

            return;
        }

        // [nama kategori, penyedia] => id barang
        $kelompok = [];
        $tanpa = 0;
        foreach ($kosong as $barang) {
            $nama = $this->kategoriUntuk((string) $barang->kode_barang, (string) $barang->nama_barang);
            if ($nama === null) {
                $tanpa++;

                continue;
            }
            $kunci = $nama . '|' . ($barang->penyedia_id ?? '');
            $kelompok[$kunci] ??= ['nama' => $nama, 'penyedia_id' => $barang->penyedia_id !== null ? (int) $barang->penyedia_id : null, 'ids' => []];
            $kelompok[$kunci]['ids'][] = (int) $barang->id;
        }
        if ($kelompok === []) {
            $this->lapor('info', $kosong->count() . ' barang tanpa kategori, tapi tidak ada yang cocok dengan aturan; tidak ada yang diubah.');

            return;
        }

        // Urut seperti KATEGORI, supaya kategori baru dibuat dengan urutan yang sama.
        $urutan = array_flip(array_keys(self::KATEGORI));
        uasort($kelompok, fn (array $a, array $b) => $urutan[$a['nama']] <=> $urutan[$b['nama']] ?: ($a['penyedia_id'] <=> $b['penyedia_id']));

        $userId = User::where('email', 'superadmin@superadmin.com')->value('id') ?? User::min('id');
        $baris = [];

        DB::beginTransaction();
        try {
            foreach ($kelompok as $grup) {
                [$kategoriId, $keterangan] = $this->kategori($grup['nama'], $grup['penyedia_id'], $userId);
                $diisi = $this->isiBarang($grup['ids'], $kategoriId, $userId);
                $baris[] = sprintf('  %-16s %5s barang -> kategori id %d (%s)', $grup['nama'], number_format($diisi, 0, ',', '.'), $kategoriId, $keterangan);
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $jumlah = array_sum(array_map(fn (array $grup) => count($grup['ids']), $kelompok));
        $this->lapor('info', sprintf(
            '%s %s barang diberi kategori%s.',
            $dryRun ? 'DRY RUN, dibatalkan:' : 'Selesai:',
            number_format($jumlah, 0, ',', '.'),
            $tanpa > 0 ? ', ' . number_format($tanpa, 0, ',', '.') . ' barang tetap tanpa kategori karena tidak cocok dengan aturan' : ''
        ) . PHP_EOL . implode(PHP_EOL, $baris));
    }

    /**
     * Batalkan terapkan(): kosongkan lagi kategori barang yang diisi seeder ini (bila belum
     * diganti), kembalikan ikon/kelas kategori yang dilengkapi, lalu hapus kategori yang dibuat
     * seeder ini bila sudah tidak dipakai barang atau sub kategori mana pun.
     */
    public function batalkan(): void
    {
        if (! Schema::hasTable('audits') || ! Schema::hasTable('barangs')) {
            return;
        }

        $audit = DB::table('audits')->where('tags', self::PENANDA)->orderBy('id')->get();
        if ($audit->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($audit) {
            // Barang: hanya yang kategorinya masih sama dengan isian seeder ini.
            $audit->where('auditable_type', Barang::class)
                ->groupBy(fn (object $row) => json_decode($row->new_values, true)['kategori_barang_id'])
                ->each(function (Collection $rows, $kategoriId) {
                    foreach ($rows->pluck('auditable_id')->chunk(self::PER_PUTARAN) as $ids) {
                        DB::table('barangs')
                            ->whereIn('id', $ids->all())
                            ->where('kategori_barang_id', $kategoriId)
                            ->update(['kategori_barang_id' => null]);
                    }
                });

            foreach ($audit->where('auditable_type', KategoriBarang::class) as $row) {
                $id = (int) $row->auditable_id;

                if ($row->event === 'updated') {
                    // Ikon/kelas yang dilengkapi dikembalikan bila belum diganti orang lain.
                    $lama = json_decode($row->old_values, true);
                    $baru = json_decode($row->new_values, true);
                    $sekarang = (array) DB::table('kategori_barangs')->where('id', $id)->first(array_keys($baru));
                    if ($sekarang == $baru) {
                        DB::table('kategori_barangs')->where('id', $id)->update($lama);
                    }

                    continue;
                }

                // FK barangs dan sub kategori ke kategori memakai ON DELETE CASCADE, jadi kategori
                // yang masih dipakai (termasuk oleh barang yang dihapus) tidak boleh dihapus.
                $dipakai = DB::table('barangs')->where('kategori_barang_id', $id)->exists()
                    || (Schema::hasTable('sub_kategori_barangs') && DB::table('sub_kategori_barangs')->where('kategori_barang_id', $id)->exists());
                if ($dipakai) {
                    $this->lapor('warn', 'Kategori id ' . $id . ' tidak dihapus karena masih dipakai.');

                    continue;
                }
                DB::table('kategori_barangs')->where('id', $id)->delete();
            }

            DB::table('audits')->whereIn('id', $audit->pluck('id'))->delete();
        });
    }

    private function kategoriUntuk(string $kode, string $nama): ?string
    {
        $awalan = preg_replace('/[^A-Z].*$/', '', strtoupper(trim($kode)));
        $nama = strtoupper(preg_replace('/\s+/', ' ', trim($nama)));

        foreach (self::KATEGORI as $kategori => $aturan) {
            if ($awalan === $aturan['kode'] && preg_match($aturan['nama'], $nama)) {
                return $kategori;
            }
        }

        return null;
    }

    /**
     * Kategori dengan nama dan penyedia ini; dibuat bila belum ada. Ikon dan kelas chip yang
     * masih kosong dilengkapi, yang sudah terisi dibiarkan.
     *
     * @return array{0: int, 1: string} id kategori dan keterangannya
     */
    private function kategori(string $nama, ?int $penyediaId, ?int $userId): array
    {
        $tampilan = ['icon' => self::KATEGORI[$nama]['icon'], 'class' => self::KATEGORI[$nama]['class']];
        $ada = DB::table('kategori_barangs')
            ->where('nama_kategori_barang', $nama)
            ->where('penyedia_id', $penyediaId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();

        if (! $ada) {
            $id = DB::table('kategori_barangs')->insertGetId([
                'nama_kategori_barang' => $nama,
                'penyedia_id' => $penyediaId,
                ...$tampilan,
                'created_by' => $userId,
                'last_updated_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->catatAudit(KategoriBarang::class, 'created', [[$id, [], ['nama_kategori_barang' => $nama, 'penyedia_id' => $penyediaId] + $tampilan]], $userId);

            return [$id, 'baru'];
        }

        $lengkapi = array_filter($tampilan, fn (string $kolom) => trim((string) $ada->{$kolom}) === '', ARRAY_FILTER_USE_KEY);
        if ($lengkapi !== []) {
            DB::table('kategori_barangs')->where('id', $ada->id)->update($lengkapi + ['last_updated_by' => $userId, 'updated_at' => now()]);
            $lama = array_map(fn ($kolom) => $ada->{$kolom}, array_combine(array_keys($lengkapi), array_keys($lengkapi)));
            $this->catatAudit(KategoriBarang::class, 'updated', [[$ada->id, $lama, $lengkapi]], $userId);
        }

        return [(int) $ada->id, $lengkapi === [] ? 'sudah ada' : 'sudah ada, ikon/kelas dilengkapi'];
    }

    /**
     * @param  list<int>  $ids
     * @return int jumlah barang yang diisi
     */
    private function isiBarang(array $ids, int $kategoriId, ?int $userId): int
    {
        $diisi = 0;
        foreach (array_chunk($ids, self::PER_PUTARAN) as $putaran) {
            // Hanya yang masih kosong, kalau-kalau ada yang terisi sejak dibaca.
            $kosong = DB::table('barangs')->whereIn('id', $putaran)->whereNull('kategori_barang_id')->lockForUpdate()->pluck('id')->all();
            if ($kosong === []) {
                continue;
            }
            DB::table('barangs')->whereIn('id', $kosong)->update([
                'kategori_barang_id' => $kategoriId,
                'last_updated_by' => $userId,
                'updated_at' => now(),
            ]);
            $this->catatAudit(Barang::class, 'updated', array_map(
                fn (int $id) => [$id, ['kategori_barang_id' => null], ['kategori_barang_id' => $kategoriId]],
                $kosong
            ), $userId);
            $diisi += count($kosong);
        }

        return $diisi;
    }

    /**
     * Audit otomatis mati di console, jadi perubahan dicatat sendiri.
     *
     * @param  list<array{0: int, 1: array, 2: array}>  $perubahan  [id, nilai lama, nilai baru]
     */
    private function catatAudit(string $model, string $event, array $perubahan, ?int $userId): void
    {
        if (! Schema::hasTable('audits')) {
            return;
        }

        $waktu = now();
        DB::table('audits')->insert(array_map(fn (array $row) => [
            'user_type' => $userId ? User::class : null,
            'user_id' => $userId,
            'event' => $event,
            'auditable_type' => $model,
            'auditable_id' => $row[0],
            'old_values' => json_encode($row[1]),
            'new_values' => json_encode($row[2]),
            'url' => 'console',
            'tags' => self::PENANDA,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ], $perubahan));
    }

    /** Dari migration tidak ada command, jadi pesannya ditulis langsung ke layar php artisan migrate. */
    private function lapor(string $jenis, string $pesan): void
    {
        if ($this->command) {
            $jenis === 'warn' ? $this->command->warn($pesan) : $this->command->info($pesan);

            return;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            (new ConsoleOutput)->writeln(PHP_EOL . '  ' . $pesan);
        }
    }
}
