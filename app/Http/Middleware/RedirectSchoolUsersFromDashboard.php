<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectSchoolUsersFromDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSchoolUser()) {
            return redirect()->route('verifikasi_sekolah.index');
        }

        return $next($request);
    }
}
