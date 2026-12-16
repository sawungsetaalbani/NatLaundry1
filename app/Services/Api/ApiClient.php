<?php

namespace App\Services\Api;

use App\Exceptions\ApiRequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Satu-satunya pintu frontend ke backend. Controller tidak pernah menyentuh
 * database atau model; semua data datang lewat class ini.
 *
 * Mengembalikan array hasil JSON backend: ['success'=>..,'message'=>..,'data'=>..]
 * Melempar ApiRequestException kalau backend membalas error.
 */
class ApiClient
{
    public function get(string $path, array $query = []): array
    {
        return $this->kirim(fn (PendingRequest $http) => $http->get($path, $this->bersihkan($query)));
    }

    public function post(string $path, array $data = []): array
    {
        return $this->kirim(fn (PendingRequest $http) => $http->post($path, $this->bersihkan($data)));
    }

    public function put(string $path, array $data = []): array
    {
        return $this->kirim(fn (PendingRequest $http) => $http->put($path, $this->bersihkan($data)));
    }

    public function delete(string $path): array
    {
        return $this->kirim(fn (PendingRequest $http) => $http->delete($path));
    }

    private function http(): PendingRequest
{
    $http = Http::baseUrl(rtrim(config('backend.url'), '/'))
        ->acceptJson()
        ->asJson()
        ->timeout(config('backend.timeout'));

    // token dari session (jalur controller), atau cookie admin_token yang disetel halaman login
    $token = session('api_token') ?: request()->cookie('admin_token');

    if ($token) {
        $http = $http->withToken($token);
    }

    return $http;
}

    private function kirim(callable $permintaan): array
    {
        try {
            $respon = $permintaan($this->http());
        } catch (ConnectionException) {
            throw new ApiRequestException('Server backend tidak dapat dihubungi. Coba lagi beberapa saat.', 503);
        }

        return $this->tangani($respon);
    }

    private function tangani(Response $respon): array
    {
        if ($respon->successful()) {
            return $respon->json() ?? [];
        }

        throw new ApiRequestException(
            $respon->json('message') ?: 'Terjadi kesalahan pada server.',
            $respon->status(),
            $respon->json('errors') ?? [],
        );
    }

    // Input kosong dari form (null / '') tidak dikirim, supaya aturan "sometimes" di backend bekerja
    private function bersihkan(array $data): array
    {
        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }
}
