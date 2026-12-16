<?php

namespace App\Http\Controllers\Publik;

use App\Exceptions\ApiRequestException;
use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CekPesananController extends Controller
{
    public function __construct(private ApiClient $api, private PdfService $pdf) {}

    // form cek kode ada di beranda
    public function form(): RedirectResponse
    {
        return redirect()->route('beranda');
    }

    public function cari(Request $request): RedirectResponse
    {
        $kode = $request->validate(['kode' => 'required|string|size:8'], [
            'kode.required' => 'Kode pesanan wajib diisi.',
            'kode.size' => 'Kode pesanan harus 8 karakter.',
        ])['kode'];

        return redirect()->route('publik.pesanan.show', strtoupper($kode));
    }

    // view: pesanan.blade.php  -> $pesanan
    public function show(string $kode): View|RedirectResponse
    {
        try {
            $pesanan = $this->api->get($this->path($kode))['data'];
        } catch (ApiRequestException $e) {
            return $this->kodeTidakDitemukan($e);
        }

        return view('pesanan', compact('pesanan'));
    }

    public function pdf(string $kode): Response|RedirectResponse
    {
        try {
            $pesanan = $this->api->get($this->path($kode))['data'];
        } catch (ApiRequestException $e) {
            return $this->kodeTidakDitemukan($e);
        }

        return $this->pdf->pesanan($pesanan);
    }

    // view: riwayat.blade.php  -> $kode, $pelanggan, $riwayat
    public function riwayat(Request $request, string $kode): View|RedirectResponse
    {
        try {
            $hasil = $this->api->get($this->path($kode) . '/riwayat', $request->only('bulan', 'tahun'));
        } catch (ApiRequestException $e) {
            return $this->kodeTidakDitemukan($e);
        }

        return view('riwayat', [
            'kode' => strtoupper($kode),
            'pelanggan' => $hasil['pelanggan'],
            'riwayat' => $hasil['data'],
        ]);
    }

    public function riwayatPdf(Request $request, string $kode): Response|RedirectResponse
    {
        $periode = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|between:2000,2100',
        ]);

        try {
            $hasil = $this->api->get($this->path($kode) . '/riwayat', $periode);
        } catch (ApiRequestException $e) {
            return $this->kodeTidakDitemukan($e);
        }

        return $this->pdf->riwayat($hasil['pelanggan'], $hasil['data'], (int) $periode['bulan'], (int) $periode['tahun']);
    }

    private function path(string $kode): string
    {
        return '/pesanan/kode/' . rawurlencode(strtoupper($kode));
    }
    
    private function kodeTidakDitemukan(ApiRequestException $e): RedirectResponse
    {
        if ($e->status !== 404) {
            throw $e;
        }

        return redirect()->route('beranda')->withErrors(['kode' => $e->getMessage()]);
    }
}
