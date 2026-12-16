<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\ApiRequestException;
use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function form(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('api_token')) {
            return $this->kePortal($request->session()->get('pengguna.role'));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        try {
            $hasil = $this->api->post('/auth/login', $request->only('username', 'password'));
        } catch (ApiRequestException $e) {
            // login salah (401) / validasi (422) / backend mati: tampilkan di form, bukan redirect ke login lagi
            return back()->withInput($request->only('username'))->withErrors($e->toErrors());
        }

        return $this->mulaiSesi($request, $hasil['data']);
    }

    public function logout(Request $request): RedirectResponse
    {
        try {
            $this->api->post('/auth/logout');
        } catch (ApiRequestException) {
            // token sudah tidak valid di backend: tetap lanjut hapus sesi lokal
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda sudah keluar.');
    }

    /** Dipakai juga oleh RegisterController. */
    public static function simpanSesi(Request $request, array $data): void
    {
        $request->session()->regenerate();
        $request->session()->put([
            'api_token' => $data['token'],
            'pengguna' => $data['pengguna'],
        ]);
    }

    private function mulaiSesi(Request $request, array $data): RedirectResponse
    {
        self::simpanSesi($request, $data);

        return $this->kePortal($data['pengguna']['role']);
    }

    private function kePortal(?string $role): RedirectResponse
    {
        return $role === 'admin'
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('pelanggan.pesanan.index'));
    }
}
