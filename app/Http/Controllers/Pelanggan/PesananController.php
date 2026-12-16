<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PesananController extends Controller
{
    public function __construct(private ApiClient $api, private PdfService $pdf) {}

    public function index(): View
    {
        return view('pelanggan.pesanan.index', [
            'pesanan' => $this->api->get('/pelanggan/pesanan')['data'],
        ]);
    }

    public function show(string $id): View
    {
        return view('pelanggan.pesanan.show', [
            'pesanan' => $this->api->get("/pelanggan/pesanan/{$id}")['data'],
        ]);
    }

    public function pdf(string $id): Response
    {
        return $this->pdf->pesanan($this->api->get("/pelanggan/pesanan/{$id}")['data']);
    }

    public function riwayat(Request $request): View
    {
        return view('pelanggan.riwayat', [
            'riwayat' => $this->api->get('/pelanggan/riwayat', $request->only('bulan', 'tahun'))['data'],
        ]);
    }

    public function riwayatPdf(Request $request): Response
    {
        $periode = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|between:2000,2100',
        ]);

        $riwayat = $this->api->get('/pelanggan/riwayat', $periode)['data'];

        return $this->pdf->riwayat(
            $request->session()->get('pengguna'),
            $riwayat,
            (int) $periode['bulan'],
            (int) $periode['tahun'],
        );
    }
}
