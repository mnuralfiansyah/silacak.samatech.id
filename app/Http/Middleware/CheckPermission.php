<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Helpers\MenuHelper;

class CheckPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        // Super Admin bypass
        if (auth()->user()->hasRole('Super Admin')) {
            return $next($request);
        }

        if (auth()->user()->hasRole('superadmin')) {
            return $next($request);
        }

        // Check if user has any of the required permissions (cached)
        if (MenuHelper::canAny($permissions)) {
            return $next($request);
        }

        // Unauthorized
        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}