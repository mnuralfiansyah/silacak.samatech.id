<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Gerbang akses kurir tanpa login.
 *
 * Kurir membuka surat jalan lewat scan QR, jadi tidak ada akun yang dipakai.
 * Sebagai gantinya satu PIN 6 digit (APP_KURIR_PASSWORD) ditukar dengan
 * penanda di session yang berlaku untuk satu sesi browser.
 */
class KurirPinGate
{
    public const SESSION_KEY = 'kurir_pin_verified_at';

    public const INTENDED_KEY = 'kurir_pin_intended';

    public const LAST_SHIPMENT_KEY = 'kurir_sj_terakhir';

    /**
     * PIN yang dikonfigurasi, atau null bila belum diisi di .env.
     */
    public static function configuredPin(): ?string
    {
        $pin = trim((string) config('kurir.pin'));

        return $pin === '' ? null : $pin;
    }

    /**
     * Sesi browser ini sudah pernah memasukkan PIN dan belum kedaluwarsa.
     */
    public static function passed(Request $request): bool
    {
        $verifiedAt = (int) $request->session()->get(self::SESSION_KEY, 0);

        if ($verifiedAt <= 0) {
            return false;
        }

        $ttl = max(1, (int) config('kurir.pin_ttl', 480)) * 60;

        if ((time() - $verifiedAt) > $ttl) {
            self::forget($request);

            return false;
        }

        return true;
    }

    /**
     * Cocokkan PIN yang diketik kurir dengan yang ada di konfigurasi.
     */
    public static function matches(?string $pin): bool
    {
        $expected = self::configuredPin();

        if ($expected === null || $pin === null) {
            return false;
        }

        return hash_equals($expected, trim($pin));
    }

    public static function remember(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, time());
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Simpan halaman yang tadi dituju supaya bisa dilanjutkan setelah PIN benar.
     */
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
