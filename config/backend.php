<?php

return [
    /*
    | Alamat API backend (project Laravel "backend"). Isi lewat .env:
    | BACKEND_API_URL=http://localhost:8000/api
    */
    'url' => env('BACKEND_API_URL', 'http://localhost:8000/api'),

    // detik
    'timeout' => (int) env('BACKEND_API_TIMEOUT', 15),
];
