<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend tidak punya tabel pengguna. "Login" berarti ada token backend di session.
 * Pemakaian: ->middleware('api.auth:admin') atau 'api.auth:pelanggan'
 */
class ApiAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->session()->has('api_token')) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401)
                : redirect()->guest(route('login'));
        }

        if ($roles && ! in_array($request->session()->get('pengguna.role'), $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
