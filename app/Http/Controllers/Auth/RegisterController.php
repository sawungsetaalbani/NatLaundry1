<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\ApiRequestException;
use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function form(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $hasil = $this->api->post('/auth/register', $request->only([
                'nama_pengguna', 'no_telpon', 'username', 'alamat', 'password', 'password_confirmation',
            ]));
        } catch (ApiRequestException $e) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors($e->toErrors());
        }

        LoginController::simpanSesi($request, $hasil['data']);

        return redirect()->route('pelanggan.pesanan.index')->with('success', $hasil['message']);
    }
}
