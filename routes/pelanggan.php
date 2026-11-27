<?php

use App\Http\Controllers\KantinController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\Pelanggan\GrupController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\StatusPesananController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

// [MAGFIRAH · M-08] Pembatas laju halaman status (PRD 10.1: cegah menebak token).
// Dihitung per IP, bukan per token, karena penebak mencoba banyak token berbeda.
RateLimiter::for('status-pesanan', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
// Polling sah: 12 kali/menit per tab. Dibatasi per IP+token, plus batas besar per IP
// (kantin dengan satu WiFi punya banyak pelanggan yang berbagi IP).
RateLimiter::for('status-pesanan-polling', fn (Request $r) => [
    Limit::perMinute(30)->by($r->ip().'|'.$r->route('token')),
    Limit::perMinute(600)->by($r->ip()),
]);

// [MAGFIRAH · M-08] Status & pengambilan. Token 64 karakter huruf/angka; selain itu 404.
Route::get('/pesanan/{token}', [StatusPesananController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:status-pesanan')
    ->name('pesanan.show');
Route::get('/pesanan/{token}/status', [StatusPesananController::class, 'status'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:status-pesanan-polling')
    ->name('pesanan.status');

// [MAGFIRAH · M-09] Rating menu. Dibuka lewat token pesanan yang sama dengan M-08.
// Route bernama rating.show membuat tombol "Beri rating" di halaman status otomatis muncul.
Route::get('/pesanan/{token}/rating', [RatingController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:status-pesanan')
    ->name('rating.show');
Route::post('/pesanan/{token}/rating', [RatingController::class, 'simpan'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:20,1')
    ->name('rating.simpan');

// [DANI · Tugas 3 · M-02 Buat grup dan M-06 Gabung grup]
// Pembatas laju per IP. Route gabung grup memakai satu ember bersama (GET cari kode dan POST gabung):
// penebak kode mencoba banyak kode, jadi yang dibatasi adalah jumlah percobaan dari satu IP.
// Angkanya longgar karena banyak pelanggan kantin berbagi satu WiFi.
RateLimiter::for('gabung-grup', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
RateLimiter::for('buat-grup', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));

// Kode undangan: 6 karakter tanpa I, O, 0, 1 (KodeGenerator::ALFABET).
Route::get('/grup/buat', [GrupController::class, 'formBuat'])->name('grup.buat');
Route::post('/grup', [GrupController::class, 'simpan'])
    ->middleware('throttle:buat-grup')->name('grup.simpan');
Route::get('/grup/{kode}/undangan', [GrupController::class, 'undangan'])
    ->where('kode', '[A-HJ-NP-Z2-9]{6}')->name('grup.undangan');
// M-05 (sementara, diganti saat M-05 dibuat)
Route::get('/grup/{kode}', [GrupController::class, 'keranjang'])
    ->where('kode', '[A-HJ-NP-Z2-9]{6}')->name('grup.keranjang');

Route::get('/gabung', [GrupController::class, 'formGabung'])
    ->middleware('throttle:gabung-grup')->name('grup.gabung');
Route::get('/gabung/{kode}', [GrupController::class, 'formGabung'])
    ->middleware('throttle:gabung-grup')->name('grup.gabung.kode');
Route::post('/gabung/{kode}', [GrupController::class, 'gabung'])
    ->middleware('throttle:gabung-grup')->name('grup.gabung.simpan');
