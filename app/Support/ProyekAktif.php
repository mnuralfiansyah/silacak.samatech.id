<?php

namespace App\Support;

use App\Models\Proyek;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Proyek yang sedang dibuka pada request ini.
 *
 * - Akun proyek (users.proyek_id terisi): selalu proyek akunnya, tidak bisa diganti.
 * - Superadmin global (users.proyek_id kosong + role superadmin): proyek yang dipilih
 *   di navbar dan disimpan di sesi. Kosong berarti mode "Semua Proyek".
 * - Tanpa login (artisan, queue, seeder): tidak ada proyek, kecuali dipaksa lewat pakai().
 * - Halaman kurir hasil scan QR surat jalan: proyek surat jalan itu, untuk satu request
 *   saja (tetapkanUntukRequest, dipasang middleware ProyekSuratJalanKurir).
 */
class ProyekAktif
{
    public const SESSION_KEY = 'proyek_aktif_id';

    /** Atribut request berisi proyek yang berlaku khusus untuk request itu. */
    public const ATRIBUT_REQUEST = 'proyek_aktif_request';

    /** Proyek yang dipaksa lewat pakai(); dipakai untuk artisan, seeder, dan tes. */
    private static ?int $dipaksa = null;

    private static bool $adaPaksaan = false;

    public static function id(): ?int
    {
        if (static::$adaPaksaan) {
            return static::$dipaksa;
        }

        if ($dariRequest = static::dariRequest()) {
            return $dariRequest;
        }

        $user = static::user();

        if (! $user) {
            return null;
        }

        if ($user->proyek_id) {
            return (int) $user->proyek_id;
        }

        if (static::isSuperadminGlobal($user)) {
            $id = static::sessionValue();

            if ($id) {
                return (int) $id;
            }

            // Baru ada satu proyek: tidak perlu memilih, langsung masuk ke proyek itu.
            return static::satuSatunyaProyekId();
        }

        return null;
    }

    /**
     * Proyek untuk data baru: proyek aktif, atau satu-satunya proyek bila baru ada satu
     * (misalnya data yang dibuat lewat artisan atau seeder sebelum proyek lain diimpor).
     */
    public static function idUntukDataBaru(): ?int
    {
        return static::id() ?? static::satuSatunyaProyekId();
    }

    /**
     * Query hanya perlu disaring bila ada lebih dari satu proyek. Dengan satu proyek
     * semua data memang miliknya, termasuk baris lama yang belum punya proyek_id.
     */
    public static function perluSaring(): bool
    {
        return static::jumlahProyek() > 1;
    }

    public static function jumlahProyek(): int
    {
        $app = app();
        $kunci = 'proyek.jumlah';

        if (! $app->bound($kunci)) {
            $app->scoped($kunci, function () {
                try {
                    return Proyek::query()->count();
                } catch (\Throwable) {
                    return 0; // tabel proyeks belum dimigrasi
                }
            });
        }

        return (int) $app->make($kunci);
    }

    public static function lupakanCache(): void
    {
        app()->forgetInstance('proyek.jumlah');
        app()->forgetInstance('proyek.satu');
        app()->forgetInstance('proyek.rakitan');
    }

    /**
     * Proyek yang sedang dibuka bertipe rakitan (Proyek::TIPE_RAKITAN): label status order dan
     * panel progres di halaman ini mengikuti alur rakitan. Mode Semua Proyek = bukan rakitan.
     */
    public static function rakitan(): bool
    {
        return static::proyekIdentitas()?->isRakitan() ?? false;
    }

    private static function satuSatunyaProyekId(): ?int
    {
        if (static::jumlahProyek() !== 1) {
            return null;
        }

        $app = app();

        if (! $app->bound('proyek.satu')) {
            $app->scoped('proyek.satu', fn () => (int) Proyek::query()->value('id'));
        }

        return $app->make('proyek.satu') ?: null;
    }

    public static function proyek(): ?Proyek
    {
        $id = static::id();

        if (! $id) {
            return null;
        }

        $app = app();
        $kunci = 'proyek.aktif.' . $id;

        if (! $app->bound($kunci)) {
            $app->scoped($kunci, fn () => Proyek::query()->find($id));
        }

        return $app->make($kunci);
    }

    /**
     * Proyek yang identitasnya (nama aplikasi, kop, penandatangan) dipakai sekarang:
     * proyek aktif, atau satu-satunya proyek bila baru ada satu (misalnya di halaman login).
     * Null berarti identitas umum aplikasi dari tabel settings.
     */
    public static function proyekIdentitas(): ?Proyek
    {
        $id = static::idUntukDataBaru();

        if (! $id) {
            return null;
        }

        $app = app();
        $kunci = 'proyek.aktif.' . $id;

        if (! $app->bound($kunci)) {
            $app->scoped($kunci, fn () => Proyek::query()->find($id));
        }

        return $app->make($kunci);
    }

    /** Superadmin yang tidak terikat ke satu proyek dan sedang di mode Semua Proyek. */
    public static function modeSemuaProyek(): bool
    {
        $user = static::user();

        return $user && static::isSuperadminGlobal($user) && static::id() === null;
    }

    public static function isSuperadminGlobal(?User $user = null): bool
    {
        $user ??= static::user();

        if (! $user || $user->proyek_id) {
            return false;
        }

        return method_exists($user, 'hasRole')
            && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'));
    }

    /**
     * Akun yang tidak boleh login: bukan superadmin dan tidak terhubung ke proyek, selama ada
     * lebih dari satu proyek. Tanpa proyek, akun seperti ini melihat data semua proyek dan data
     * yang dibuatnya tersimpan tanpa proyek.
     */
    public static function akunDitolak(?User $user): bool
    {
        if ($user === null || $user->proyek_id) {
            return false;
        }

        return ! static::isSuperadminGlobal($user) && static::perluSaring();
    }

    /** Superadmin global memilih proyek (null = Semua Proyek). */
    public static function pilih(?int $proyekId): void
    {
        if (! app()->bound('session')) {
            return;
        }

        if ($proyekId) {
            session()->put(static::SESSION_KEY, $proyekId);
        } else {
            session()->forget(static::SESSION_KEY);
        }
    }

    /**
     * Pakai proyek tertentu sampai request ini selesai, tanpa menyentuh sesi. Dipakai halaman
     * kurir: kurir tidak login, jadi proyeknya diambil dari surat jalan yang di-scan. Dengan
     * begitu query, data gabungan, dan identitas (nama aplikasi) mengikuti proyek surat jalan.
     */
    public static function tetapkanUntukRequest(Request $request, int $proyekId): void
    {
        $request->attributes->set(static::ATRIBUT_REQUEST, $proyekId);
    }

    private static function dariRequest(): ?int
    {
        try {
            $id = app()->bound('request') ? app('request')->attributes->get(static::ATRIBUT_REQUEST) : null;
        } catch (\Throwable) {
            return null;
        }

        return $id ? (int) $id : null;
    }

    /**
     * Jalankan callback dengan proyek tertentu, lalu kembalikan keadaan semula.
     */
    public static function pakai(?int $proyekId, callable $callback): mixed
    {
        $lamaAda = static::$adaPaksaan;
        $lamaId = static::$dipaksa;

        static::$adaPaksaan = true;
        static::$dipaksa = $proyekId;

        try {
            return $callback();
        } finally {
            static::$adaPaksaan = $lamaAda;
            static::$dipaksa = $lamaId;
        }
    }

    /**
     * Aturan unique yang hanya berlaku di dalam proyek aktif, misalnya nomor
     * dokumen: CO-20261117-0001 boleh sama di dua proyek.
     */
    public static function unique(string $table, string $column = 'NULL'): Unique
    {
        $rule = Rule::unique($table, $column);
        $id = static::id();

        return $id && static::perluSaring() ? $rule->where('proyek_id', $id) : $rule;
    }

    private static function user(): ?User
    {
        try {
            $user = Auth::user();
        } catch (\Throwable) {
            return null;
        }

        return $user instanceof User ? $user : null;
    }

    private static function sessionValue(): mixed
    {
        try {
            return app()->bound('session') ? session(static::SESSION_KEY) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
