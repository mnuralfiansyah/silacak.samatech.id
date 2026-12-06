<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\SubKategoriBarang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Manual: SEEDER_PROYEK=<kode> php artisan db:seed --class=PisahkanKategoriBatikSeeder
 * Pratinjau: SEEDER_DRY_RUN=true SEEDER_PROYEK=<kode> php artisan db:seed --class=PisahkanKategoriBatikSeeder
 * Hanya relasi kategori/subkategori barang aktif; tidak mengubah gender atau transaksi.
 *
 * Satu kode dipakai banyak proyek, dan memisah Batik mengubah rincian BAST proyeknya, jadi
 * seeder hanya bekerja di satu proyek per jalan: barang dan kategori proyek lain tidak
 * dibaca atau diubah, dan kategori/subkategori baru diberi proyek_id proyek itu. Bila baru
 * ada satu proyek, SEEDER_PROYEK boleh kosong.
 */
class PisahkanKategoriBatikSeeder extends Seeder
{
    private const TAG = 'pisahkan-kategori-batik-2026-12-04';

    private const KATEGORI = ['Batik' => 'batik', 'Batik Pria' => 'batik_pria', 'Batik Wanita' => 'batik_wanita'];

    private const MODEL = ['barangs' => Barang::class, 'kategori_barangs' => KategoriBarang::class,
        'sub_kategori_barangs' => SubKategoriBarang::class];

    public function run(): void
    {
        $hasil = $this->terapkan(
            filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN),
            $this->proyekDipilih((string) env('SEEDER_PROYEK', ''))
        );
        $this->command?->info(json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * Id proyek dari kode SEEDER_PROYEK. Kosong hanya boleh bila baru ada satu proyek.
     * Null berarti database belum memakai tabel proyeks, jadi tidak ada yang disaring.
     */
    public function proyekDipilih(string $kode): ?int
    {
        if (! Schema::hasTable('proyeks')) {
            return null;
        }

        $proyeks = DB::table('proyeks')->whereNull('deleted_at')->orderBy('id')->get(['id', 'kode']);
        $kode = trim($kode);
        if ($kode === '') {
            if ($proyeks->count() === 1) {
                return (int) $proyeks->first()->id;
            }

            throw new RuntimeException('Ada '.$proyeks->count().' proyek. Pilih satu proyek dengan SEEDER_PROYEK=<kode>. '
                .'Kode proyek: '.($proyeks->pluck('kode')->implode(', ') ?: '-').'.');
        }

        $proyek = $proyeks->firstWhere('kode', $kode);
        if (! $proyek) {
            throw new RuntimeException('Proyek "'.$kode.'" tidak ditemukan. Kode proyek: '.($proyeks->pluck('kode')->implode(', ') ?: '-').'.');
        }

        return (int) $proyek->id;
    }

    public function kategoriUntuk(string $nama, ?string $gender = null): ?string
    {
        $nama = $this->normalisasi($nama);
        $awalan = 'V\d+|PRIA|WANITA|PUTRA|PUTRI|LAKI(?:[\s-]+LAKI)?|PEREMPUAN';
        $jenis = preg_replace('/^(?:(?:'.$awalan.')(?:\s*-\s*|\s+))+/u', '', $nama);
        // ROMPI BATIK, ROK BATIK, TAS BATIK bukan jenis Baju Batik.
        if (! preg_match('/^(?:BAJU\s+)?BATIK\b/u', $jenis)) {
            return null;
        }

        $pria = (bool) preg_match('/\b(?:PRIA|PUTRA|LAKI(?:[\s-]+LAKI)?|MALE)\b/u', $nama);
        $wanita = (bool) preg_match('/\b(?:WANITA|PUTRI|PEREMPUAN|FEMALE)\b/u', $nama);
        if (($pria && $wanita) || preg_match('/\bUNISEX\b/u', $nama)) {
            return 'Batik';
        }

        $dariNama = $pria ? 'Batik Pria' : ($wanita ? 'Batik Wanita' : null);
        $dariKolom = match ($this->normalisasi($gender ?? '')) {
            'PRIA', 'PUTRA', 'LAKI-LAKI', 'LAKI LAKI', 'LAKILAKI', 'L', 'LK', 'M', 'MALE' => 'Batik Pria',
            'WANITA', 'PUTRI', 'PEREMPUAN', 'P', 'PR', 'F', 'FEMALE' => 'Batik Wanita',
            default => null,
        };
        if ($dariNama && $dariKolom && $dariNama !== $dariKolom) {
            throw new RuntimeException('Penanda jenis kelamin pada nama dan kolom gender bertentangan.');
        }

        return $dariNama ?? $dariKolom ?? 'Batik';
    }

    /**
     * @param  int|null  $proyekId  proyek yang diproses; null hanya untuk database tanpa kolom proyek_id
     */
    public function terapkan(bool $dryRun = false, ?int $proyekId = null): array
    {
        $db = DB::connection();
        $driver = $db->getDriverName();
        $lock = null;
        if (! $dryRun) {
            // Nama kategori tidak UNIQUE. Lock database mencegah dua proses seeder
            // bersamaan membuat kategori yang sama, termasuk saat tabel masih kosong.
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $lock = 'batik:'.substr(hash('sha256', $db->getDatabaseName()), 0, 56);
                if ((int) $db->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$lock])->acquired !== 1) {
                    throw new RuntimeException('Seeder Batik sedang berjalan pada proses lain; coba kembali setelah selesai.');
                }
            } elseif ($driver !== 'sqlite') {
                throw new RuntimeException('Seeder Batik mendukung MySQL/MariaDB, serta SQLite untuk pengujian.');
            }
        }

        try {
            return $db->transaction(function () use ($dryRun, $proyekId) {
                // Barang dan kategori disaring ketat ke proyeknya. Subkategori dicari lewat id
                // atau kategori tujuan, yang sudah milik proyek ini.
                $milikProyek = fn ($query) => $query->when($proyekId !== null, fn ($q) => $q->where('proyek_id', $proyekId));
                $query = $milikProyek(DB::table('barangs'))->whereNull('deleted_at')
                    ->whereRaw('LOWER(nama_barang) LIKE ?', ['%batik%'])->orderBy('id');
                $barangs = ($dryRun ? $query : $query->lockForUpdate())->get();
                $targets = [];
                $hasil = ['dry_run' => $dryRun, 'proyek_id' => $proyekId, 'kategori' => array_fill_keys(array_keys(self::KATEGORI), 0),
                    'barang_diubah' => 0, 'kategori_dibuat' => 0, 'kategori_dipulihkan' => 0,
                    'subkategori_dibuat' => 0, 'subkategori_dipulihkan' => 0];
                foreach ($barangs as $barang) {
                    try {
                        $nama = $this->kategoriUntuk((string) $barang->nama_barang, $barang->gender);
                    } catch (RuntimeException $e) {
                        throw new RuntimeException('Barang ID '.$barang->id.': '.$e->getMessage(), 0, $e);
                    }
                    if ($nama !== null) {
                        $targets[$barang->id] = $nama;
                        $hasil['kategori'][$nama]++;
                    }
                }
                $barangs = $barangs->filter(fn ($b) => isset($targets[$b->id]));
                $kategoriQuery = $milikProyek(DB::table('kategori_barangs'))->orderBy('id');
                $proyekBaru = $proyekId !== null ? ['proyek_id' => $proyekId] : [];
                $subQuery = DB::table('sub_kategori_barangs')->orderBy('id');
                $kategori = ($dryRun ? $kategoriQuery : $kategoriQuery->lockForUpdate())->get();
                $subs = ($dryRun ? $subQuery : $subQuery->lockForUpdate())->get();
                $plan = [];
                $ids = [];
                foreach (collect([null])->merge($barangs->pluck('penyedia_id'))->unique()->values() as $penyediaId) {
                    foreach (self::KATEGORI as $nama => $kode) {
                        $cocok = $kategori->filter(fn ($k) => $k->penyedia_id == $penyediaId
                            && $this->normalisasi((string) $k->nama_kategori_barang) === $this->normalisasi($nama));
                        $row = $this->pilih($cocok, $nama.' / penyedia '.($penyediaId ?? 'global'));
                        if (! $row) {
                            $row = $this->rencanaBuat($plan, 'kategori_barangs', $proyekBaru + [
                                'nama_kategori_barang' => $nama, 'kode_kategori_barang' => $kode,
                                'penyedia_id' => $penyediaId, 'icon' => 'fas fa-swatchbook', 'class' => 'chip-batik',
                                'deskripsi' => null,
                            ]);
                            $kategori->push($row);
                            $hasil['kategori_dibuat']++;
                        } elseif ($row->deleted_at !== null) {
                            $this->rencanaUbah($plan, 'kategori_barangs', $row, ['deleted_at' => null, 'deleted_by' => null]);
                            $hasil['kategori_dipulihkan']++;
                        }
                        $ids[$penyediaId ?? 'global'][$nama] = (int) $row->id;
                    }
                }

                foreach ($barangs as $barang) {
                    $kategoriId = $ids[$barang->penyedia_id ?? 'global'][$targets[$barang->id]];
                    $subId = $barang->sub_kategori_barang_id;
                    if ($subId !== null) {
                        $asal = $subs->firstWhere('id', $subId);
                        if (! $asal) {
                            throw new RuntimeException('Subkategori barang ID '.$barang->id.' tidak ditemukan; periksa data dahulu.');
                        }
                        if ((int) $asal->kategori_barang_id !== $kategoriId) {
                            // Jangan pindahkan subkategori bersama: barang lain tetap memakai induk lama.
                            $cocok = $subs->filter(fn ($s) => (int) $s->kategori_barang_id === $kategoriId
                                && $s->nama_sub_kategori_barang === $asal->nama_sub_kategori_barang
                                && $s->deskripsi === $asal->deskripsi);
                            $tujuan = $this->pilih($cocok, 'subkategori '.$asal->nama_sub_kategori_barang.' / kategori '.$kategoriId);
                            if (! $tujuan) {
                                $tujuan = $this->rencanaBuat($plan, 'sub_kategori_barangs', $proyekBaru + [
                                    'kategori_barang_id' => $kategoriId,
                                    'nama_sub_kategori_barang' => $asal->nama_sub_kategori_barang, 'deskripsi' => $asal->deskripsi,
                                ]);
                                $subs->push($tujuan);
                                $hasil['subkategori_dibuat']++;
                            } elseif ($tujuan->deleted_at !== null) {
                                $this->rencanaUbah($plan, 'sub_kategori_barangs', $tujuan, ['deleted_at' => null, 'deleted_by' => null]);
                                $hasil['subkategori_dipulihkan']++;
                            }
                            $subId = $tujuan->id;
                        }
                    }
                    if ($this->rencanaUbah($plan, 'barangs', $barang, [
                        'kategori_barang_id' => $kategoriId, 'sub_kategori_barang_id' => $subId,
                    ])) {
                        $hasil['barang_diubah']++;
                    }
                }

                if (! $dryRun) {
                    $this->simpan($plan);
                }

                return $hasil;
            }, 3);
        } finally {
            if ($lock !== null) {
                $db->selectOne('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
    }

    private function pilih(Collection $cocok, string $label): ?object
    {
        if ($cocok->count() > 1) {
            throw new RuntimeException('Duplikat '.$label.' (ID '.$cocok->pluck('id')->implode(', ').'); tidak ada perubahan disimpan.');
        }

        return $cocok->first();
    }

    private function rencanaBuat(array &$plan, string $table, array $values): object
    {
        // ID sementara hanya untuk rencana; dry-run sama sekali tidak menulis DB.
        $id = -(count($plan) + 1);
        $values += ['deleted_at' => null, 'deleted_by' => null];
        $plan[] = ['table' => $table, 'id' => $id, 'old' => [], 'new' => $values];

        return (object) ($values + ['id' => $id]);
    }

    private function rencanaUbah(array &$plan, string $table, object $row, array $values): bool
    {
        $values = array_filter($values, fn ($v, $k) => $v === null ? $row->{$k} !== null : (string) $row->{$k} !== (string) $v, ARRAY_FILTER_USE_BOTH);
        if ($values === []) {
            return false;
        }
        $plan[] = ['table' => $table, 'id' => (int) $row->id,
            'old' => array_intersect_key((array) $row, $values + ['updated_at' => null, 'last_updated_by' => null]), 'new' => $values];
        foreach ($values as $k => $v) {
            $row->{$k} = $v;
        }

        return true;
    }

    private function simpan(array $plan): void
    {
        $ids = [];
        foreach ($plan as $perubahan) {
            $values = $perubahan['new'];
            foreach (['kategori_barang_id', 'sub_kategori_barang_id'] as $fk) {
                if (isset($values[$fk]) && $values[$fk] < 0) {
                    $values[$fk] = $ids[$values[$fk]];
                }
            }
            $values += ['updated_at' => now()->toDateTimeString(), 'last_updated_by' => null];
            $id = $perubahan['id'];
            $created = $id < 0;
            if ($created) {
                $values += ['created_at' => now()->toDateTimeString(), 'created_by' => null];
                $id = $ids[$id] = DB::table($perubahan['table'])->insertGetId($values);
            } else {
                DB::table($perubahan['table'])->where('id', $id)->update($values);
            }
            DB::table('audits')->insert([
                'user_type' => null, 'user_id' => null, 'event' => $created ? 'created' : 'updated',
                'auditable_type' => self::MODEL[$perubahan['table']], 'auditable_id' => $id,
                'old_values' => json_encode($perubahan['old'], JSON_THROW_ON_ERROR),
                'new_values' => json_encode($values, JSON_THROW_ON_ERROR),
                'url' => 'console', 'tags' => self::TAG, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function normalisasi(string $nama): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', str_replace(['–', '—', '−'], '-', $nama))));
    }
}
