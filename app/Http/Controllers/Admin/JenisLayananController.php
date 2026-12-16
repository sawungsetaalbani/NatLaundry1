<?php

namespace App\Http\Controllers\Admin;

class JenisLayananController extends ResourceController
{
    protected string $endpoint = '/admin/jenis-layanan';
    protected string $view = 'admin.jenis-layanan';
    protected string $route = 'admin.jenis-layanan';
    protected array $fields = ['nama_jenis'];
}
