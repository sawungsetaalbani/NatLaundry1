<?php

use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::view('/', 'beranda')->name('beranda');
Route::view('/layanan', 'layanan');
Route::view('/pesanan', 'pesanan');
Route::view('/riwayat', 'riwayat');

// ---------- Auth ----------
Route::view('/login', 'auth.login')->name('login');

// ---------- Admin ----------
Route::prefix('admin')->group(function () {
    Route::view('/', 'admin.dashboard');

    Route::view('/pesanan', 'admin.pesanan');
    Route::view('/pesanan/tambah', 'admin.pesanan-tambah');
    Route::view('/pesanan/{id}/ubah', 'admin.pesanan-ubah');

    Route::view('/pengguna', 'admin.pengguna');
    Route::view('/pengguna/tambah', 'admin.pengguna-form');
    Route::view('/pengguna/{id}/ubah', 'admin.pengguna-form');

    Route::view('/layanan', 'admin.layanan');
    Route::view('/layanan/tambah', 'admin.layanan-form');
    Route::view('/layanan/{id}/ubah', 'admin.layanan-form');

    Route::view('/jenis-layanan', 'admin.jenis-layanan');
    Route::view('/laporan', 'admin.laporan');
});
