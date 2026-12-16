<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    private const FILTER = ['tanggal_mulai', 'tanggal_akhir', 'status_pembayaran'];

    public function __construct(private ApiClient $api, private PdfService $pdf) {}

    public function index(Request $request): View
    {
        $hasil = $this->api->get('/admin/laporan', $request->only([...self::FILTER, 'page', 'per_page']));

        return view('admin.laporan', [
            'pesanan' => $hasil['data'],
            'meta' => $hasil['meta'],
            'ringkasan' => $hasil['ringkasan'],
            'filter' => $hasil['filter'],
        ]);
    }

    public function pdf(Request $request): Response
    {
        $hasil = $this->api->get('/admin/laporan/semua', $request->only(self::FILTER));

        return $this->pdf->laporan($hasil['data'], $hasil['filter'], $hasil['ringkasan']);
    }
}
