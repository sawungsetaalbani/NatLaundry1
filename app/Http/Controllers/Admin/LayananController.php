<?php

namespace App\Http\Controllers\Admin;

class LayananController extends ResourceController
{
    protected string $endpoint = '/admin/layanan';
    protected string $view = 'admin.layanan';
    protected string $route = 'admin.layanan';
    protected array $fields = ['id_jenis', 'nama_layanan', 'tipe', 'satuan', 'harga'];

    // dropdown jenis layanan di form
    protected function dataTambahan(): array
    {
        return ['jenisLayanan' => $this->api->get('/jenis-layanan')['data']];
    }
}
