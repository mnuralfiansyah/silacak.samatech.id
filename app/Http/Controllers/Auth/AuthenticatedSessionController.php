<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TolakAkunTanpaProyek;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\ProyekAktif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{

    protected function username(): string
    {
        $login = request()->input('email'); // bisa username atau email

        // cek apakah input mengandung @ -> email
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // merge supaya Auth::attempt bisa jalan
        request()->merge([$field => $login]);

        return $field;
    }



    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login_type = filter_var($credentials['email'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';


        // print_r([
        //     $login_type => $credentials['email'],
        //     'password' => $credentials['password'],
        // ]);exit;

        if (Auth::attempt([
            $login_type => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            // Selain superadmin, akun tanpa proyek ditolak sejak login (lihat ProyekAktif::akunDitolak).
            if (ProyekAktif::akunDitolak($request->user())) {
                Auth::guard('web')->logout();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => TolakAkunTanpaProyek::PESAN])->onlyInput('email');
            }

            $request->session()->regenerate();

            if ($request->user()->isSchoolUser()) {
                return redirect()->route('verifikasi_sekolah.index');
            }

            // print_r('aa');exit;

            // return redirect()->intended(RouteServiceProvider::dashboard);
             return redirect()->intended('/dashboard');
        }

        return back()->withErrors([
            'email' => 'Login gagal, periksa kembali email/username dan password.',
        ]);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
