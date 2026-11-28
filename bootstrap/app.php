<?php

use App\Http\Middleware\cekrole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // [file route => [middleware, prefix, nama]]. File yang belum dibuat dilewati.
            $grup = [
                'pelanggan' => [['web'], '', ''],
                'penjual'   => [['web', 'auth', 'peran:penjual'], 'penjual', 'penjual.'],
                'pengelola' => [['web', 'auth', 'peran:pengelola'], 'pengelola', 'pengelola.'],
            ];

            foreach ($grup as $file => [$middleware, $prefix, $nama]) {
                $path = base_path("routes/{$file}.php");

                if (is_file($path)) {
                    Route::middleware($middleware)
                        ->prefix($prefix)
                        ->name($nama)
                        ->group($path);
                }
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['peran' => cekrole::class]);

        // Webhook Midtrans dipanggil server Midtrans (tanpa token CSRF). Keamanannya lewat signature_key.
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);

        // Tamu yang membuka halaman staf → halaman masuk
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Staf yang sudah login lalu membuka /masuk → beranda sesuai perannya
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->beranda());

        // Hanya jika demo lewat ngrok/proxy HTTPS (agar IP asli, https, dan cookie aman terbaca).
        // Nyalakan dengan TRUST_PROXIES=true di .env. Jangan aktifkan jika server diakses langsung:
        // IP bisa dipalsukan dan throttle sia-sia.
        if (env('TRUST_PROXIES', false)) {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
