<?php

namespace App\Http\Middleware;

use App\Models\SuratJalanCustomer;
use App\Support\ExpiredCsrfResponder;
use App\Support\KurirPinGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melindungi halaman pengiriman yang dibuka kurir dari hasil scan QR.
 *
 * Urutan pemeriksaan:
 *  1. User yang sudah login lewat begitu saja (perilaku lama tidak berubah).
 *  2. Sesi browser yang sudah memasukkan PIN proyek surat jalan ini lewat sampai TTL habis.
 *  3. Surat jalan yang sudah is_terima lewat untuk permintaan baca, karena
 *     isinya hanya ditampilkan dan tidak bisa diubah lagi.
 *  4. Selain itu diarahkan ke halaman PIN, dan alamat yang tadi dituju
 *     disimpan supaya bisa dilanjutkan otomatis setelah PIN benar.
 */
class EnsureKurirPin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Halaman satu surat jalan: PIN yang dicek adalah PIN proyek surat jalan itu, jadi lolos
        // PIN proyek A tidak membuka surat jalan proyek B. Halaman tanpa surat jalan (daftar
        // lanjut): cukup sudah lolos PIN mana pun; isinya disaring per proyek di controller.
        $kunci = KurirPinGate::kunciSuratJalan($request->route('id'));

        if ($request->user() || KurirPinGate::passed($request, $kunci)) {
            return $next($request);
        }

        // Surat jalan yang sudah diterima tidak lagi bisa diubah, isinya cuma
        // ditampilkan. Kurir yang men-scan ulang QR-nya tidak perlu PIN.
        if ($request->isMethodSafe() && $this->sudahDiterima($request)) {
            return $next($request);
        }

        $intended = $this->intendedUrl($request);

        if ($intended) {
            KurirPinGate::setIntended($request, $intended);
        }

        // Surat jalan yang tadi mau dibuka ikut diingat di cookie, jadi kalau
        // session-nya hilang pun kurir tetap bisa dibalikkan ke sini setelah
        // PIN benar, tanpa perlu mengetik atau scan ulang.
        KurirPinGate::rememberShipment($request->route('id'));

        // Tujuan ikut dititipkan di URL, bukan cuma di session, supaya tetap
        // terbawa kalau session-nya sendiri hilang sebelum PIN diketik.
        $pinUrl = ExpiredCsrfResponder::pinUrl($intended);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi PIN kurir sudah berakhir. Silakan masukkan PIN kembali.',
                'redirect' => $pinUrl,
            ], 401);
        }

        return redirect($pinUrl);
    }

    /**
     * Surat jalan pada URL ini sudah berstatus diterima.
     */
    private function sudahDiterima(Request $request): bool
    {
        $id = $request->route('id');

        if (! is_numeric($id)) {
            return false;
        }

        return (bool) SuratJalanCustomer::whereKey($id)->value('is_terima');
    }

    /**
     * Halaman yang layak dibuka setelah PIN benar.
     *
     * Untuk permintaan GET cukup alamat itu sendiri. Untuk POST/PUT (misalnya
     * submit form yang sesinya keburu habis) alamat itu tidak bisa dibuka ulang
     * lewat GET, jadi dipakai halaman asal selama masih satu host.
     */
    private function intendedUrl(Request $request): ?string
    {
        if ($request->isMethodSafe()) {
            return $request->fullUrl();
        }

        $referer = (string) $request->headers->get('referer', '');

        if ($referer === '' || parse_url($referer, PHP_URL_HOST) !== $request->getHost()) {
            return null;
        }

        return $referer;
    }
}
