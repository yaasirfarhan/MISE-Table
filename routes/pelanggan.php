<?php

use App\Http\Controllers\KantinController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// [MAGFIRAH · Tugas 2 · M-01] Route halaman pelanggan (solo). Di-require dari routes/web.php.
Route::get('/', [KantinController::class, 'index'])->name('beranda');

// [MAGFIRAH · M-03] Detail menu. whereNumber supaya alamat aneh langsung 404.
Route::get('/menu/{menu}', [MenuController::class, 'show'])->whereNumber('menu')->name('menu.show');

// [MAGFIRAH · M-01/M-04] Keranjang solo. throttle membatasi klik beruntun.
Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
Route::post('/keranjang/tambah', [KeranjangController::class, 'tambah'])
    ->middleware('throttle:60,1')
    ->name('keranjang.tambah');
Route::post('/keranjang/bayar', [KeranjangController::class, 'bayar'])
    ->middleware('throttle:20,1')
    ->name('keranjang.bayar');
// {kunci} = md5 baris keranjang (32 karakter hex)
Route::patch('/keranjang/{kunci}', [KeranjangController::class, 'ubah'])
    ->where('kunci', '[a-f0-9]{32}')->name('keranjang.ubah');
Route::delete('/keranjang/{kunci}', [KeranjangController::class, 'hapus'])
    ->where('kunci', '[a-f0-9]{32}')->name('keranjang.hapus');