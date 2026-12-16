<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CRUD admin generik: semua data diambil / disimpan lewat API backend.
 * Validasi sepenuhnya dilakukan backend; kalau gagal (422) handler global
 * mengembalikan pengguna ke form beserta pesan errornya.
 *
 * Subclass cukup mengisi $endpoint, $view, $route dan $fields.
 */
abstract class ResourceController extends Controller
{
    /** Path API backend, contoh '/admin/pengguna' */
    protected string $endpoint;

    /**
     * Nama view daftar, contoh 'admin.pengguna' (admin/pengguna.blade.php).
     * View form otomatis memakai akhiran '-form' (admin/pengguna-form.blade.php).
     */
    protected string $view;

    /** Prefix nama route, contoh 'admin.pengguna' */
    protected string $route;

    /** Kolom form yang boleh diteruskan ke backend */
    protected array $fields = [];

    public function __construct(protected ApiClient $api) {}

    public function index(Request $request): View
    {
        return view($this->view, [
            'items' => $this->api->get($this->endpoint, $this->filter($request))['data'],
        ] + $this->dataTambahan());
    }

    public function create(): View
    {
        return view("{$this->view}-form", ['item' => null] + $this->dataTambahan());
    }

    public function store(Request $request): RedirectResponse
    {
        $hasil = $this->api->post($this->endpoint, $request->only($this->fields));

        return redirect()->route("{$this->route}.index")->with('success', $hasil['message']);
    }

    public function edit(string $id): View
    {
        return view("{$this->view}-form", [
            'item' => $this->api->get("{$this->endpoint}/{$id}")['data'],
        ] + $this->dataTambahan());
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $hasil = $this->api->put("{$this->endpoint}/{$id}", $request->only($this->fields));

        return redirect()->route("{$this->route}.index")->with('success', $hasil['message']);
    }

    public function destroy(string $id): RedirectResponse
    {
        $hasil = $this->api->delete("{$this->endpoint}/{$id}");

        return redirect()->route("{$this->route}.index")->with('success', $hasil['message']);
    }

    /** Query string yang diteruskan ke backend saat index. */
    protected function filter(Request $request): array
    {
        return [];
    }

    /** Data pendukung untuk view (misal daftar pilihan dropdown). */
    protected function dataTambahan(): array
    {
        return [];
    }
}
