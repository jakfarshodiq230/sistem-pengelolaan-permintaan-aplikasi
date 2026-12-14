<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PerangkatDaerahController;
use App\Http\Controllers\Web\PermintaanController;
use App\Http\Controllers\Web\PermintaanTahapanController;
use App\Http\Controllers\Web\TemplateTahapanController;
use App\Http\Controllers\Web\UserMasterController;
use App\Http\Controllers\Web\HistoryController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/unduh-apk', [DashboardController::class, 'downloadApk'])->name('apk.download');

    // Modul Permintaan Aplikasi (RBAC ditegakkan via PermintaanPolicy)
    Route::get('/permintaan/data', [PermintaanController::class, 'data'])->name('permintaan.data');
    Route::get('/permintaan', [PermintaanController::class, 'index'])->name('permintaan.index');
    Route::get('/permintaan/buat', [PermintaanController::class, 'create'])
        ->middleware('role:operator')
        ->name('permintaan.create');
    Route::post('/permintaan', [PermintaanController::class, 'store'])
        ->middleware('role:operator')
        ->name('permintaan.store');
    Route::get('/permintaan/{permintaan}', [PermintaanController::class, 'show'])
        ->whereNumber('permintaan')
        ->name('permintaan.show');
    Route::get('/permintaan/{permintaan}/ubah', [PermintaanController::class, 'edit'])
        ->whereNumber('permintaan')
        ->middleware('role:operator')
        ->name('permintaan.edit');
    Route::put('/permintaan/{permintaan}', [PermintaanController::class, 'update'])
        ->whereNumber('permintaan')
        ->middleware('role:operator')
        ->name('permintaan.update');
    Route::delete('/permintaan/{permintaan}', [PermintaanController::class, 'destroy'])
        ->whereNumber('permintaan')
        ->middleware('role:operator')
        ->name('permintaan.destroy');

    // Aksi Perubahan Status & Progres (mendukung Fetch API JSON maupun Form POST)
    Route::post('/permintaan/{permintaan}/status', [PermintaanController::class, 'updateStatus'])
        ->whereNumber('permintaan')
        ->name('permintaan.status');
    Route::post('/permintaan/{permintaan}/progres', [PermintaanController::class, 'addProgres'])
        ->whereNumber('permintaan')
        ->name('permintaan.progres');

    // Tahapan Kerja, Sub-Step Penjadwalan & Bukti Penyelesaian
    Route::post('/permintaan/{permintaan}/tahapan', [PermintaanTahapanController::class, 'store'])
        ->whereNumber('permintaan')
        ->name('permintaan.tahapan.store');
    Route::put('/permintaan/{permintaan}/tahapan/{tahapan}', [PermintaanTahapanController::class, 'updateSchedule'])
        ->whereNumber(['permintaan', 'tahapan'])
        ->name('permintaan.tahapan.update');
    Route::post('/permintaan/{permintaan}/tahapan/{tahapan}/status', [PermintaanTahapanController::class, 'updateStatus'])
        ->whereNumber(['permintaan', 'tahapan'])
        ->name('permintaan.tahapan.status');
    Route::delete('/permintaan/{permintaan}/tahapan/{tahapan}', [PermintaanTahapanController::class, 'destroy'])
        ->whereNumber(['permintaan', 'tahapan'])
        ->name('permintaan.tahapan.destroy');

    // Pratinjau (Inline PDF/Gambar) & Unduh Lampiran Terproteksi Policy (tidak di folder public)
    Route::get('/permintaan/{permintaan}/lampiran/{lampiran}/preview', [PermintaanController::class, 'previewLampiran'])
        ->whereNumber('permintaan')
        ->whereNumber('lampiran')
        ->name('permintaan.lampiran.preview');
    Route::get('/permintaan/{permintaan}/lampiran/{lampiran}', [PermintaanController::class, 'downloadLampiran'])
        ->whereNumber('permintaan')
        ->whereNumber('lampiran')
        ->name('permintaan.lampiran');

    // Data Master Khusus Admin Diskominfo (Bagian 3.1 & 3.4)
    Route::middleware('role:admin')->prefix('master')->name('master.')->group(function () {
        Route::get('/perangkat-daerah', [PerangkatDaerahController::class, 'index'])->name('perangkat-daerah.index');
        Route::post('/perangkat-daerah', [PerangkatDaerahController::class, 'store'])->name('perangkat-daerah.store');
        Route::put('/perangkat-daerah/{perangkatDaerah}', [PerangkatDaerahController::class, 'update'])->name('perangkat-daerah.update');
        Route::delete('/perangkat-daerah/{perangkatDaerah}', [PerangkatDaerahController::class, 'destroy'])->name('perangkat-daerah.destroy');

        Route::get('/pengguna', [UserMasterController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserMasterController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserMasterController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserMasterController::class, 'destroy'])->name('users.destroy');

        Route::get('/template-tahapan', [TemplateTahapanController::class, 'index'])->name('template-tahapan.index');
        Route::post('/template-tahapan', [TemplateTahapanController::class, 'store'])->name('template-tahapan.store');
        Route::put('/template-tahapan/{templateTahapan}', [TemplateTahapanController::class, 'update'])->name('template-tahapan.update');
        Route::delete('/template-tahapan/{templateTahapan}', [TemplateTahapanController::class, 'destroy'])->name('template-tahapan.destroy');
    });

    // History Permintaan Selesai
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/history/data', [HistoryController::class, 'data'])->name('history.data');
    Route::get('/history/{permintaan}/timeline', [HistoryController::class, 'timeline'])
        ->whereNumber('permintaan')
        ->name('history.timeline');
});
