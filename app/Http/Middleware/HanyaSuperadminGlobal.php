<?php

namespace App\Http\Middleware;

use App\Support\ProyekAktif;
use Closure;
use Illuminate\Http\Request;

/** Halaman yang hanya untuk superadmin semua proyek, misalnya Kelola Proyek. */
class HanyaSuperadminGlobal
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(ProyekAktif::isSuperadminGlobal($request->user()), 403, 'Halaman ini hanya untuk superadmin semua proyek.');

        return $next($request);
    }
}
