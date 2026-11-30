<?php

namespace App\Console\Commands;

use App\Models\Proyek;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Impor data satu proyek dari database lamanya (satu branch = satu database) ke
 * database gabungan.
 *
 * - Semua baris mendapat id baru. Pasangan id lama dan id baru dicatat di tabel id_lama.
 * - Semua foreign key, kolom morph (media, audits, stok, role), dan kolom referensi tanpa
 *   constraint diterjemahkan ke id baru.
 * - Username akun proyek diberi awalan "{kode}_" (admin -> intergate_admin), kecuali akun
 *   sekolah yang sedang dipakai login.
 * - Tabel bersama (wilayah, permission, task, role bawaan) dicocokkan, tidak diduplikasi.
 * - Semua perubahan database dalam satu transaksi: gagal di tengah berarti tidak ada yang tersimpan.
 *
 * Contoh:
 *   php artisan proyek:impor intergate --uji            (simulasi, lalu dibatalkan)
 *   php artisan proyek:impor intergate                  (impor sungguhan + unduh foto)
 *   php artisan proyek:impor intergate --hanya-file     (ulang unduh foto yang gagal)
 */
class ImporProyek extends Command
{
    protected $signature = 'proyek:impor
        {kode : Kode proyek, sama dengan nama branch lama, misalnya intergate}
        {--sumber-database= : Nama database lama (bawaan: sama dengan kode)}
        {--sumber-host= : Host database lama (bawaan: sama dengan database gabungan)}
        {--sumber-port= : Port database lama}
        {--sumber-username= : User database lama}
        {--sumber-password= : Password database lama}
        {--url-file= : Alamat aplikasi lama untuk mengunduh foto (bawaan: https://{kode}.samatech.id)}
        {--uji : Jalankan seluruh impor lalu batalkan, untuk memeriksa tanpa menyimpan}
        {--tanpa-file : Jangan unduh foto dan dokumen}
        {--hanya-file : Hanya unduh foto dan dokumen untuk proyek yang sudah diimpor}
        {--force : Jangan minta konfirmasi}';

    protected $description = 'Impor data proyek dari database lama (per branch) ke database gabungan';

    public const KONEKSI_SUMBER = 'impor_sumber';

    /** Tabel yang tidak diimpor. */
    private const LEWATI = [
        'migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions',
        'password_reset_tokens', 'personal_access_tokens', 'proyeks', 'id_lama',
        // Singleton lama; identitas perusahaan sekarang ada di proyeks.
        'perusahaan',
        // Notifikasi belum dibaca: isinya menyimpan id lama di JSON, jadi tidak dipindah.
        'notifications',
        // Tabel laporan yang dihitung ulang dan tidak punya proyek_id.
        'report_stok_pos',
    ];

    /**
     * Tabel bersama semua proyek: dicocokkan dengan kolom kunci, baru dibuat bila belum ada.
     */
    private const BERSAMA = [
        'tasks' => ['name'],
        'permissions' => ['name', 'guard_name'],
        'provinsis' => ['kode_propinsi', 'nama_provinsi'],
        'kotas' => ['kode_kota', 'nama_kota'],
        'kecamatans' => ['kode_kecamatan', 'nama_kecamatan'],
    ];

    /**
     * Tabel proyek yang mungkin sudah terisi oleh migrasi data (misalnya kategori barang
     * bawaan). Baris dengan kunci sama di proyek yang sama dipakai ulang.
     */
    private const COCOKKAN_DALAM_PROYEK = [
        'kategori_barangs' => ['nama_kategori_barang'],
        'sub_kategori_barangs' => ['kategori_barang_id', 'nama_sub_kategori_barang'],
    ];

    /** Role yang namanya dipakai di kode (hasRole), selalu dipakai bersama. */
    private const ROLE_BAWAAN = ['superadmin', 'Super Admin', 'kurir', 'sekolah'];

    /** Kolom referensi tanpa foreign key constraint. */
    private const REFERENSI_TAMBAHAN = [
        'basts' => ['penyedia_id' => 'penyedias'],
        'siswas' => ['id_sekolah' => 'customers'],
    ];

    /** Kolom morph: tabel => [kolom tipe, kolom id]. */
    private const MORPH = [
        'media' => ['mediable_type', 'mediable_id'],
        'audits' => ['auditable_type', 'auditable_id'],
        'stok_barangs' => ['ref_model', 'ref_id'],
        'model_has_roles' => ['model_type', 'model_id'],
        'model_has_permissions' => ['model_type', 'model_id'],
    ];

    private Connection $sumber;

    private Connection $tujuan;

    private Proyek $proyek;

    /** @var array<string, array<int, int>> tabel => [id lama => id baru] */
    private array $peta = [];

    /** @var array<string, array<string, string>> tabel => [kolom => tabel tujuan] */
    private array $foreignKeys = [];

    /** @var array<string, array<string, array{nullable: bool, default: mixed}>> */
    private array $kolomTujuan = [];

    /** @var list<array{0: string, 1: int, 2: string, 3: string, 4: int}> tabel, id baru, kolom, tabel ref, id lama */
    private array $tertunda = [];

    /** @var array<string, int> */
    private array $jumlah = [];

    /** @var list<string> */
    private array $peringatan = [];

    /** @var array<string, int> tabel => jumlah id lama tanpa pasangan yang dikosongkan */
    private array $refHilang = [];

    /** @var array<int, true> id role bersama yang dipakai ulang; izinnya tidak diubah */
    private array $roleBersama = [];

    /** @var array<int, true>|null id user sumber yang punya role sekolah */
    private ?array $idSekolah = null;

    /** @var array<string, list<string>> */
    private array $cacheTabel = [];

    /** @var array<string, list<string>> */
    private array $cacheKolom = [];

    public function handle(): int
    {
        $kode = strtolower(trim((string) $this->argument('kode')));

        if (! preg_match('/^[a-z0-9_\-]+$/', $kode)) {
            $this->error('Kode proyek hanya boleh huruf kecil, angka, garis bawah, dan tanda minus.');

            return self::FAILURE;
        }

        $this->tujuan = DB::connection();

        if ($this->option('hanya-file')) {
            $proyek = Proyek::query()->where('kode', $kode)->first();

            if (! $proyek) {
                $this->error("Proyek {$kode} belum ada. Jalankan impor tanpa --hanya-file dulu.");

                return self::FAILURE;
            }

            $this->proyek = $proyek;

            return $this->unduhFile() ? self::SUCCESS : self::FAILURE;
        }

        try {
            $this->sumber = $this->hubungkanSumber($kode);
            $this->periksa($kode);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $this->option('uji') && ! $this->option('force')
            && ! $this->confirm("Impor data proyek {$kode} dari database {$this->sumber->getDatabaseName()}?", true)) {
            return self::FAILURE;
        }

        $this->tujuan->beginTransaction();

        try {
            $this->impor($kode);

            if ($this->option('uji')) {
                $this->tujuan->rollBack();
                $this->laporan();
                $this->info('Mode uji: semua perubahan dibatalkan, database gabungan tidak berubah.');

                return self::SUCCESS;
            }

            $this->tujuan->commit();
        } catch (\Throwable $e) {
            $this->tujuan->rollBack();
            $this->error('Impor dibatalkan, tidak ada data yang tersimpan: ' . $e->getMessage());

            return self::FAILURE;
        }

        \App\Support\ProyekAktif::lupakanCache();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->laporan();
        $this->info("Impor proyek {$kode} selesai.");

        if (! $this->option('tanpa-file')) {
            $this->unduhFile();
        }

        return self::SUCCESS;
    }

    private function hubungkanSumber(string $kode): Connection
    {
        $dasar = config('database.connections.' . config('database.default'));

        if (($dasar['driver'] ?? null) !== 'mysql' && ($dasar['driver'] ?? null) !== 'mariadb') {
            throw new RuntimeException('Impor hanya didukung untuk database MySQL/MariaDB.');
        }

        $config = array_merge($dasar, array_filter([
            'database' => $this->option('sumber-database') ?: $kode,
            'host' => $this->option('sumber-host'),
            'port' => $this->option('sumber-port'),
            'username' => $this->option('sumber-username'),
            'password' => $this->option('sumber-password'),
        ], fn ($v) => $v !== null && $v !== ''));

        if ($config['database'] === $dasar['database'] && ($config['host'] ?? null) === ($dasar['host'] ?? null)) {
            throw new RuntimeException('Database sumber sama dengan database gabungan. Pakai --sumber-database.');
        }

        config(['database.connections.' . self::KONEKSI_SUMBER => $config]);
        DB::purge(self::KONEKSI_SUMBER);

        try {
            $koneksi = DB::connection(self::KONEKSI_SUMBER);
            $koneksi->getPdo();
        } catch (\Throwable $e) {
            throw new RuntimeException("Tidak bisa terhubung ke database sumber {$config['database']}: " . $e->getMessage());
        }

        return $koneksi;
    }

    /**
     * Semua pemeriksaan sebelum menulis apa pun.
     */
    private function periksa(string $kode): void
    {
        $tabelSumber = $this->daftarTabel($this->sumber);

        if (! in_array('users', $tabelSumber, true) || ! in_array('migrations', $tabelSumber, true)) {
            throw new RuntimeException('Database sumber bukan database SILACAK (tabel users/migrations tidak ada).');
        }

        // Struktur sumber harus sama dengan kode gabungan (tanpa migrasi khusus gabungan).
        $migrasiSumber = $this->sumber->table('migrations')->pluck('migration')->all();
        $migrasiTujuan = $this->tujuan->table('migrations')->pluck('migration')->all();
        $khususGabungan = fn ($m) => str_starts_with($m, '2026_11_17_');
        $kurang = array_values(array_diff(array_filter($migrasiTujuan, fn ($m) => ! $khususGabungan($m)), $migrasiSumber));
        $lebih = array_values(array_diff($migrasiSumber, $migrasiTujuan));

        if ($lebih !== []) {
            throw new RuntimeException("Database sumber punya migrasi yang tidak ada di branch gabungan:\n - " . implode("\n - ", $lebih)
                . "\nPort dulu migrasi itu ke branch gabungan.");
        }

        if ($kurang !== []) {
            throw new RuntimeException("Database sumber belum menjalankan migrasi berikut:\n - " . implode("\n - ", $kurang)
                . "\nJalankan migrasi branch asal proyek ini di salinan database sumber dulu.");
        }

        foreach ($this->tabelImpor($tabelSumber) as $tabel) {
            if (! in_array($tabel, $this->daftarTabel($this->tujuan), true)) {
                throw new RuntimeException("Tabel {$tabel} tidak ada di database gabungan.");
            }

            $hilang = array_diff($this->kolom($this->sumber, $tabel), $this->kolom($this->tujuan, $tabel));

            if ($hilang !== []) {
                throw new RuntimeException("Kolom {$tabel}." . implode(", {$tabel}.", $hilang) . ' tidak ada di database gabungan.');
            }
        }

        $proyek = Proyek::query()->withTrashed()->where('kode', $kode)->first();

        if ($proyek && $this->tujuan->table('id_lama')->where('proyek_id', $proyek->id)->exists()) {
            throw new RuntimeException("Proyek {$kode} sudah pernah diimpor (tabel id_lama sudah berisi). Impor tidak diulang supaya data tidak ganda.");
        }

        // Proyek yang sudah berisi data (misalnya database gabungan dibuat dari database
        // proyek ini sendiri) tidak boleh diimpor lagi.
        if ($proyek) {
            foreach (['users', 'customers', 'customer_orders', 'purchase_orders'] as $t) {
                if ($this->tujuan->table($t)->where('proyek_id', $proyek->id)->exists()) {
                    throw new RuntimeException("Proyek {$kode} di database gabungan sudah berisi data ({$t}). Impor dibatalkan supaya data tidak ganda.");
                }
            }
        }

        // Email dan username unik di seluruh aplikasi.
        $bentrok = [];
        foreach ($this->sumber->table('users')->get(['id', 'username', 'email', 'customer_id']) as $user) {
            $username = $this->usernameBaru($kode, $user);

            if ($user->email && $this->tujuan->table('users')->where('email', $user->email)->exists()) {
                $bentrok[] = "email {$user->email}";
            }

            if ($username && $this->tujuan->table('users')->where('username', $username)->exists()) {
                $bentrok[] = "username {$username}";
            }
        }

        if ($bentrok !== []) {
            throw new RuntimeException("Akun berikut sudah ada di database gabungan:\n - " . implode("\n - ", array_slice($bentrok, 0, 30))
                . (count($bentrok) > 30 ? "\n - ... dan " . (count($bentrok) - 30) . ' lainnya' : ''));
        }
    }

    private function impor(string $kode): void
    {
        $this->proyek = $this->siapkanProyek($kode);
        $this->bacaStrukturTujuan();

        // Tabel morph (media, audits, stok, role user) tidak punya foreign key ke tabel
        // yang dirujuknya, jadi selalu diimpor paling akhir.
        $tabel = $this->urutkan($this->tabelImpor($this->daftarTabel($this->sumber)));
        $tabel = array_merge(
            array_values(array_filter($tabel, fn ($t) => ! isset(self::MORPH[$t]))),
            array_values(array_filter($tabel, fn ($t) => isset(self::MORPH[$t]))),
        );

        foreach ($tabel as $nama) {
            $this->line("  {$nama}");
            match (true) {
                $nama === 'roles' => $this->imporRoles(),
                isset(self::BERSAMA[$nama]) => $this->imporBersama($nama),
                default => $this->imporTabel($nama),
            };
        }

        $this->selesaikanTertunda();
        $this->catatIdLama();
    }

    /**
     * Proyek tujuan: dipakai bila kodenya sudah ada (misalnya dibuat migrasi dari
     * PROYEK_KODE, dan sudah dipastikan belum berisi data), dibuat bila belum.
     * Identitas diisi dari setting database lama, karena itulah yang dipakai cetakan
     * proyek ini selama ini.
     */
    private function siapkanProyek(string $kode): Proyek
    {
        $setting = $this->sumber->table('settings')
            ->whereNull('deleted_at')
            ->whereIn('nama_setting', array_keys(Proyek::KOLOM_SETTING))
            ->orderBy('id')
            ->pluck('deskripsi', 'nama_setting')
            ->all();

        $proyek = Proyek::query()->withTrashed()->where('kode', $kode)->first() ?? new Proyek(['kode' => $kode, 'status' => 'aktif']);

        foreach (Proyek::KOLOM_SETTING as $kunci => $kolom) {
            $nilai = trim((string) ($setting[$kunci] ?? ''));

            if ($nilai !== '') {
                $proyek->{$kolom} = $nilai;
            }
        }

        $proyek->nama_aplikasi ??= strtoupper($kode);
        $proyek->nama_perusahaan ??= $proyek->nama_aplikasi;

        // Tanggal mulai = data pertama proyek ini; bisa diubah lagi di Kelola Proyek.
        $mulai = collect(['customer_orders', 'purchase_orders'])
            ->map(fn ($t) => $this->sumber->table($t)->min('created_at'))
            ->filter()
            ->min();

        if ($mulai) {
            $proyek->tanggal_mulai = substr((string) $mulai, 0, 10);
        } elseif (! $proyek->tanggal_mulai) {
            $proyek->tanggal_mulai = now()->toDateString();
        }

        $proyek->deleted_at = null;
        Model::withoutEvents(fn () => $proyek->save());

        return $proyek;
    }

    private function bacaStrukturTujuan(): void
    {
        $db = $this->tujuan->getDatabaseName();

        foreach ($this->tujuan->select(
            'select TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME r from information_schema.KEY_COLUMN_USAGE
             where TABLE_SCHEMA = ? and REFERENCED_TABLE_NAME is not null',
            [$db]
        ) as $fk) {
            $this->foreignKeys[$fk->t][$fk->c] = $fk->r;
        }

        foreach (self::REFERENSI_TAMBAHAN as $tabel => $kolom) {
            foreach ($kolom as $nama => $ref) {
                $this->foreignKeys[$tabel][$nama] ??= $ref;
            }
        }

        foreach ($this->tujuan->select(
            'select TABLE_NAME t, COLUMN_NAME c, IS_NULLABLE n, COLUMN_DEFAULT d from information_schema.COLUMNS where TABLE_SCHEMA = ?',
            [$db]
        ) as $kolom) {
            $this->kolomTujuan[$kolom->t][$kolom->c] = ['nullable' => $kolom->n === 'YES', 'default' => $kolom->d];
        }
    }

    /**
     * Urutan impor: tabel yang dirujuk lebih dulu. Siklus (users <-> penyedias,
     * users <-> customers) diputus di kolom yang boleh kosong, lalu diisi belakangan.
     *
     * @param  list<string>  $tabel
     * @return list<string>
     */
    private function urutkan(array $tabel): array
    {
        $sisa = array_fill_keys($tabel, true);
        $urut = [];
        $bolehDiputus = false;

        while ($sisa !== []) {
            $siap = [];

            foreach (array_keys($sisa) as $t) {
                $tergantung = false;

                foreach ($this->foreignKeys[$t] ?? [] as $kolom => $ref) {
                    if ($ref === $t || ! isset($sisa[$ref])) {
                        continue;
                    }

                    if ($bolehDiputus && ($this->kolomTujuan[$t][$kolom]['nullable'] ?? false)) {
                        continue;
                    }

                    $tergantung = true;
                    break;
                }

                if (! $tergantung) {
                    $siap[] = $t;
                }
            }

            if ($siap === []) {
                if ($bolehDiputus) {
                    throw new RuntimeException('Urutan tabel tidak bisa ditentukan: ' . implode(', ', array_keys($sisa)));
                }

                $bolehDiputus = true;
                continue;
            }

            sort($siap);
            foreach ($siap as $t) {
                $urut[] = $t;
                unset($sisa[$t]);
            }
            $bolehDiputus = false;
        }

        return $urut;
    }

    private function imporBersama(string $tabel): void
    {
        $kunci = self::BERSAMA[$tabel];

        foreach ($this->sumber->table($tabel)->orderBy('id')->cursor() as $baris) {
            $baris = (array) $baris;
            $idLama = (int) $baris['id'];
            $cari = $this->tujuan->table($tabel);

            foreach ($kunci as $k) {
                $baris[$k] === null ? $cari->whereNull($k) : $cari->where($k, $baris[$k]);
            }

            $ada = $cari->value('id');

            if ($ada) {
                $this->peta[$tabel][$idLama] = (int) $ada;
                $this->tambahJumlah($tabel . ' (dicocokkan)');
                continue;
            }

            $tertunda = [];
            $baris = $this->terjemahkan($tabel, $baris, $tertunda);

            if ($baris === null) {
                continue;
            }

            $idBaru = $this->sisipkan($tabel, $baris);
            $this->peta[$tabel][$idLama] = $idBaru;
            $this->tambahJumlah($tabel);

            foreach ($tertunda as [$kolom, $ref, $nilaiLama]) {
                $this->tertunda[] = [$tabel, $idBaru, $kolom, $ref, $nilaiLama];
            }
        }
    }

    /**
     * Role bawaan dipakai bersama. Role lain dipakai ulang bila namanya sudah ada untuk
     * proyek ini atau sebagai role bersama tanpa permission berbeda; selain itu dibuat
     * khusus proyek dengan nama berawalan kode proyek.
     */
    private function imporRoles(): void
    {
        foreach ($this->sumber->table('roles')->orderBy('id')->cursor() as $baris) {
            $baris = (array) $baris;
            $idLama = (int) $baris['id'];
            $permissionLama = $this->sumber->table('role_has_permissions')->where('role_id', $idLama)
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->pluck('permissions.name')->sort()->values()->all();

            $ada = $this->tujuan->table('roles')
                ->where('name', $baris['name'])
                ->where('guard_name', $baris['guard_name'])
                ->first();

            if ($ada && in_array($baris['name'], self::ROLE_BAWAAN, true)) {
                $this->peta['roles'][$idLama] = (int) $ada->id;
                $this->roleBersama[(int) $ada->id] = true;
                $this->tambahJumlah('roles (bawaan, dipakai bersama)');
                continue;
            }

            if ($ada) {
                $permissionAda = $this->tujuan->table('role_has_permissions')->where('role_id', $ada->id)
                    ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                    ->pluck('permissions.name')->sort()->values()->all();

                if ((int) $ada->proyek_id === $this->proyek->id || ($ada->proyek_id === null && $permissionAda === $permissionLama)) {
                    $this->peta['roles'][$idLama] = (int) $ada->id;
                    $this->roleBersama[(int) $ada->id] = true;
                    $this->tambahJumlah('roles (dicocokkan)');
                    continue;
                }

                $baris['name'] = $this->proyek->kode . '_' . $baris['name'];
                $this->peringatan[] = "Role \"{$ada->name}\" sudah dipakai proyek lain dengan izin berbeda; dibuat sebagai \"{$baris['name']}\".";
            }

            $tertunda = [];
            $baris = $this->terjemahkan('roles', $baris, $tertunda);

            if ($baris === null) {
                continue;
            }

            $baris['proyek_id'] = in_array($baris['name'], self::ROLE_BAWAAN, true) ? null : $this->proyek->id;
            $idBaru = $this->sisipkan('roles', $baris);
            $this->peta['roles'][$idLama] = $idBaru;
            $this->tambahJumlah('roles');

            foreach ($tertunda as [$kolom, $ref, $nilaiLama]) {
                $this->tertunda[] = ['roles', $idBaru, $kolom, $ref, $nilaiLama];
            }
        }
    }

    private function imporTabel(string $tabel): void
    {
        $punyaId = in_array('id', $this->kolom($this->sumber, $tabel), true);
        $query = $this->sumber->table($tabel);
        $punyaId ? $query->orderBy('id') : $query->orderBy($this->kolom($this->sumber, $tabel)[0]);

        $kunciCocok = self::COCOKKAN_DALAM_PROYEK[$tabel] ?? null;

        foreach ($query->cursor() as $baris) {
            $baris = (array) $baris;
            $idLama = $punyaId ? (int) $baris['id'] : null;

            if ($tabel === 'settings' && array_key_exists($baris['nama_setting'], Proyek::KOLOM_SETTING)) {
                continue; // sudah menjadi identitas proyek
            }

            if ($tabel === 'users') {
                $baris['username'] = $this->usernameBaru($this->proyek->kode, (object) $baris);
            }

            $tertunda = [];
            $baris = $this->terjemahkan($tabel, $baris, $tertunda);

            if ($baris === null) {
                continue; // baris dilewati (alasan sudah dicatat)
            }

            if (isset($this->kolomTujuan[$tabel]['proyek_id'])) {
                $baris['proyek_id'] = $this->proyek->id;
            }

            if ($kunciCocok) {
                $cari = $this->tujuan->table($tabel)->where('proyek_id', $this->proyek->id);
                foreach ($kunciCocok as $k) {
                    $baris[$k] === null ? $cari->whereNull($k) : $cari->where($k, $baris[$k]);
                }

                if ($ada = $cari->value('id')) {
                    $this->peta[$tabel][$idLama] = (int) $ada;
                    $this->tambahJumlah($tabel . ' (dicocokkan)');
                    continue;
                }
            }

            // Izin role bersama tidak diubah dari data satu proyek.
            if ($tabel === 'role_has_permissions' && isset($this->roleBersama[(int) $baris['role_id']])) {
                $this->tambahJumlah($tabel . ' (role bersama, tidak diubah)');
                continue;
            }

            if (! $punyaId) {
                $this->tujuan->table($tabel)->insertOrIgnore($baris);
                $this->tambahJumlah($tabel);
                continue;
            }

            $idBaru = $this->sisipkan($tabel, $baris);
            $this->peta[$tabel][$idLama] = $idBaru;
            $this->tambahJumlah($tabel);

            foreach ($tertunda as [$kolom, $ref, $nilaiLama]) {
                $this->tertunda[] = [$tabel, $idBaru, $kolom, $ref, $nilaiLama];
            }
        }
    }

    /**
     * Ganti semua referensi id lama dengan id baru. Referensi ke tabel yang belum
     * diimpor (siklus atau tabel itu sendiri) dikosongkan dulu dan diisi belakangan.
     *
     * @param  list<array{0: string, 1: string, 2: int}>  $tertunda
     */
    private function terjemahkan(string $tabel, array $baris, array &$tertunda): ?array
    {
        foreach ($this->foreignKeys[$tabel] ?? [] as $kolom => $ref) {
            if (! array_key_exists($kolom, $baris) || $baris[$kolom] === null || $kolom === 'proyek_id') {
                continue;
            }

            $lama = (int) $baris[$kolom];

            if (isset($this->peta[$ref][$lama])) {
                $baris[$kolom] = $this->peta[$ref][$lama];
                continue;
            }

            $sudahDiimpor = isset($this->peta[$ref]) || $this->tabelSelesai($ref);
            $nullable = $this->kolomTujuan[$tabel][$kolom]['nullable'] ?? false;

            if (! $sudahDiimpor || $ref === $tabel) {
                if (! $nullable) {
                    throw new RuntimeException("{$tabel}.{$kolom} merujuk {$ref} yang belum diimpor.");
                }

                $tertunda[] = [$kolom, $ref, $lama];
                $baris[$kolom] = null;
                continue;
            }

            // Data lama merujuk baris yang sudah tidak ada.
            if (! $nullable) {
                $this->peringatan[] = "Baris {$tabel} id {$baris['id']} dilewati: {$kolom}={$lama} tidak ada di {$ref}.";

                return null;
            }

            $baris[$kolom] = null;
            $this->refHilang["{$tabel}.{$kolom}"] = ($this->refHilang["{$tabel}.{$kolom}"] ?? 0) + 1;
        }

        if (isset(self::MORPH[$tabel])) {
            [$kolomTipe, $kolomId] = self::MORPH[$tabel];

            if (($baris[$kolomId] ?? null) !== null) {
                $refMorph = $this->tabelDariKelas($baris[$kolomTipe] ?? null);
                $baru = $refMorph ? ($this->peta[$refMorph][(int) $baris[$kolomId]] ?? null) : null;

                if ($baru !== null) {
                    $baris[$kolomId] = $baru;
                } elseif ($tabel === 'audits') {
                    return null; // riwayat untuk data yang sudah tidak ada
                } elseif ($tabel === 'stok_barangs') {
                    // Mutasi stok tetap diimpor supaya jumlah stok tidak berubah; hanya rujukannya dikosongkan.
                    $baris[$kolomId] = null;
                    $this->refHilang["{$tabel}.{$kolomId}"] = ($this->refHilang["{$tabel}.{$kolomId}"] ?? 0) + 1;
                } else {
                    $this->peringatan[] = "Baris {$tabel}" . (isset($baris['id']) ? " id {$baris['id']}" : '')
                        . " dilewati: {$kolomTipe}={$baris[$kolomTipe]} id {$baris[$kolomId]} tidak ditemukan.";

                    return null;
                }
            }
        }

        if ($tabel === 'audits' && ($baris['user_id'] ?? null) !== null) {
            $baris['user_id'] = $this->peta['users'][(int) $baris['user_id']] ?? null;
        }

        return $baris;
    }

    private function selesaikanTertunda(): void
    {
        foreach ($this->tertunda as [$tabel, $idBaru, $kolom, $ref, $lama]) {
            $baru = $this->peta[$ref][$lama] ?? null;

            if ($baru === null) {
                $this->refHilang["{$tabel}.{$kolom}"] = ($this->refHilang["{$tabel}.{$kolom}"] ?? 0) + 1;
                continue;
            }

            $this->tujuan->table($tabel)->where('id', $idBaru)->update([$kolom => $baru]);
        }
    }

    private function catatIdLama(): void
    {
        $sekarang = now();
        $baris = [];

        foreach ($this->peta as $tabel => $pasangan) {
            if (isset(self::BERSAMA[$tabel])) {
                continue;
            }

            foreach ($pasangan as $lama => $baru) {
                $baris[] = [
                    'proyek_id' => $this->proyek->id,
                    'tabel' => $tabel,
                    'id_lama' => $lama,
                    'id_baru' => $baru,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ];

                if (count($baris) === 1000) {
                    $this->tujuan->table('id_lama')->insert($baris);
                    $baris = [];
                }
            }
        }

        if ($baris !== []) {
            $this->tujuan->table('id_lama')->insert($baris);
        }
    }

    /**
     * Unduh file yang disimpan di disk public dari aplikasi lama. File di disk
     * private (lampiran catatan sekolah, bukti terima) tidak bisa diunduh lewat URL.
     */
    private function unduhFile(): bool
    {
        $dasar = rtrim($this->option('url-file') ?: "https://{$this->proyek->kode}.samatech.id", '/');
        $disk = Storage::disk('public');
        $idMedia = $this->idBaru('media');
        $idBast = $this->idBaru('bast_dokumens');

        $publik = collect()
            ->merge($this->tujuan->table('media')->whereIn('id', $idMedia)->where(fn ($q) => $q->whereNull('disk')->orWhere('disk', 'public'))->pluck('path'))
            ->merge($this->tujuan->table('bast_dokumens')->whereIn('id', $idBast)->pluck('path'))
            ->push($this->proyek->kop_surat_path)
            ->filter(fn ($p) => is_string($p) && $p !== '' && str_contains($p, '/'))
            ->map(fn ($p) => ltrim($p, '/'))
            ->unique()
            ->values();

        $privat = $this->tujuan->table('media')->whereIn('id', $idMedia)->whereNotNull('disk')->where('disk', '<>', 'public')->count();

        $gagal = [];
        $baru = 0;
        $bar = $this->output->createProgressBar($publik->count());

        foreach ($publik as $path) {
            $bar->advance();

            if (str_contains($path, '..')) {
                $gagal[] = "{$path} (path tidak valid)";
                continue;
            }

            if ($disk->exists($path)) {
                continue;
            }

            try {
                $respon = Http::timeout(60)->retry(3, 1000, throw: false)
                    ->get($dasar . '/storage/' . str_replace('%2F', '/', rawurlencode($path)));

                if (! $respon->successful()) {
                    $gagal[] = "{$path} (HTTP {$respon->status()})";
                    continue;
                }

                $disk->put($path, $respon->body());
                $baru++;
            } catch (\Throwable $e) {
                $gagal[] = "{$path} ({$e->getMessage()})";
            }
        }

        $bar->finish();
        $this->newLine();
        $this->info("File diunduh: {$baru}, sudah ada: " . ($publik->count() - $baru - count($gagal)) . ', gagal: ' . count($gagal) . '.');

        foreach (array_slice($gagal, 0, 50) as $g) {
            $this->warn("  gagal: {$g}");
        }

        if ($gagal !== []) {
            $this->warn('Ulangi unduhan dengan: php artisan proyek:impor ' . $this->proyek->kode . ' --hanya-file');
        }

        $kop = (string) $this->proyek->kop_surat_path;
        if ($kop !== '' && ! str_contains($kop, '/') && ! is_file(public_path($kop))) {
            $this->warn("Kop surat {$kop} adalah file bawaan di folder public/ aplikasi lama dan belum ada di aplikasi gabungan. "
                . 'Salin file itu ke folder public/, atau unggah ulang kop di Kelola Proyek.');
        }

        if ($privat > 0) {
            $this->warn("{$privat} file di disk private (lampiran catatan sekolah dan bukti terima) tidak bisa diunduh lewat URL. "
                . 'Salin folder storage/app/private dari server lama.');
        }

        return $gagal === [];
    }

    /** @return list<int> */
    private function idBaru(string $tabel): array
    {
        if (isset($this->peta[$tabel])) {
            return array_values($this->peta[$tabel]);
        }

        return $this->tujuan->table('id_lama')
            ->where('proyek_id', $this->proyek->id)
            ->where('tabel', $tabel)
            ->pluck('id_baru')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Username akun proyek diberi awalan kode proyek. Akun sekolah tetap, karena
     * sedang dipakai login sekolah.
     */
    private function usernameBaru(string $kode, object $user): ?string
    {
        $username = $user->username ?? null;

        if ($username === null || $username === '' || $this->akunSekolah($user)) {
            return $username;
        }

        return str_starts_with($username, $kode . '_') ? $username : $kode . '_' . $username;
    }

    private function akunSekolah(object $user): bool
    {
        if (($user->customer_id ?? null) !== null) {
            return true;
        }

        $this->idSekolah ??= $this->sumber->table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'sekolah')
            ->where('model_has_roles.model_type', 'App\\Models\\User')
            ->pluck('model_has_roles.model_id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        return isset($this->idSekolah[(int) ($user->id ?? 0)]);
    }

    private function sisipkan(string $tabel, array $baris): int
    {
        unset($baris['id']);

        return (int) $this->tujuan->table($tabel)->insertGetId($baris);
    }

    private function tabelSelesai(string $tabel): bool
    {
        return ! in_array($tabel, $this->tabelImpor($this->daftarTabel($this->sumber)), true);
    }

    private function tabelDariKelas(?string $kelas): ?string
    {
        if (! $kelas || ! class_exists($kelas) || ! is_subclass_of($kelas, Model::class)) {
            return null;
        }

        return (new $kelas())->getTable();
    }

    /** @return list<string> */
    private function tabelImpor(array $tabel): array
    {
        return array_values(array_diff($tabel, self::LEWATI));
    }

    /** @return list<string> */
    private function daftarTabel(Connection $koneksi): array
    {
        return $this->cacheTabel[$koneksi->getName() . '|' . $koneksi->getDatabaseName()] ??= collect($koneksi->select(
            "select TABLE_NAME t from information_schema.TABLES where TABLE_SCHEMA = ? and TABLE_TYPE = 'BASE TABLE'",
            [$koneksi->getDatabaseName()]
        ))->pluck('t')->all();
    }

    /** @return list<string> */
    private function kolom(Connection $koneksi, string $tabel): array
    {
        return $this->cacheKolom[$koneksi->getName() . '|' . $koneksi->getDatabaseName() . '|' . $tabel] ??= collect($koneksi->select(
            'select COLUMN_NAME c from information_schema.COLUMNS where TABLE_SCHEMA = ? and TABLE_NAME = ? order by ORDINAL_POSITION',
            [$koneksi->getDatabaseName(), $tabel]
        ))->pluck('c')->all();
    }

    private function tambahJumlah(string $kunci): void
    {
        $this->jumlah[$kunci] = ($this->jumlah[$kunci] ?? 0) + 1;
    }

    private function laporan(): void
    {
        ksort($this->jumlah);
        $this->table(['Tabel', 'Baris'], collect($this->jumlah)->map(fn ($n, $t) => [$t, $n])->values()->all());

        foreach ($this->refHilang as $kolom => $n) {
            $this->warn("{$n} referensi di {$kolom} menunjuk data yang sudah tidak ada; dikosongkan.");
        }

        foreach (array_slice($this->peringatan, 0, 50) as $p) {
            $this->warn($p);
        }

        if (count($this->peringatan) > 50) {
            $this->warn('... dan ' . (count($this->peringatan) - 50) . ' peringatan lainnya.');
        }

        $this->info("Proyek: {$this->proyek->kode} (id {$this->proyek->id}).");
    }
}
