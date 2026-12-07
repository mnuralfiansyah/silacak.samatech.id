<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\BarangSpesifikasi;
use App\Models\BarangVarian;
use App\Models\Ekspedisi;
use App\Models\Gudang;
use App\Models\KategoriBarang;
use App\Models\Kurir;
use App\Models\StokBarang;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Memindahkan data master yang tersimpan tanpa proyek (proyek_id kosong) ke satu proyek.
 *
 * Pratinjau: SEEDER_DRY_RUN=true SEEDER_PROYEK=<kode> php artisan db:seed --class=PindahkanDataTanpaProyekSeeder
 * Terapkan:  SEEDER_PROYEK=<kode> php artisan db:seed --class=PindahkanDataTanpaProyekSeeder
 * Opsional:  SEEDER_AKUN=<username>[,<username>]  akun tanpa proyek yang ikut dihubungkan ke proyek itu.
 *
 * Data seperti ini muncul bila akun non-superadmin tanpa proyek membuat data saat sudah ada
 * lebih dari satu proyek: datanya tidak terlihat oleh proyek mana pun. Lihat README-PindahkanDataTanpaProyek.md.
 */
class PindahkanDataTanpaProyekSeeder extends Seeder
{
    private const TAG = 'pindahkan-data-tanpa-proyek-2026-12-07';

    /** Data master yang barisnya tanpa proyek dipindah: tabel => [model, kolom nama]. */
    private const TABEL = [
        'barangs' => [Barang::class, 'nama_barang'],
        'gudangs' => [Gudang::class, 'nama_gudang'],
        'vendors' => [Vendor::class, 'nama_vendor'],
        'ekspedisis' => [Ekspedisi::class, 'nama_ekspedisi'],
        'kurirs' => [Kurir::class, 'nama_kurir'],
    ];

    /** Baris anak tanpa proyek yang ikut barang induknya: tabel => [model, kolom barang]. */
    private const ANAK_BARANG = [
        'barang_varians' => [BarangVarian::class, 'barang_id'],
        'barang_spesifikasis' => [BarangSpesifikasi::class, 'barang_id'],
        'stok_barangs' => [StokBarang::class, 'barang_id'],
    ];

    /** Data transaksi/master lain: baris tanpa proyek hanya dilaporkan, tidak dipindah. */
    private const HANYA_LAPOR = [
        'customers', 'customer_orders', 'siswas', 'kategori_barangs', 'sub_kategori_barangs', 'penyedias',
        'purchase_orders', 'receivings', 'pengeluarans', 'surat_jalan_customers', 'basts', 'ekstra_orders',
        'penerimaan_antar_gudangs', 'pengeluaran_antar_gudangs', 'school_verification_notes',
    ];

    /** Kategori alat tulis untuk barang ATK yang belum berkategori. */
    private const KATEGORI_ATK = 'Alat Tulis Sekolah';

    private const KATA_ATK = ['BUKU', 'PENSIL', 'PULPEN', 'BOLPOIN', 'BOLPEN', 'PENGGARIS', 'RAUTAN', 'PENGHAPUS',
        'SPIDOL', 'KRAYON', 'CRAYON', 'ATK'];

    /** Gender dari kata pertama nama barang yang belum ber-gender (seragam SD: celana pria, rok wanita). */
    private const GENDER_DARI_NAMA = ['CELANA' => 'pria', 'ROK' => 'wanita'];

    public function run(): void
    {
        $hasil = $this->terapkan(
            (string) env('SEEDER_PROYEK', ''),
            filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN),
            array_values(array_filter(array_map('trim', explode(',', (string) env('SEEDER_AKUN', '')))))
        );

        $this->cetak($hasil);
    }

    /**
     * @param  list<string>  $akun  username akun tanpa proyek yang ikut dihubungkan ke proyek
     */
    public function terapkan(string $kodeProyek, bool $dryRun = false, array $akun = []): array
    {
        $proyek = $this->proyekDipilih($kodeProyek);

        return DB::transaction(function () use ($proyek, $dryRun, $akun) {
            $kunci = fn ($query) => $dryRun ? $query : $query->lockForUpdate();
            $hasil = [
                'dry_run' => $dryRun,
                'proyek' => $proyek->kode,
                'proyek_id' => (int) $proyek->id,
                'dipindah' => [],
                'kategori_diisi' => [],
                'kategori_dibuat' => [],
                'gender_diisi' => [],
                'tanpa_kategori' => [],
                'akun_dihubungkan' => [],
                'akun_tanpa_proyek_tersisa' => [],
                'dilaporkan' => [],
            ];
            $rencana = [];

            // 1. Data master tanpa proyek.
            $baris = [];
            foreach (self::TABEL as $tabel => [, $kolomNama]) {
                $baris[$tabel] = $kunci(DB::table($tabel)->whereNull('proyek_id')->orderBy('id'))->get();
                foreach ($baris[$tabel] as $row) {
                    $this->rencanakan($rencana, $tabel, $row, ['proyek_id' => (int) $proyek->id]);
                    $hasil['dipindah'][$tabel][] = '#' . $row->id . ' ' . ($row->{$kolomNama} ?? '-');
                }
            }

            $barangIds = $baris['barangs']->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->pastikanKodeBarangTidakBentrok($baris['barangs'], (int) $proyek->id);

            foreach (self::ANAK_BARANG as $tabel => [, $kolomBarang]) {
                if (! $barangIds || ! Schema::hasTable($tabel)) {
                    continue;
                }
                $anak = $kunci(DB::table($tabel)->whereNull('proyek_id')->whereIn($kolomBarang, $barangIds)->orderBy('id'))->get();
                foreach ($anak as $row) {
                    $this->rencanakan($rencana, $tabel, $row, ['proyek_id' => (int) $proyek->id]);
                    $hasil['dipindah'][$tabel][] = '#' . $row->id . ' barang #' . $row->{$kolomBarang};
                }
            }

            // 2. Kategori dan gender barang yang dipindah dan belum terisi.
            $kategoriProyek = $kunci(DB::table('kategori_barangs')->where('proyek_id', $proyek->id)
                ->whereNull('deleted_at')->orderBy('id'))->get();
            $kategoriBaru = null;
            foreach ($baris['barangs'] as $barang) {
                $nama = $this->normalisasi((string) $barang->nama_barang);
                $ubah = [];

                if ($barang->kategori_barang_id === null) {
                    $kategori = $this->kategoriDariNama($nama, $barang, $kategoriProyek);
                    if ($kategori === null && $this->termasukAtk($nama, (string) $barang->kode_barang)) {
                        $kategori = $this->pilih($kategoriProyek->filter(fn ($k) => $this->normalisasi((string) $k->nama_kategori_barang) === mb_strtoupper(self::KATEGORI_ATK)
                            && $k->penyedia_id === null), self::KATEGORI_ATK);
                        if ($kategori === null) {
                            $kategoriBaru ??= (object) ['id' => null, 'nama_kategori_barang' => self::KATEGORI_ATK];
                            $kategori = $kategoriBaru;
                        }
                    }

                    if ($kategori === null) {
                        $hasil['tanpa_kategori'][] = '#' . $barang->id . ' ' . $barang->nama_barang;
                    } else {
                        $ubah['kategori_barang_id'] = $kategori;
                        $hasil['kategori_diisi'][] = '#' . $barang->id . ' ' . $barang->nama_barang . ' -> ' . $kategori->nama_kategori_barang;
                    }
                }

                $kataPertama = strtok($nama, ' -');
                if (blank($barang->gender) && isset(self::GENDER_DARI_NAMA[$kataPertama])) {
                    $ubah['gender'] = self::GENDER_DARI_NAMA[$kataPertama];
                    $hasil['gender_diisi'][] = '#' . $barang->id . ' ' . $barang->nama_barang . ' -> ' . $ubah['gender'];
                }

                if ($ubah) {
                    $this->rencanakan($rencana, 'barangs', $barang, $ubah);
                }
            }
            if ($kategoriBaru) {
                $hasil['kategori_dibuat'][] = self::KATEGORI_ATK;
            }

            // 3. Akun: pengguna kurir yang dipindah, ditambah akun yang disebut di SEEDER_AKUN.
            $userIds = $baris['kurirs']->pluck('user_id')->filter()->map(fn ($id) => (int) $id)->all();
            $akunDisebut = $akun ? $kunci(User::query()->whereIn('username', $akun))->get() : collect();
            $tidakAda = array_diff($akun, $akunDisebut->pluck('username')->all());
            if ($tidakAda) {
                throw new RuntimeException('Akun SEEDER_AKUN tidak ditemukan: ' . implode(', ', $tidakAda) . '. Tidak ada perubahan disimpan.');
            }
            foreach ($akunDisebut as $user) {
                if ($user->proyek_id !== null && (int) $user->proyek_id !== (int) $proyek->id) {
                    throw new RuntimeException('Akun ' . $user->username . ' sudah milik proyek lain (#' . $user->proyek_id . '). Tidak ada perubahan disimpan.');
                }
                if ($this->superadmin($user)) {
                    throw new RuntimeException('Akun ' . $user->username . ' adalah superadmin global; superadmin tidak dihubungkan ke satu proyek. Tidak ada perubahan disimpan.');
                }
                $userIds[] = (int) $user->id;
            }

            foreach (User::query()->whereIn('id', array_unique($userIds))->whereNull('proyek_id')->orderBy('id')->get() as $user) {
                if ($this->superadmin($user)) {
                    continue;
                }
                $this->rencanakan($rencana, 'users', (object) ['id' => $user->id, 'proyek_id' => null], ['proyek_id' => (int) $proyek->id]);
                $hasil['akun_dihubungkan'][] = '#' . $user->id . ' ' . ($user->username ?: $user->name);
            }

            $dihubungkan = collect($rencana)->filter(fn ($r) => $r[0] === 'users')->map(fn ($r) => (int) $r[1]->id)->values()->all();
            foreach (User::query()->whereNull('proyek_id')->orderBy('id')->get() as $user) {
                if (! in_array((int) $user->id, $dihubungkan, true) && ! $this->superadmin($user)) {
                    $hasil['akun_tanpa_proyek_tersisa'][] = '#' . $user->id . ' ' . ($user->username ?: $user->name);
                }
            }

            // 4. Data lain tanpa proyek: dilaporkan saja.
            foreach (self::HANYA_LAPOR as $tabel) {
                if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, 'proyek_id')) {
                    $jumlah = DB::table($tabel)->whereNull('proyek_id')->count();
                    if ($jumlah > 0) {
                        $hasil['dilaporkan'][$tabel] = $jumlah;
                    }
                }
            }

            if (! $dryRun) {
                $this->simpan($rencana, $kategoriBaru, (int) $proyek->id);
            }

            return $hasil;
        }, 3);
    }

    /** Satu perubahan per baris: nilai untuk baris yang sama digabung, jadi satu UPDATE dan satu audit. */
    private function rencanakan(array &$rencana, string $tabel, object $row, array $nilai): void
    {
        $kunci = $tabel . '#' . $row->id;
        $rencana[$kunci] = [$tabel, $row, ($rencana[$kunci][2] ?? []) + $nilai];
    }

    public function proyekDipilih(string $kode): object
    {
        $proyeks = DB::table('proyeks')->whereNull('deleted_at')->orderBy('id')->get(['id', 'kode']);
        $daftar = $proyeks->pluck('kode')->implode(', ') ?: '-';
        $kode = trim($kode);

        if ($kode === '') {
            if ($proyeks->count() === 1) {
                return $proyeks->first();
            }

            throw new RuntimeException('Ada ' . $proyeks->count() . ' proyek. Pilih proyek tujuan dengan SEEDER_PROYEK=<kode>. Kode proyek: ' . $daftar . '.');
        }

        return $proyeks->firstWhere('kode', $kode)
            ?? throw new RuntimeException('Proyek "' . $kode . '" tidak ditemukan. Kode proyek: ' . $daftar . '.');
    }

    /** Kode/barcode barang yang dipindah tidak boleh sudah dipakai barang lain di proyek tujuan. */
    private function pastikanKodeBarangTidakBentrok(Collection $barangs, int $proyekId): void
    {
        foreach (['kode_barang', 'barcode_barang'] as $kolom) {
            $nilai = $barangs->pluck($kolom)->filter(fn ($v) => filled($v))->map(fn ($v) => (string) $v)->all();
            if (! $nilai) {
                continue;
            }

            $ganda = array_unique(array_diff_assoc($nilai, array_unique($nilai)));
            $bentrok = DB::table('barangs')->where('proyek_id', $proyekId)->whereNull('deleted_at')
                ->whereIn($kolom, $nilai)->pluck($kolom)->all();
            $semua = array_values(array_unique(array_merge($ganda, $bentrok)));
            if ($semua) {
                throw new RuntimeException(str_replace('_', ' ', $kolom) . ' sudah dipakai di proyek tujuan atau ganda: '
                    . implode(', ', $semua) . '. Rapikan dahulu; tidak ada perubahan disimpan.');
            }
        }
    }

    /** Kategori proyek yang namanya sama dengan kata pertama nama barang (TAS..., SEPATU..., BAJU...). */
    private function kategoriDariNama(string $nama, object $barang, Collection $kategoriProyek): ?object
    {
        $kata = strtok($nama, ' -');
        if ($kata === false) {
            return null;
        }

        $cocok = $kategoriProyek->filter(fn ($k) => $this->normalisasi((string) $k->nama_kategori_barang) === $kata);
        $milikPenyedia = $cocok->filter(fn ($k) => $k->penyedia_id !== null && (int) $k->penyedia_id === (int) $barang->penyedia_id);

        return $this->pilih($milikPenyedia->isNotEmpty() ? $milikPenyedia : $cocok->whereNull('penyedia_id'), 'kategori ' . $kata);
    }

    private function termasukAtk(string $nama, string $kode): bool
    {
        if (str_starts_with(mb_strtoupper($kode), 'ATK')) {
            return true;
        }

        return (bool) array_intersect(preg_split('/[^A-Z0-9]+/', $nama), self::KATA_ATK);
    }

    private function pilih(Collection $cocok, string $label): ?object
    {
        if ($cocok->count() > 1) {
            throw new RuntimeException('Ada beberapa ' . $label . ' (ID ' . $cocok->pluck('id')->implode(', ') . '); rapikan dahulu. Tidak ada perubahan disimpan.');
        }

        return $cocok->first();
    }

    private function superadmin(User $user): bool
    {
        return $user->hasRole('superadmin') || $user->hasRole('Super Admin');
    }

    private function simpan(array $rencana, ?object $kategoriBaru, int $proyekId): void
    {
        $sekarang = now()->toDateTimeString();

        if ($kategoriBaru) {
            $nilai = [
                'proyek_id' => $proyekId, 'nama_kategori_barang' => self::KATEGORI_ATK, 'kode_kategori_barang' => 'alat_tulis_sekolah',
                'penyedia_id' => null, 'icon' => 'fas fa-pencil-alt', 'class' => 'chip-default', 'deskripsi' => null,
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ];
            $kategoriBaru->id = DB::table('kategori_barangs')->insertGetId($nilai);
            $this->audit(KategoriBarang::class, $kategoriBaru->id, 'created', [], $nilai + ['id' => $kategoriBaru->id]);
        }

        $model = array_map(fn ($x) => $x[0], self::TABEL + self::ANAK_BARANG) + ['users' => User::class];
        foreach ($rencana as [$tabel, $row, $nilai]) {
            if (isset($nilai['kategori_barang_id']) && is_object($nilai['kategori_barang_id'])) {
                $nilai['kategori_barang_id'] = (int) $nilai['kategori_barang_id']->id;
            }

            $lama = array_intersect_key((array) $row, $nilai);
            DB::table($tabel)->where('id', $row->id)->update($nilai + ['updated_at' => $sekarang]);
            $this->audit($model[$tabel], (int) $row->id, 'updated', $lama, $nilai);
        }
    }

    private function audit(string $model, int $id, string $event, array $lama, array $baru): void
    {
        DB::table('audits')->insert([
            'user_type' => null, 'user_id' => null, 'event' => $event,
            'auditable_type' => $model, 'auditable_id' => $id,
            'old_values' => json_encode($lama, JSON_THROW_ON_ERROR),
            'new_values' => json_encode($baru, JSON_THROW_ON_ERROR),
            'url' => 'console', 'tags' => self::TAG, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function normalisasi(string $nama): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $nama)));
    }

    private function cetak(array $hasil): void
    {
        $out = $this->command;
        if (! $out) {
            return;
        }

        $out->info(($hasil['dry_run'] ? 'PRATINJAU (tidak ada yang disimpan)' : 'DITERAPKAN') . ' - proyek tujuan: ' . $hasil['proyek'] . ' (#' . $hasil['proyek_id'] . ')');
        foreach ($hasil['dipindah'] ?: ['-' => []] as $tabel => $daftar) {
            $out->line("\nDipindah ke proyek, {$tabel}: " . count($daftar));
            foreach ($daftar as $teks) {
                $out->line('  ' . $teks);
            }
        }
        foreach (['kategori_dibuat' => 'Kategori dibuat', 'kategori_diisi' => 'Kategori diisi', 'gender_diisi' => 'Gender diisi',
            'tanpa_kategori' => 'Barang tetap tanpa kategori', 'akun_dihubungkan' => 'Akun dihubungkan ke proyek',
            'akun_tanpa_proyek_tersisa' => 'Akun non-superadmin yang masih tanpa proyek (tidak bisa login)'] as $kunci => $judul) {
            $out->line("\n{$judul}: " . count($hasil[$kunci]));
            foreach ($hasil[$kunci] as $teks) {
                $out->line('  ' . $teks);
            }
        }
        $out->line("\nData lain tanpa proyek (tidak dipindah, periksa manual): " . (json_encode($hasil['dilaporkan']) ?: '{}'));
    }
}
