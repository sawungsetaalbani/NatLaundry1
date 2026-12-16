<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;

class PenggunaController extends ResourceController
{
    protected string $endpoint = '/admin/pengguna';
    protected string $view = 'admin.pengguna';
    protected string $route = 'admin.pengguna';
    protected array $fields = ['nama_pengguna', 'username', 'password', 'no_telpon', 'alamat', 'role'];

    protected function filter(Request $request): array
    {
        return $request->only('role');
    }
}
