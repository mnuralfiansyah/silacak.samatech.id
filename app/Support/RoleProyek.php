<?php

namespace App\Support;

use App\Models\Penyedia;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

/**
 * Aturan role di aplikasi banyak proyek.
 *
 * - Role bawaan (proyek_id kosong): superadmin, admin, sekolah, kurir. Satu untuk semua proyek,
 *   dipakai kode aplikasi lewat namanya. Hanya superadmin semua proyek yang boleh mengubah izinnya;
 *   namanya tidak bisa diubah atau dihapus siapa pun.
 * - Role proyek (proyek_id terisi): dibuat di dalam proyek (oleh admin proyek atau superadmin yang
 *   sedang memilih proyek itu). Hanya terlihat, bisa dipilih untuk akun, dan bisa diubah di proyek
 *   itu. Nama boleh sama dengan role proyek lain.
 * - Tidak ada yang bisa memberi izin yang tidak ia miliki sendiri (kecuali superadmin).
 *
 * Karena nama role boleh sama di dua proyek, role selalu diberikan ke akun sebagai objek (bukan
 * nama): Spatie mencari nama tanpa melihat proyek.
 */
class RoleProyek
{
    public const SUPERADMIN = ['superadmin', 'Super Admin'];

    /** Role bawaan yang dipakai kode aplikasi lewat namanya. */
    public const BAWAAN = ['superadmin', 'Super Admin', 'admin', 'sekolah', 'kurir'];

    public const AWALAN_OWNER_PENYEDIA = 'owner_penyedia_';

    public const PESAN_BAWAAN = 'Role bawaan dipakai semua proyek, jadi hanya superadmin semua proyek yang bisa mengubahnya. Buat role baru untuk kebutuhan proyek ini.';

    /** Role yang terlihat: role bawaan + role proyek aktif. Tanpa proyek aktif: semua role. */
    public static function terlihat(Builder $query): Builder
    {
        if ($proyekId = ProyekAktif::id()) {
            $query->where(fn ($q) => $q->whereNull('roles.proyek_id')->orWhere('roles.proyek_id', $proyekId));
        }

        return $query;
    }

    /** Role yang boleh dipilih $auth untuk akun di proyek aktif. */
    public static function bolehDipilih(Builder $query, ?User $auth): Builder
    {
        static::terlihat($query)->where('roles.guard_name', 'web');

        // Mode Semua Proyek: akun baru tanpa proyek, jadi hanya role bawaan yang masuk akal.
        if (! ProyekAktif::id() && ProyekAktif::perluSaring()) {
            $query->whereNull('roles.proyek_id');
        }
        if (! static::superadmin($auth)) {
            $query->whereNotIn('roles.name', self::SUPERADMIN);
        }

        return $query;
    }

    public static function bolehDipilihId(int|string|null $roleId, ?User $auth): ?Role
    {
        if (! is_numeric($roleId)) {
            return null;
        }

        return static::bolehDipilih(Role::query(), $auth)->whereKey((int) $roleId)->first();
    }

    public static function bawaan(Role $role): bool
    {
        return $role->proyek_id === null;
    }

    /** Boleh mengubah atau menghapus role ini. */
    public static function bolehKelola(Role $role, ?User $auth): bool
    {
        if (ProyekAktif::isSuperadminGlobal($auth)) {
            return true;
        }

        return $role->proyek_id !== null && (int) $role->proyek_id === (int) ProyekAktif::id();
    }

    /** Nama milik role bawaan atau role owner penyedia: tidak boleh dipakai role buatan. */
    public static function namaDicadangkan(string $nama): bool
    {
        $kunci = mb_strtolower(trim($nama));

        return in_array($kunci, array_map('mb_strtolower', self::BAWAAN), true)
            || str_starts_with($kunci, self::AWALAN_OWNER_PENYEDIA);
    }

    /** Nama sudah dipakai role bawaan atau role lain di proyek yang sama (tanpa membedakan huruf besar). */
    public static function namaDipakai(string $nama, ?int $proyekId, ?int $kecualiId = null): bool
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($nama))])
            ->where(fn ($q) => $q->whereNull('proyek_id')->when($proyekId, fn ($q) => $q->orWhere('proyek_id', $proyekId)))
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->exists();
    }

    /**
     * Nama permission yang boleh diberikan $auth ke sebuah role. Null = semua (superadmin).
     * Akun penyedia: izin owner penyedianya. Akun lain: izin yang ia miliki sendiri, supaya
     * admin proyek tidak bisa membuat role yang lebih kuat dari dirinya.
     *
     * @return list<string>|null
     */
    public static function izinBolehDiberikan(?User $auth): ?array
    {
        if (! $auth) {
            return [];
        }
        if (static::superadmin($auth)) {
            return null;
        }
        if ($auth->penyedia_id) {
            $penyedia = Penyedia::with('owner')->find($auth->penyedia_id);

            return $penyedia?->owner ? $penyedia->owner->getAllPermissions()->pluck('name')->unique()->values()->all() : [];
        }

        return $auth->getAllPermissions()->pluck('name')->unique()->values()->all();
    }

    public static function superadmin(?User $user): bool
    {
        return $user !== null && method_exists($user, 'hasRole') && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'));
    }
}
