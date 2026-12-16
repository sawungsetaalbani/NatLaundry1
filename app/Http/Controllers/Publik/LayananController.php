<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function __construct(private ApiClient $api) {}

    public function index(): View
    {
        return view('beranda', [
            'jenisLayanan' => $this->api->get('/jenis-layanan')['data'],
        ]);
    }
}
