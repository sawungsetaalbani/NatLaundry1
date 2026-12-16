<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananController extends Controller
{
    private const FIELDS = ['kode_pesanan', 'id_pengguna', 'tgl_pesanan', 'status_pesanan', 'total_harga', 'status_pembayaran'];

    public function __construct(private ApiClient $api) {}

    // view: admin/pesanan.blade.php  -> $pesanan (list)
    public function index(): View
    {
        return view('admin.pesanan', [
            'pesanan' => $this->api->get('/admin/pesanan')['data'],
        ]);
    }

    // view: admin/pesanan-tambah.blade.php  -> $pelanggan (list)
    public function create(): View
    {
        return view('admin.pesanan-tambah', [
            'pelanggan' => $this->daftarPelanggan(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $hasil = $this->api->post('/admin/pesanan', $request->only(self::FIELDS));

        // langsung ke halaman ubah pesanan baru supaya admin bisa menambah detail layanan
        return redirect()->route('admin.pesanan.edit', $hasil['data']['id_pesanan'])
            ->with('success', $hasil['message']);
    }

    // tidak ada halaman detail terpisah, pakai halaman ubah
    public function show(string $id): RedirectResponse
    {
        return redirect()->route('admin.pesanan.edit', $id);
    }

    // view: admin/pesanan-ubah.blade.php  -> $pesanan, $pelanggan (list), $layanan (list)
    public function edit(string $id): View
    {
        return view('admin.pesanan-ubah', [
            'pesanan' => $this->api->get("/admin/pesanan/{$id}")['data'],
            'pelanggan' => $this->daftarPelanggan(),
            'layanan' => $this->api->get('/layanan')['data'],
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        // kode_pesanan tidak bisa diubah setelah dibuat
        $hasil = $this->api->put(
            "/admin/pesanan/{$id}",
            $request->only(array_diff(self::FIELDS, ['kode_pesanan']))
        );

        return redirect()->route('admin.pesanan.edit', $id)->with('success', $hasil['message']);
    }

    public function destroy(string $id): RedirectResponse
    {
        $hasil = $this->api->delete("/admin/pesanan/{$id}");

        return redirect()->route('admin.pesanan.index')->with('success', $hasil['message']);
    }

    private function daftarPelanggan(): array
    {
        return $this->api->get('/admin/pengguna', ['role' => 'pelanggan'])['data'];
    }
}
