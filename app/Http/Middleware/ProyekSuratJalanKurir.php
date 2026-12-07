<?php

namespace App\Http\Middleware;

use App\Models\Proyek;
use App\Support\ProyekAktif;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman kurir (/pengiriman/{id}/...) selalu berjalan di proyek milik surat jalan {id}.
 *
 * QR surat jalan dibuka kurir tanpa login, jadi tidak ada proyek aktif. Tanpa middleware ini
 * halaman kurir membaca data semua proyek dan memakai identitas aplikasi umum. Di sini proyek
 * diambil dari surat jalannya sendiri, lalu:
 *  - QR yang mencantumkan proyek (?p=) harus cocok dengan proyek surat jalannya, supaya QR
 *    tidak pernah membuka surat jalan proyek lain;
 *  - akun yang terikat ke proyek lain ditolak dengan pesan jelas (bukan 404);
 *  - selain itu proyek surat jalan dipakai untuk seluruh request ini (ProyekAktif).
 */
class ProyekSuratJalanKurir
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->route('id');
        if (! is_numeric($id)) {
            return $next($request);
        }

        // Tanpa scope: proyek aktif belum diketahui, justru itu yang dicari.
        $proyekId = DB::table('surat_jalan_customers')->where('id', (int) $id)->whereNull('deleted_at')->value('proyek_id');
        if (! $proyekId) {
            // Tidak ada (controller menjawab 404) atau data lama tanpa proyek.
            return $next($request);
        }
        $proyekId = (int) $proyekId;

        $diQr = $request->query('p');
        if ($diQr !== null && (! is_numeric($diQr) || (int) $diQr !== $proyekId)) {
            // Tanpa nama proyek: pesan ini tampil sebelum PIN dimasukkan.
            return $this->tolak($request, 409, 'QR Tidak Cocok',
                'QR ini dicetak untuk proyek lain, tetapi nomornya sekarang menunjuk surat jalan yang berbeda. '
                . 'Jangan isi apa pun; hubungi admin gudang dan sebutkan nomor surat jalan yang tercetak di kertas.');
        }

        $user = $request->user();
        if ($user && $user->proyek_id && (int) $user->proyek_id !== $proyekId && ProyekAktif::perluSaring()) {
            return $this->tolak($request, 403, 'Surat Jalan Proyek Lain',
                'Surat jalan ini milik ' . $this->namaProyek($proyekId) . ', sedangkan akun yang sedang login milik '
                . $this->namaProyek((int) $user->proyek_id) . '. Logout dulu lalu scan ulang QR-nya untuk masuk dengan PIN kurir.');
        }

        ProyekAktif::tetapkanUntukRequest($request, $proyekId);

        return $next($request);
    }

    private function tolak(Request $request, int $status, string $judul, string $pesan): Response
    {
        if ($request->expectsJson() || ! $request->isMethodSafe()) {
            return response()->json(['ok' => false, 'message' => $pesan], $status);
        }

        return response()->view('pengiriman.notice', ['title' => $judul, 'message' => $pesan], $status);
    }

    private function namaProyek(int $id): string
    {
        $proyek = Proyek::query()->find($id, ['id', 'kode', 'nama_perusahaan']);

        return $proyek ? 'proyek ' . ($proyek->nama_perusahaan ?: $proyek->kode) : 'proyek #' . $id;
    }
}
