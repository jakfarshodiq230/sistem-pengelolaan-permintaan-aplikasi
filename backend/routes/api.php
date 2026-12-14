<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\PermintaanApiController;
use Illuminate\Support\Facades\Route;

// Endpoint Publik
Route::post('/login', [AuthApiController::class, 'login'])->name('api.login');

// Endpoint Pratinjau Lampiran Bertanda Tangan Kriptografis Sementara (HMAC APP_KEY, kedaluwarsa otomatis)
Route::middleware('signed:relative')->group(function () {
    Route::get('/lampiran-signed/{permintaan}/{lampiran}', [PermintaanApiController::class, 'streamSignedLampiran'])
        ->whereNumber(['permintaan', 'lampiran'])
        ->name('api.lampiran.signed');
    Route::get('/lampiran-viewer/{permintaan}/{lampiran}', [PermintaanApiController::class, 'viewSignedPdfHtml'])
        ->whereNumber(['permintaan', 'lampiran'])
        ->name('api.lampiran.viewer');
});

// Endpoint Terproteksi Bearer Token (Laravel Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Endpoint Wajib Bagian 4.1
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthApiController::class, 'me'])->name('api.me');
    Route::get('/permintaan', [PermintaanApiController::class, 'index'])->name('api.permintaan.index');
    Route::get('/permintaan/{id}', [PermintaanApiController::class, 'show'])
        ->whereNumber('id')
        ->name('api.permintaan.show');

    // Endpoint Nilai Tambah (Bagian 4.1)
    Route::get('/dashboard', [PermintaanApiController::class, 'dashboard'])->name('api.dashboard');
    Route::post('/permintaan', [PermintaanApiController::class, 'store'])->name('api.permintaan.store');
    Route::match(['post', 'patch'], '/permintaan/{id}/status', [PermintaanApiController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('api.permintaan.status');
    Route::post('/permintaan/{id}/progres', [PermintaanApiController::class, 'addProgres'])
        ->whereNumber('id')
        ->name('api.permintaan.progres');
    Route::post('/permintaan/{id}/tahapan', [PermintaanApiController::class, 'storeTahapan'])
        ->whereNumber('id')
        ->name('api.permintaan.tahapan.store');
    Route::match(['post', 'patch'], '/permintaan/{id}/tahapan/{tahapanId}', [PermintaanApiController::class, 'updateTahapanStatus'])
        ->whereNumber(['id', 'tahapanId'])
        ->name('api.permintaan.tahapan.status');
    Route::get('/developers', [PermintaanApiController::class, 'developers'])
        ->middleware('role:admin')
        ->name('api.developers');
});
