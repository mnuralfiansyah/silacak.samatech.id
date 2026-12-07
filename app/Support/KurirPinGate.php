<?php

namespace App\Support;

use App\Models\Proyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

/**
 * Gerbang akses kurir tanpa login.
 *
 * Kurir membuka surat jalan lewat scan QR, jadi tidak ada akun yang dipakai. Sebagai gantinya
 * PIN 6 digit ditukar dengan penanda di session yang berlaku untuk satu sesi browser.
 *
 * PIN per proyek:
 *  - Proyek yang punya PIN sendiri (Kelola Proyek) hanya bisa dibuka dengan PIN itu.
 *  - Proyek tanpa PIN sendiri memakai PIN umum APP_KURIR_PASSWORD (perilaku lama).
 * Penanda di session dicatat per "kunci" (proyek:{id} atau umum), jadi lolos PIN proyek A tidak
 * membuka surat jalan proyek B.
 */
class KurirPinGate
{
    /** Session: [kunci => waktu lolos]. Nilai angka (versi lama) dibaca sebagai kunci umum. */
    public const SESSION_KEY = 'kurir_pin_verified_at';

    public const INTENDED_KEY = 'kurir_pin_intended';

    public const LAST_SHIPMENT_KEY = 'kurir_sj_terakhir';

    public const UMUM = 'umum';

    /**
     * PIN umum (APP_KURIR_PASSWORD), atau null bila belum diisi di .env.
     */
    public static function configuredPin(): ?string
    {
        $pin = trim((string) config('kurir.pin'));

        return $pin === '' ? null : $pin;
    }

    // ------------------------------------------------------------------ kunci

    /** Kunci PIN untuk surat jalan proyek ini: proyek:{id} bila proyeknya punya PIN sendiri. */
    public static function kunciProyek(?int $proyekId): string
    {
        if ($proyekId && ($proyek = Proyek::query()->find($proyekId)) && $proyek->punyaPinKurir()) {
            return 'proyek:' . $proyek->id;
        }

        return self::UMUM;
    }

    public static function kunciSuratJalan(int|string|null $id): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        $sj = DB::table('surat_jalan_customers')->where('id', (int) $id)->first(['proyek_id']);

        return $sj ? self::kunciProyek($sj->proyek_id ? (int) $sj->proyek_id : null) : null;
    }

    /** Kunci PIN surat jalan yang dituju sebuah alamat /pengiriman/{id}/..., atau null. */
    public static function kunciDariUrl(?string $url): ?string
    {
        $path = (string) parse_url((string) $url, PHP_URL_PATH);

        return preg_match('#/pengiriman/(?:surat-jalan/)?(\d+)(?:/|$)#', $path, $m) ? self::kunciSuratJalan($m[1]) : null;
    }

    /** PIN yang benar untuk sebuah kunci, atau null bila belum diatur. */
    public static function pinUntukKunci(string $kunci): ?string
    {
        if (str_starts_with($kunci, 'proyek:')) {
            $proyek = Proyek::query()->find((int) substr($kunci, 7));

            return $proyek?->punyaPinKurir() ? (string) $proyek->pin_kurir : null;
        }

        return self::configuredPin();
    }

    /**
     * PIN diketik tanpa tujuan (tidak ada surat jalan yang sedang dibuka): kunci yang cocok.
     * PIN proyek unik antar proyek dan tidak boleh sama dengan PIN umum (dijaga Kelola Proyek).
     */
    public static function kunciUntukPin(string $pin): ?string
    {
        foreach (Proyek::query()->whereNotNull('pin_kurir')->get() as $proyek) {
            if ($proyek->cocokPinKurir($pin)) {
                return 'proyek:' . $proyek->id;
            }
        }

        $umum = self::configuredPin();

        return $umum !== null && hash_equals($umum, trim($pin)) ? self::UMUM : null;
    }

    /** Ada PIN yang bisa dipakai sama sekali (umum atau milik salah satu proyek). */
    public static function adaPin(): bool
    {
        return self::configuredPin() !== null || Proyek::query()->whereNotNull('pin_kurir')->exists();
    }

    public static function matches(?string $pin, string $kunci = self::UMUM): bool
    {
        $benar = self::pinUntukKunci($kunci);

        return $benar !== null && $pin !== null && hash_equals($benar, trim($pin));
    }

    // ------------------------------------------------------------------ session

    /**
     * Sesi browser ini sudah lolos PIN untuk kunci itu dan belum kedaluwarsa.
     * Tanpa kunci: lolos PIN apa saja (dipakai detak sesi dan penanganan CSRF).
     */
    public static function passed(Request $request, ?string $kunci = null): bool
    {
        $lolos = self::kunciLolos($request);

        return $kunci === null ? $lolos !== [] : in_array($kunci, $lolos, true);
    }

    /** @return list<string> kunci yang masih berlaku di sesi ini */
    public static function kunciLolos(Request $request): array
    {
        $catatan = self::catatan($request);
        $ttl = max(1, (int) config('kurir.pin_ttl', 480)) * 60;
        $berlaku = array_filter($catatan, fn ($waktu) => (time() - (int) $waktu) <= $ttl);

        if (count($berlaku) !== count($catatan)) {
            $berlaku ? $request->session()->put(self::SESSION_KEY, $berlaku) : self::forget($request);
        }

        return array_keys($berlaku);
    }

    public static function remember(Request $request, string $kunci = self::UMUM): void
    {
        $catatan = self::catatan($request);
        $request->session()->regenerate();
        $catatan[$kunci] = time();
        $request->session()->put(self::SESSION_KEY, $catatan);
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /** @return array<string, int> */
    private static function catatan(Request $request): array
    {
        $nilai = $request->session()->get(self::SESSION_KEY);

        if (is_numeric($nilai)) {
            return (int) $nilai > 0 ? [self::UMUM => (int) $nilai] : [];
        }

        return is_array($nilai) ? array_filter($nilai, 'is_numeric') : [];
    }

    // ------------------------------------------------------------------ tujuan

    /**
     * Ingat surat jalan terakhir yang dibuka kurir di browser ini.
     *
     * Disimpan sebagai cookie, bukan session, supaya tetap ada walau session
     * habis. Gunanya: kalau PIN diminta lagi dan tujuan aslinya sudah hilang,
     * kurir tetap bisa dikembalikan ke surat jalannya tanpa mengetik apa pun.
     */
    public static function rememberShipment(int|string|null $id): void
    {
        if (! is_numeric($id)) {
            return;
        }

        Cookie::queue(Cookie::make(self::LAST_SHIPMENT_KEY, (string) (int) $id, 60 * 24 * 30));
    }

    public static function lastShipmentId(Request $request): ?int
    {
        $id = $request->cookie(self::LAST_SHIPMENT_KEY);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * Simpan halaman yang tadi dituju supaya bisa dilanjutkan setelah PIN benar.
     */
    public static function setIntended(Request $request, string $url): void
    {
        $request->session()->put(self::INTENDED_KEY, $url);
    }

    /**
     * Lihat tujuan tanpa menghapusnya, dipakai untuk mengisi ulang form PIN.
     */
    public static function peekIntended(Request $request): ?string
    {
        $url = $request->session()->get(self::INTENDED_KEY);

        return is_string($url) && $url !== '' ? $url : null;
    }

    public static function pullIntended(Request $request): ?string
    {
        $url = $request->session()->pull(self::INTENDED_KEY);

        return is_string($url) && $url !== '' ? $url : null;
    }
}
