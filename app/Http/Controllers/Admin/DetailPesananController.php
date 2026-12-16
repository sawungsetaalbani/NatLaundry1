<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Tambah / ubah / hapus baris layanan di dalam satu pesanan. Total harga dihitung backend. */
class DetailPesananController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function store(Request $request): RedirectResponse
    {
        $hasil = $this->api->post('/admin/detail-pesanan', $request->only('id_pesanan', 'id_layanan', 'kuantitas'));

        return redirect()->route('admin.pesanan.edit', $hasil['data']['id_pesanan'])
            ->with('success', $hasil['message']);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $hasil = $this->api->put("/admin/detail-pesanan/{$id}", $request->only('id_layanan', 'kuantitas'));

        return redirect()->route('admin.pesanan.edit', $hasil['data']['id_pesanan'])
            ->with('success', $hasil['message']);
    }

    public function destroy(string $id): RedirectResponse
    {
        $hasil = $this->api->delete("/admin/detail-pesanan/{$id}");

        return back()->with('success', $hasil['message']);
    }
}
