<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cek kondisi database sebelum update server (aplikasi banyak proyek). HANYA MEMBACA: tidak ada
 * yang diubah, aman dijalankan di server produksi kapan saja.
 *
 *   php artisan proyek:cek-update
 *
 * Yang dilaporkan:
 *  - migrasi yang belum dijalankan;
 *  - daftar proyek beserta jumlah akun, sekolah, order, dan surat jalannya;
 *  - akun non-superadmin tanpa proyek: tidak bisa login selama ada lebih dari satu proyek;
 *  - data tanpa proyek per tabel (migrasi 2026_12_07_000001 memindahkan barang, gudang, vendor,
 *    ekspedisi, kurir tanpa proyek ke srg);
 *  - role buatan yang belum punya proyek dan akan ditautkan oleh migrasi 2026_12_07_000002;
 *  - surat jalan / gabungan yang proyeknya tidak sama dengan ordernya.
 */
class CekSebelumUpdate extends Command
{
    protected $signature = 'proyek:cek-update';

    protected $description = 'Cek kondisi database sebelum update server (hanya membaca, tidak mengubah apa pun)';

    private const ROLE_BAWAAN = ['superadmin', 'Super Admin', 'admin', 'sekolah', 'kurir'];

    private int $perhatian = 0;

    public function handle(): int
    {
        $this->info('CEK SEBELUM UPDATE SERVER (hanya membaca, tidak ada data yang diubah)');
        $this->line('Database: ' . DB::connection()->getDatabaseName());

        $this->migrasiTertunda();

        if (! Schema::hasTable('proyeks')) {
            $this->warn('Tabel proyeks belum ada: database ini belum versi gabungan. Jalankan migrasi dulu (lihat docs/gabungan-proyek.md).');

            return self::SUCCESS;
        }

        $this->daftarProyek();
        $this->akunTanpaProyek();
        $this->dataTanpaProyek();
        $this->roleTanpaProyek();
        $this->suratJalanLintasProyek();

        $this->newLine();
        if ($this->perhatian === 0) {
            $this->info('Hasil: tidak ada yang perlu ditangani sebelum update.');
        } else {
            $this->warn('Hasil: ' . $this->perhatian . ' hal PERLU PERHATIAN (lihat tanda [!] di atas) sebelum menjalankan php artisan migrate.');
        }

        return self::SUCCESS;
    }

    private function migrasiTertunda(): void
    {
        $this->judul('Migrasi yang belum dijalankan');
        $sudah = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
        $file = collect(glob(database_path('migrations/*.php')))->map(fn ($p) => basename($p, '.php'))->sort()->values();
        $tertunda = $file->reject(fn ($m) => in_array($m, $sudah, true))->values();
        if ($tertunda->isEmpty()) {
            $this->line('  Tidak ada.');

            return;
        }
        foreach ($tertunda as $m) {
            $this->line('  - ' . $m);
        }
    }

    private function daftarProyek(): void
    {
        $this->judul('Proyek');
        $hitung = fn (string $tabel, int $id) => Schema::hasColumn($tabel, 'proyek_id')
            ? DB::table($tabel)->where('proyek_id', $id)->when(Schema::hasColumn($tabel, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->count()
            : '-';
        $baris = DB::table('proyeks')->whereNull('deleted_at')->orderBy('id')->get(['id', 'kode', 'status'])
            ->map(fn ($p) => [$p->id, $p->kode, $p->status, $hitung('users', $p->id), $hitung('customers', $p->id), $hitung('barangs', $p->id),
                $hitung('customer_orders', $p->id), $hitung('surat_jalan_customers', $p->id)])->all();
        $this->table(['ID', 'Kode', 'Status', 'Akun', 'Sekolah', 'Barang', 'Order', 'Surat Jalan'], $baris);
        if (count($baris) > 1) {
            $this->line('  Ada lebih dari satu proyek: data disaring per proyek dan akun non-superadmin wajib punya proyek.');
        }
    }

    private function akunTanpaProyek(): void
    {
        $this->judul('Akun non-superadmin tanpa proyek (tidak bisa login selama ada lebih dari satu proyek)');
        $akun = DB::table('users as u')
            ->leftJoin('model_has_roles as mr', fn ($j) => $j->on('mr.model_id', '=', 'u.id')->where('mr.model_type', 'App\\Models\\User'))
            ->leftJoin('roles as r', 'r.id', '=', 'mr.role_id')
            ->whereNull('u.proyek_id')
            ->when(Schema::hasColumn('users', 'deleted_at'), fn ($q) => $q->whereNull('u.deleted_at'))
            ->groupBy('u.id', 'u.username', 'u.name')
            ->select('u.id', 'u.username', 'u.name', DB::raw("GROUP_CONCAT(r.name) as roles"))
            ->get()
            ->reject(fn ($u) => collect(explode(',', (string) $u->roles))->intersect(['superadmin', 'Super Admin'])->isNotEmpty())
            ->values();

        if ($akun->isEmpty()) {
            $this->line('  Tidak ada.');

            return;
        }
        $this->tandai($akun->count() . ' akun');
        $this->table(['ID', 'Username', 'Nama', 'Role'], $akun->map(fn ($u) => [$u->id, $u->username, $u->name, $u->roles ?: '-'])->all());
        $this->line('  Akun yang dipakai orang: hubungkan ke proyeknya (menu User oleh superadmin, atau SEEDER_AKUN di PindahkanDataTanpaProyekSeeder).');
        $this->line('  Akun umum/bawaan (misalnya "admin"): biarkan tertolak.');
    }

    private function dataTanpaProyek(): void
    {
        $this->judul('Data tanpa proyek');
        $baris = [];
        foreach ($this->tabelBerproyek() as $tabel) {
            if ($tabel === 'users' || $tabel === 'roles') {
                continue;
            }
            $n = DB::table($tabel)->whereNull('proyek_id')->when(Schema::hasColumn($tabel, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->count();
            if ($n > 0) {
                $baris[] = [$tabel, $n];
            }
        }
        if (! $baris) {
            $this->line('  Tidak ada.');

            return;
        }
        $this->tandai(count($baris) . ' tabel');
        $this->table(['Tabel', 'Baris tanpa proyek'], $baris);
        $srg = DB::table('proyeks')->where('kode', 'srg')->whereNull('deleted_at')->exists();
        $this->line('  Migrasi 2026_12_07_000001 ' . ($srg ? 'memindahkan barang, gudang, vendor, ekspedisi, dan kurir tanpa proyek ke srg.' : 'tidak berbuat apa-apa (tidak ada proyek srg).'));
        $this->line('  Pastikan data itu memang milik srg. Rinciannya: SEEDER_DRY_RUN=true SEEDER_PROYEK=srg php artisan db:seed --class=PindahkanDataTanpaProyekSeeder');
    }

    private function roleTanpaProyek(): void
    {
        $this->judul('Role buatan tanpa proyek (ditautkan migrasi 2026_12_07_000002)');
        if (! Schema::hasColumn('roles', 'proyek_id')) {
            $this->line('  Kolom roles.proyek_id belum ada.');

            return;
        }
        $jumlahProyek = DB::table('proyeks')->whereNull('deleted_at')->count();
        $role = DB::table('roles')->whereNull('proyek_id')->whereNotIn('name', self::ROLE_BAWAAN)->orderBy('name')->get(['id', 'name']);
        if ($role->isEmpty()) {
            $this->line('  Tidak ada: hanya role bawaan (superadmin, admin, sekolah, kurir) yang dipakai bersama.');

            return;
        }
        $baris = $role->map(function ($r) use ($jumlahProyek) {
            $proyek = DB::table('model_has_roles as mr')->join('users as u', 'u.id', '=', 'mr.model_id')
                ->where('mr.role_id', $r->id)->where('mr.model_type', 'App\\Models\\User')->whereNotNull('u.proyek_id')
                ->distinct()->pluck('u.proyek_id');
            $nasib = match (true) {
                str_starts_with($r->name, 'owner_penyedia_') => 'ikut proyek penyedianya',
                $proyek->count() === 1 => 'jadi milik proyek #' . $proyek->first(),
                $proyek->isEmpty() && $jumlahProyek === 1 => 'jadi milik satu-satunya proyek',
                default => 'tetap bersama (hanya superadmin yang bisa mengubah)',
            };

            return [$r->id, $r->name, $proyek->implode(', ') ?: '-', $nasib];
        })->all();
        $this->table(['ID', 'Role', 'Proyek pemakai', 'Setelah migrasi'], $baris);
    }

    private function suratJalanLintasProyek(): void
    {
        $this->judul('Surat jalan yang proyeknya tidak sama dengan ordernya');
        if (! Schema::hasColumn('surat_jalan_customers', 'proyek_id')) {
            $this->line('  -');

            return;
        }
        $n = DB::table('surat_jalan_customers as s')->join('customer_orders as o', 'o.id', '=', 's.customer_order_id')
            ->whereRaw('NOT (s.proyek_id <=> o.proyek_id)')->count();
        $gabungan = DB::table('surat_jalan_customers as a')->join('surat_jalan_customers as b', 'b.id', '=', 'a.gabung_ke_id')
            ->whereRaw('NOT (a.proyek_id <=> b.proyek_id)')->count();
        if ($n === 0 && $gabungan === 0) {
            $this->line('  Tidak ada.');

            return;
        }
        $this->tandai(($n + $gabungan) . ' surat jalan');
        $this->line("  Surat jalan beda proyek dengan ordernya: {$n}; gabungan lintas proyek: {$gabungan}.");
    }

    /** @return list<string> tabel yang punya kolom proyek_id */
    private function tabelBerproyek(): array
    {
        return collect(Schema::getTables())->pluck('name')
            ->filter(fn ($t) => Schema::hasColumn($t, 'proyek_id'))->sort()->values()->all();
    }

    private function judul(string $teks): void
    {
        $this->newLine();
        $this->line('<options=bold>' . $teks . '</>');
    }

    private function tandai(string $apa): void
    {
        $this->perhatian++;
        $this->warn('  [!] PERLU PERHATIAN: ' . $apa);
    }
}
