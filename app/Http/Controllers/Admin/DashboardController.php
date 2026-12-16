<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(Request $request): View
    {
        return view('admin.dashboard', [
            'ringkasan' => $this->api->get('/admin/dashboard', $request->only('year', 'month'))['data'],
        ]);
    }

    // Endpoint JSON di bawah dipakai JavaScript halaman dashboard (satu origin, jadi tanpa CORS)

    public function grafikPenjualan(Request $request): JsonResponse
    {
        return response()->json($this->api->get('/admin/dashboard/grafik-penjualan', $request->query()));
    }

    public function grafikPelanggan(Request $request): JsonResponse
    {
        return response()->json($this->api->get('/admin/dashboard/grafik-pelanggan-baru', $request->query()));
    }

    public function pesananDiproses(Request $request): JsonResponse
    {
        return response()->json($this->api->get('/admin/dashboard/pesanan-diproses', $request->only('page')));
    }
}
