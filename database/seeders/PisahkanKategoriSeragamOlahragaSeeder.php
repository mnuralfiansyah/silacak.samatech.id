<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\SubKategoriBarang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Jalankan migrate dahulu. Manual: php artisan db:seed --class=PisahkanKategoriSeragamOlahragaSeeder */
class PisahkanKategoriSeragamOlahragaSeeder extends Seeder
{
    private const TAG = 'pisahkan-kategori-seragam-olahraga-2026-11-11';

    private const KATEGORI = [
        'Baju Seragam' => ['baju_seragam', 'fas fa-tshirt', 'chip-baju', ['Baju', 'Baju Nasional']],
        'Celana Seragam' => ['celana_seragam', 'fas fa-male', 'chip-celana', ['Celana', 'Celana Nasional']],
        'Baju Olahraga' => ['baju_olahraga', 'fas fa-tshirt', 'chip-baju', []],
        'Celana Olahraga' => ['celana_olahraga', 'fas fa-male', 'chip-celana', []],
    ];

    private const MODEL = [
        'barangs' => Barang::class,
        'kategori_barangs' => KategoriBarang::class,
        'sub_kategori_barangs' => SubKategoriBarang::class,
    ];

    public function run(): void
    {
        $hasil = $this->terapkan(filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN));
        $this->command?->info(json_encode($hasil, JSON_UNESCAPED_UNICODE));
    }

    public function kategoriUntuk(string $nama): ?string
    {
        // Gunakan pengenalan nama lama agar batik/rompi tetap pada kategorinya.
        $jenis = (new RapikanKategoriBarangSeeder)->kategoriUntuk($nama);
        if (! in_array($jenis, ['Baju', 'Celana'], true)) {
            return null;
        }

        return $jenis.(preg_match('/\bOLAH\s*RAGA\b/i', $nama) ? ' Olahraga' : ' Seragam');
    }

    public function terapkan(bool $dryRun = false): array
    {
        return DB::transaction(function () use ($dryRun) {
            $query = DB::table('barangs')->whereNull('deleted_at')->orderBy('id');
            $barangs = ($dryRun ? $query : $query->lockForUpdate())->get();
            $hasil = ['kategori' => array_fill_keys(array_keys(self::KATEGORI), 0), 'barang_diubah' => 0];
            foreach ($barangs as $barang) {
                if ($nama = $this->kategoriUntuk((string) $barang->nama_barang)) {
                    $hasil['kategori'][$nama]++;
                }
            }
            if ($dryRun) {
                return $hasil;
            }

            $userId = DB::table('users')->where('email', 'superadmin@superadmin.com')->value('id')
                ?? DB::table('users')->min('id');
            $penyediaIds = collect([null])->merge($barangs->pluck('penyedia_id'))
                ->merge(DB::table('kategori_barangs')->whereNull('deleted_at')->pluck('penyedia_id'))
                ->unique()->values();

            foreach ($penyediaIds as $penyediaId) {
                $kategoriIds = [];
                foreach (self::KATEGORI as $nama => [$kode, $icon, $class, $aliases]) {
                    $semua = DB::table('kategori_barangs')->where('penyedia_id', $penyediaId)
                        ->orderBy('id')->lockForUpdate()->get();
                    $row = null;
                    foreach ([$nama, ...$aliases] as $pilihan) {
                        $row = $semua->first(fn ($k) => $k->deleted_at === null
                            && $this->normalisasi($k->nama_kategori_barang) === $this->normalisasi($pilihan));
                        if ($row) {
                            break;
                        }
                    }
                    // Pulihkan kategori olahraga yang diarsipkan seeder sebelumnya.
                    $row ??= $semua->first(fn ($k) => $this->normalisasi($k->nama_kategori_barang) === $this->normalisasi($nama));
                    $values = ['nama_kategori_barang' => $nama, 'kode_kategori_barang' => $kode,
                        'icon' => $row?->icon ?: $icon, 'class' => $row?->class ?: $class,
                        'deleted_at' => null, 'deleted_by' => null];
                    if ($row) {
                        $this->ubah('kategori_barangs', $row, $values, $userId);
                        $kategoriIds[$nama] = (int) $row->id;
                    } else {
                        $kategoriIds[$nama] = $this->buat('kategori_barangs', $values + ['penyedia_id' => $penyediaId], $userId);
                    }
                }

                foreach ($barangs as $barang) {
                    if ($barang->penyedia_id !== $penyediaId || ! ($nama = $this->kategoriUntuk((string) $barang->nama_barang))) {
                        continue;
                    }
                    $kategoriId = $kategoriIds[$nama];
                    $subId = $barang->sub_kategori_barang_id;
                    if ($subId) {
                        $sub = DB::table('sub_kategori_barangs')->where('id', $subId)->first();
                        if ($sub && (int) $sub->kategori_barang_id !== $kategoriId) {
                            // Subkategori bisa dipakai seragam DAN olahraga. Salin ke
                            // kategori tujuan agar referensi barang lain tetap valid.
                            $salinan = DB::table('sub_kategori_barangs')->where('kategori_barang_id', $kategoriId)
                                ->where('nama_sub_kategori_barang', $sub->nama_sub_kategori_barang)
                                ->where('deskripsi', $sub->deskripsi)->whereNull('deleted_at')->orderBy('id')->first();
                            $subId = $salinan?->id ?? $this->buat('sub_kategori_barangs', [
                                'kategori_barang_id' => $kategoriId,
                                'nama_sub_kategori_barang' => $sub->nama_sub_kategori_barang,
                                'deskripsi' => $sub->deskripsi,
                            ], $userId);
                        }
                    }
                    if ($this->ubah('barangs', $barang, ['kategori_barang_id' => $kategoriId,
                        'sub_kategori_barang_id' => $subId], $userId)) {
                        $hasil['barang_diubah']++;
                    }
                }

                // Jangan menghapus fisik: foreign key kategori memakai CASCADE.
                $aliases = ['BAJU', 'CELANA', 'BAJU NASIONAL', 'CELANA NASIONAL'];
                foreach (DB::table('kategori_barangs')->where('penyedia_id', $penyediaId)->whereNull('deleted_at')->get() as $lama) {
                    if (in_array($this->normalisasi($lama->nama_kategori_barang), $aliases, true)
                        && ! $this->dipakai('kategori_barangs', $lama->id)) {
                        $this->ubah('kategori_barangs', $lama, ['deleted_at' => now()->toDateTimeString(), 'deleted_by' => $userId], $userId);
                    }
                }
            }

            return $hasil;
        });
    }

    /** Rollback hanya data yang masih sama dengan hasil seeder, bukan edit pengguna. */
    public function batalkan(): void
    {
        DB::transaction(function () {
            $audits = DB::table('audits')->where('tags', self::TAG)->orderByDesc('id')->lockForUpdate()->get();
            foreach ($audits as $audit) {
                $table = array_search($audit->auditable_type, self::MODEL, true);
                $baru = json_decode($audit->new_values, true, 512, JSON_THROW_ON_ERROR);
                $query = DB::table($table)->where('id', $audit->auditable_id)->where($baru);
                if (! $query->exists() || ($audit->event === 'created' && $this->dipakai($table, $audit->auditable_id))) {
                    continue;
                }
                if ($audit->event === 'created') {
                    $query->delete();
                } else {
                    $query->update(json_decode($audit->old_values, true, 512, JSON_THROW_ON_ERROR));
                }
                DB::table('audits')->where('id', $audit->id)->delete();
            }
        });
    }

    private function dipakai(string $table, int $id): bool
    {
        if ($table === 'sub_kategori_barangs') {
            return DB::table('barangs')->where('sub_kategori_barang_id', $id)->exists();
        }

        return DB::table('barangs')->where('kategori_barang_id', $id)->exists()
            || DB::table('sub_kategori_barangs')->where('kategori_barang_id', $id)->exists();
    }

    private function buat(string $table, array $values, ?int $userId): int
    {
        $values += ['created_by' => $userId, 'last_updated_by' => $userId,
            'created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString(),
            'deleted_at' => null, 'deleted_by' => null];
        $id = DB::table($table)->insertGetId($values);
        $this->catat($table, $id, 'created', [], $values, $userId);

        return $id;
    }

    private function ubah(string $table, object $row, array $values, ?int $userId): bool
    {
        $values = array_filter($values, fn ($value, $column) => $row->{$column} !== $value, ARRAY_FILTER_USE_BOTH);
        if ($values === []) {
            return false;
        }
        $values += ['last_updated_by' => $userId, 'updated_at' => now()->toDateTimeString()];
        DB::table($table)->where('id', $row->id)->update($values);
        $this->catat($table, $row->id, 'updated', array_intersect_key((array) $row, $values), $values, $userId);

        return true;
    }

    private function catat(string $table, int $id, string $event, array $old, array $new, ?int $userId): void
    {
        DB::table('audits')->insert([
            'user_type' => $userId ? User::class : null, 'user_id' => $userId,
            'event' => $event, 'auditable_type' => self::MODEL[$table], 'auditable_id' => $id,
            'old_values' => json_encode($old, JSON_THROW_ON_ERROR), 'new_values' => json_encode($new, JSON_THROW_ON_ERROR),
            'url' => 'console', 'tags' => self::TAG, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function normalisasi(?string $nama): string
    {
        return strtoupper(trim(preg_replace('/\s+/u', ' ', $nama ?? '')));
    }
}
