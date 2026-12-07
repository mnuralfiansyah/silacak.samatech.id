<?php

use App\Support\ExpiredCsrfResponder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'school.no.dashboard' => \App\Http\Middleware\RedirectSchoolUsersFromDashboard::class,
            'kurir.pin' => \App\Http\Middleware\EnsureKurirPin::class,
            'kurir.proyek' => \App\Http\Middleware\ProyekSuratJalanKurir::class,
            'superadmin.global' => \App\Http\Middleware\HanyaSuperadminGlobal::class,
        ]);

        // Akun non-superadmin tanpa proyek dikeluarkan: tanpa proyek ia melihat data semua
        // proyek dan data barunya tersimpan tanpa proyek.
        $middleware->appendToGroup('web', \App\Http\Middleware\TolakAkunTanpaProyek::class);

        // Superadmin di mode Semua Proyek wajib memilih proyek sebelum membuka data proyek.
        $middleware->appendToGroup('web', \App\Http\Middleware\PastikanProyekDipilih::class);


        // Laravel 13: validateCsrfTokens() kini alias usang dari preventRequestForgery().
        $middleware->preventRequestForgery(except: [
            // daftar route yang mau dikecualikan dari CSRF
            '/logout',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF kedaluwarsa tidak pernah ditampilkan sebagai halaman
        // "419 Page Expired". Sesi yang masih hidup dilanjutkan ke halaman
        // tujuan, sesi yang sudah habis diminta memasukkan PIN lagi.
        // Laravel sudah mengubah TokenMismatchException jadi HttpException 419
        // sebelum callback ini dipanggil, jadi yang dicegat adalah statusnya.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return ExpiredCsrfResponder::respond($request);
        });

        // Kiriman melebihi post_max_size. Tanpa ini kurir cuma melihat error
        // mentah 413; sekarang pesannya jelas dan bisa ditindaklanjuti.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            // Form BAST mengirim banyak dokumen sekaligus; pesannya menunjuk ke kolom dokumen.
            if ($request->is('outbound/basts*')) {
                return back()->withErrors([
                    'dokumen' => 'Total ukuran dokumen yang dikirim melebihi batas server. Simpan sebagian '
                        . 'dokumen dulu, lalu tambahkan sisanya lewat Edit.',
                ]);
            }

            $pesan = 'Foto yang dikirim terlalu besar untuk server. Kurangi jumlah atau '
                . 'ukuran fotonya, lalu coba lagi.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'too_large' => true,
                    'message' => $pesan,
                ], 413);
            }

            return back()->withInput()->withErrors(['photos' => $pesan]);
        });
    })->create();
