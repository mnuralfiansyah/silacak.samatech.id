<?php

namespace App\Http\Middleware;

use App\Support\ProyekAktif;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Akun yang bukan superadmin dan tidak terhubung ke proyek tidak boleh membuka aplikasi
 * selama ada lebih dari satu proyek.
 *
 * Tanpa proyek, ProyekAktif::id() kosong: global scope BelongsToProyek tidak menyaring
 * (akun melihat data semua proyek) dan data yang dibuatnya tersimpan tanpa proyek_id
 * (tidak terlihat oleh proyek mana pun). Akun seperti ini dikeluarkan sampai superadmin
 * menghubungkannya ke proyek.
 *
 * Selama baru ada satu proyek, akun lama tanpa proyek tetap boleh masuk: semua data memang
 * milik proyek itu dan data barunya otomatis diberi proyek tersebut.
 */
class TolakAkunTanpaProyek
{
    public const PESAN = 'Akun ini belum terhubung ke proyek mana pun, jadi tidak bisa membuka data. '
        . 'Minta superadmin menghubungkan akun ini ke proyeknya.';

    public function handle(Request $request, Closure $next)
    {
        if (! ProyekAktif::akunDitolak($request->user()) || $request->routeIs('logout', 'logout.get')) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => self::PESAN], 403);
        }

        return redirect()->route('login')->withErrors(['email' => self::PESAN]);
    }
}
