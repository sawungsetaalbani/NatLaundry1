<?php

use App\Exceptions\ApiRequestException;
use App\Http\Middleware\ApiAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.auth' => ApiAuthenticated::class,
        ]);

        $middleware->encryptCookies(except: ['admin_token']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         | Semua error dari backend ditangani di sini, jadi controller cukup
         | memanggil ApiClient tanpa try/catch.
         */
        $exceptions->render(function (ApiRequestException $e, Request $request) {
            // permintaan AJAX (grafik dashboard dll) -> balas JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors,
                ], $e->status);
            }

            // token ditolak backend -> paksa login ulang
            if ($e->status === 401) {
                $request->session()->forget(['api_token', 'pengguna']);

                return redirect()->route('login')->with('error', 'Sesi berakhir, silakan login kembali.');
            }

            // validasi gagal -> kembali ke form dengan pesan per kolom
            if ($e->status === 422) {
                return back()->withErrors($e->toErrors())->withInput();
            }

            // aksi tulis (simpan/hapus) gagal -> kembali dengan pesan
            if (! $request->isMethodSafe()) {
                return back()->with('error', $e->getMessage());
            }

            // halaman (GET) gagal dimuat -> halaman error
            return response()->view('errors.api', [
                'status' => $e->status,
                'message' => $e->getMessage(),
            ], $e->status >= 400 && $e->status < 600 ? $e->status : 500);
        });
    })->create();
