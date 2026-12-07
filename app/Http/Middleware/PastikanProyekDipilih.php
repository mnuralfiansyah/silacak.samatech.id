<?php

namespace App\Http\Middleware;

use App\Support\ProyekAktif;
use Closure;
use Illuminate\Http\Request;

/**
 * Di mode Semua Proyek, superadmin hanya membuka dashboard gabungan, Kelola Proyek,
 * dan daftar user. Halaman lain (Activity, Master Data, cetakan) selalu milik satu
 * proyek, jadi superadmin diminta memilih proyek dulu supaya data baru tidak
 * tersimpan tanpa proyek dan cetakan memakai kop yang benar.
 */
class PastikanProyekDipilih
{
    /** Nama route yang boleh dibuka tanpa memilih proyek. */
    public const BOLEH = [
        'dashboard',
        'dashboardHome',
        'proyek.*',
        'profile.*',
        'password.*',
        'logout',
        'logout.get',
        'users.*',
        'login',
        'verification.*',
        // Halaman kurir per surat jalan (scan QR): proyeknya diambil dari surat jalan itu
        // oleh middleware kurir.proyek, jadi tidak perlu memilih proyek dulu.
        'pengiriman.show',
        'pengiriman.edit',
        'pengiriman.update',
        'pengiriman.terima',
        'pengiriman.foto.unduh',
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! $request->user() || ! ProyekAktif::modeSemuaProyek()) {
            return $next($request);
        }

        if ($request->routeIs(...self::BOLEH)) {
            return $next($request);
        }

        $pesan = 'Pilih proyek di navbar dulu untuk membuka halaman ini.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $pesan], 409);
        }

        return redirect()->route('dashboard')->with('error', $pesan);
    }
}
