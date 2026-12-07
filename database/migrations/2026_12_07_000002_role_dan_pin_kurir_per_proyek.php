<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Role dan PIN kurir per proyek.
 *
 * - roles: nama role cukup unik di dalam satu proyek (unique name + guard + proyek_id), jadi
 *   proyek A dan B boleh sama-sama punya role "Gudang". Role bawaan (proyek_id kosong: superadmin,
 *   admin, sekolah, kurir) tetap satu untuk semua proyek; namanya dijaga di aplikasi (RoleProyek).
 * - Role owner penyedia yang dulu dibuat tanpa proyek ikut proyek penyedianya.
 * - proyeks.pin_kurir: PIN kurir khusus proyek (terenkripsi). Kosong = memakai PIN umum
 *   APP_KURIR_PASSWORD seperti sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Database lama satu proyek (belum digabung, misalnya sumber proyek:impor): tidak ada
        // proyek, jadi tidak ada yang perlu dipisah per proyek.
        if (! Schema::hasTable('proyeks') || ! Schema::hasColumn('roles', 'proyek_id')) {
            return;
        }

        if (! Schema::hasColumn('proyeks', 'pin_kurir')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->text('pin_kurir')->nullable()->after('nomor_kontrak');
            });
        }

        if ($this->adaIndex('roles', 'roles_name_guard_name_unique')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique('roles_name_guard_name_unique');
            });
        }
        if (! $this->adaIndex('roles', 'roles_name_guard_proyek_unique')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unique(['name', 'guard_name', 'proyek_id'], 'roles_name_guard_proyek_unique');
            });
        }

        if (Schema::hasColumn('roles', 'penyedia_id') && Schema::hasColumn('penyedias', 'proyek_id')) {
            DB::table('roles')
                ->whereNull('proyek_id')
                ->where('name', 'like', 'owner\_penyedia\_%')
                ->orderBy('id')
                ->get(['id', 'name'])
                ->each(function ($role) {
                    $penyediaId = (int) substr($role->name, strlen('owner_penyedia_'));
                    $proyekId = DB::table('penyedias')->where('id', $penyediaId)->value('proyek_id');
                    if ($proyekId) {
                        $this->pindahkanRole($role->id, $role->name, (int) $proyekId);
                    }
                });
        }

        // Role buatan (bukan bawaan) yang tersimpan tanpa proyek sebelum aplikasi digabung: ikut
        // proyek akun pemakainya bila semuanya di satu proyek. Tanpa pemakai dan baru ada satu
        // proyek: milik proyek itu. Dipakai beberapa proyek: tetap bersama.
        $jumlahProyek = DB::table('proyeks')->whereNull('deleted_at')->count();
        DB::table('roles')
            ->whereNull('proyek_id')
            ->whereNotIn('name', self::BAWAAN)
            ->where('name', 'not like', 'owner\_penyedia\_%')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->each(function ($role) use ($jumlahProyek) {
                $proyekIds = DB::table('model_has_roles')
                    ->join('users', 'users.id', '=', 'model_has_roles.model_id')
                    ->where('model_has_roles.role_id', $role->id)
                    ->where('model_has_roles.model_type', 'App\\Models\\User')
                    ->whereNotNull('users.proyek_id')
                    ->distinct()
                    ->pluck('users.proyek_id');

                if ($proyekIds->count() === 1) {
                    $this->pindahkanRole($role->id, $role->name, (int) $proyekIds->first());
                } elseif ($proyekIds->isEmpty() && $jumlahProyek === 1) {
                    $this->pindahkanRole($role->id, $role->name, (int) DB::table('proyeks')->whereNull('deleted_at')->value('id'));
                }
            });
    }

    /** Role bawaan: dipakai kode aplikasi lewat namanya, tetap satu untuk semua proyek. */
    private const BAWAAN = ['superadmin', 'Super Admin', 'admin', 'sekolah', 'kurir'];

    private function pindahkanRole(int $roleId, string $nama, int $proyekId): void
    {
        $bentrok = DB::table('roles')->where('proyek_id', $proyekId)->where('name', $nama)->where('id', '!=', $roleId)->exists();
        if (! $bentrok) {
            DB::table('roles')->where('id', $roleId)->update(['proyek_id' => $proyekId]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('proyeks') || ! Schema::hasColumn('roles', 'proyek_id')) {
            return;
        }

        if ($this->adaIndex('roles', 'roles_name_guard_proyek_unique')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique('roles_name_guard_proyek_unique');
            });
        }
        // Indeks lama hanya bisa dipasang lagi bila tidak ada nama role yang sama di dua proyek.
        $ganda = DB::table('roles')->select('name', 'guard_name')->groupBy('name', 'guard_name')->havingRaw('COUNT(*) > 1')->exists();
        if (! $ganda && ! $this->adaIndex('roles', 'roles_name_guard_name_unique')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unique(['name', 'guard_name'], 'roles_name_guard_name_unique');
            });
        }

        if (Schema::hasColumn('proyeks', 'pin_kurir')) {
            Schema::table('proyeks', function (Blueprint $table) {
                $table->dropColumn('pin_kurir');
            });
        }
    }

    private function adaIndex(string $tabel, string $nama): bool
    {
        return collect(Schema::getIndexes($tabel))->contains(fn ($i) => $i['name'] === $nama);
    }
};
