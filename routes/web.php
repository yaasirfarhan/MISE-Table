<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LapakController;
use App\Http\Controllers\Penjual\KelolaMenuController;
use App\Http\Controllers\Penjual\KasirController;
use App\Http\Controllers\Penjual\PesananMasukController;
use App\Http\Controllers\Penjual\PindaiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PengaturanKantinController;
use App\Http\Controllers\Penjual\RekapController;
use App\Http\Controllers\Penjual\StrukController;
use Illuminate\Support\Facades\Route;
require __DIR__ . '/pelanggan.php';

// === H-01 Masuk portal staf (tanpa register, PRD §4) ===
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:20,1');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Menu akun staf (Tugas 1): ganti kata sandi untuk penjual dan pengelola.
Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', \App\Http\Controllers\NotifikasiController::class)->middleware('throttle:30,1')->name('notifikasi');
    Route::get('/akun/kata-sandi', [AkunController::class, 'formKataSandi'])->name('akun.sandi');
    Route::put('/akun/kata-sandi', [AkunController::class, 'ubahKataSandi'])->middleware('throttle:10,1')->name('akun.sandi.ubah');
});

// === PENJUAL (Fahry) ===
Route::prefix('penjual')->name('penjual.')->middleware(['auth', 'peran:penjual'])->group(function () {
    Route::get('/menu', [KelolaMenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/tambah', [KelolaMenuController::class, 'create'])->name('menu.create');
    Route::post('/menu', [KelolaMenuController::class, 'store'])->name('menu.store');
    Route::get('/menu/{menu}/ubah', [KelolaMenuController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{menu}', [KelolaMenuController::class, 'update'])->name('menu.update');
    Route::post('/menu/{menu}/habis', [KelolaMenuController::class, 'tandaiHabis'])->name('menu.habis');
    Route::post('/menu/{menu}/ketersediaan', [KelolaMenuController::class, 'ubahKetersediaan'])->name('menu.ketersediaan');
    Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
    Route::post('/kasir', [KasirController::class, 'store'])->name('kasir.store');
    Route::get('/kasir/qris/{pembayaran}', [KasirController::class, 'qris'])->name('kasir.qris');
    Route::post('/kasir/qris/{pembayaran}/cek', [KasirController::class, 'cekQris'])->name('kasir.qris.cek');

    // P-01 Pesanan masuk
    Route::get('/pesanan', [PesananMasukController::class, 'index'])->name('pesanan.index');
    Route::post('/pesanan/{bagian}/majukan', [PesananMasukController::class, 'majukan'])->name('pesanan.majukan');
    Route::post('/pesanan/{bagian}/batal', [PesananMasukController::class, 'batal'])->name('pesanan.batal');

    // P-02 Pindai QR kode ambil
    Route::get('/pindai', [PindaiController::class, 'index'])->name('pindai.index');
    Route::post('/pindai/{bagian}/serahkan', [PindaiController::class, 'serahkan'])->name('pindai.serahkan');
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
    Route::get('/rekap/unduh', [RekapController::class, 'unduh'])->name('rekap.unduh');
    Route::get('/struk/{pesananLapak}', [StrukController::class, 'tampil'])->whereNumber('pesananLapak')->name('struk');
    Route::post('/struk/{pesananLapak}/email', [StrukController::class, 'kirim'])->whereNumber('pesananLapak')->middleware('throttle:10,1')->name('struk.email');
});

// === PENGELOLA (Tugas 1) ===
Route::prefix('pengelola')->name('pengelola.')->middleware(['auth', 'peran:pengelola'])->group(function () {
    // A-01 Kelola lapak → /pengelola/lapak, nama pengelola.lapak.*
    Route::controller(LapakController::class)->prefix('lapak')->name('lapak.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('unduh', 'unduh')->name('unduh');
        Route::post('/', 'store')->name('store');
        Route::put('{lapak}', 'update')->name('update');
        Route::patch('{lapak}/status', 'ubahStatus')->name('status');
        Route::post('{lapak}/reset-sandi', 'resetSandi')->middleware('throttle:10,1')->name('reset-sandi');
    });
    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::get('laporan/unduh', [LaporanController::class, 'unduh'])->name('laporan.unduh');
    Route::get('pengaturan', [PengaturanKantinController::class, 'edit'])->name('pengaturan');
    Route::put('pengaturan', [PengaturanKantinController::class, 'update'])->name('pengaturan.update');
});
