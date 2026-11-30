<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penanganan token CSRF kedaluwarsa supaya pengguna tidak pernah melihat
 * halaman "419 Page Expired".
 *
 * Aturannya sederhana:
 *  1. Session diberi token baru, jadi halaman berikutnya langsung bisa submit.
 *  2. Kalau sesinya masih hidup (sudah login atau sudah lolos PIN kurir),
 *     pengguna dilanjutkan ke halaman yang tadi dituju.
 *  3. Kalau sesinya benar-benar hilang, kurir dikembalikan ke halaman PIN
 *     dengan alamat tujuan ikut dibawa lewat query "next", sehingga setelah
 *     PIN benar dia langsung mendarat di halaman yang tadi dia buka.
 *  4. Permintaan AJAX tidak pernah dibalas 419; klien menerima token baru
 *     supaya bisa mengirim ulang sendiri tanpa mengganggu kurir.
 */
class ExpiredCsrfResponder
{
    public static function respond(Request $request): Response
    {
        // Session-nya bisa jadi baru dibuat karena yang lama sudah hilang.
        // Token diperbarui dulu supaya respons di bawah membawa token valid.
        if ($request->hasSession()) {
            $request->session()->regenerateToken();
        }

        $masihBersesi = $request->user() !== null
            || ($request->hasSession() && KurirPinGate::passed($request));
        $tujuan = self::intendedUrl($request);

        if (self::wantsJson($request)) {
            return response()->json([
                'ok' => false,
                'csrf_expired' => true,
                'token' => csrf_token(),
                'pin_ok' => $masihBersesi,
                'message' => $masihBersesi
                    ? 'Halaman sempat kedaluwarsa. Data belum tersimpan, silakan kirim ulang.'
                    : 'Sesi sudah berakhir. Silakan masukkan PIN kembali.',
                'redirect' => $masihBersesi ? null : self::pinUrl($tujuan),
            ], $masihBersesi ? 409 : 401);
        }

        if ($masihBersesi) {
            return redirect($tujuan ?: self::fallbackUrl($request))
                ->with('warning', 'Halaman sempat kedaluwarsa dan sudah dimuat ulang. Silakan ulangi isian terakhir.');
        }

        if (self::areaKurir($request)) {
            return redirect(self::pinUrl($tujuan))
                ->with('pin_notice', 'Sesi halaman sudah kedaluwarsa. Masukkan PIN sekali lagi untuk melanjutkan.');
        }

        return redirect(self::loginUrl())
            ->with('error', 'Sesi Anda sudah kedaluwarsa. Silakan masuk kembali.');
    }

    /**
     * Halaman kurir (dibuka dari scan QR, tanpa login).
     */
    public static function areaKurir(Request $request): bool
    {
        // /profil_kurir sengaja tidak masuk: halaman itu untuk user yang login,
        // bukan kurir hasil scan QR, jadi jatuhnya ke halaman login.
        return $request->is('pengiriman', 'pengiriman/*');
    }

    /**
     * Halaman yang layak dibuka ulang setelah token diperbarui.
     *
     * GET cukup alamat itu sendiri. POST/PUT tidak bisa diulang lewat GET,
     * jadi dipakai halaman asal (referer) selama masih satu host.
     */
    public static function intendedUrl(Request $request): ?string
    {
        if ($request->isMethodSafe()) {
            return $request->fullUrl();
        }

        // Form kurir menitipkan tujuannya di field "next"; itu lebih dipercaya
        // daripada referer karena tidak ikut hilang saat session mati.
        if ($next = self::sanitizeUrl($request, $request->input('next'))) {
            return $next;
        }

        return self::sanitizeUrl($request, (string) $request->headers->get('referer', ''));
    }

    /**
     * Terima alamat tujuan hanya bila masih satu host, supaya tidak jadi
     * lubang open redirect.
     */
    public static function sanitizeUrl(Request $request, ?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        // Alamat relatif ("/pengiriman/12/edit") selalu aman.
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $request->getSchemeAndHttpHost() . $url;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if ($host === null || strcasecmp((string) $host, $request->getHost()) !== 0) {
            return null;
        }

        // Halaman PIN sendiri tidak pernah jadi tujuan, nanti muter-muter.
        if (str_contains((string) parse_url($url, PHP_URL_PATH), '/pengiriman/pin')) {
            return null;
        }

        return $url;
    }

    public static function pinUrl(?string $tujuan): string
    {
        return route('pengiriman.pin', $tujuan ? ['next' => $tujuan] : []);
    }

    private static function fallbackUrl(Request $request): string
    {
        if (self::areaKurir($request) && ! $request->user()) {
            return self::pinUrl(null);
        }

        return url('/');
    }

    private static function loginUrl(): string
    {
        return \Illuminate\Support\Facades\Route::has('login') ? route('login') : url('/');
    }

    private static function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax();
    }
}
