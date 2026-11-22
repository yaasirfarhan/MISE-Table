<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Penjual\KelolaMenuController;

// === PENJUAL (Fahry) ===
Route::prefix('penjual')->name('penjual.')->group(function () {
    Route::get('/menu', [KelolaMenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [KelolaMenuController::class, 'store'])->name('menu.store');
    Route::get('/menu/{menu}/ubah', [KelolaMenuController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{menu}', [KelolaMenuController::class, 'update'])->name('menu.update');
    Route::post('/menu/{menu}/habis', [KelolaMenuController::class, 'tandaiHabis'])->name('menu.habis');
    Route::post('/menu/{menu}/ketersediaan', [KelolaMenuController::class, 'ubahKetersediaan'])->name('menu.ketersediaan');
    Route::get('/menu/tambah', [KelolaMenuController::class, 'create'])->name('menu.create');
});

<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// H-01 Masuk portal staf. Tanpa register (PRD §4).
// Hanya untuk tamu: staf yang sudah login diarahkan ke beranda perannya (lihat bootstrap/app.php).
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:20,1');   // pagar kasar per IP; batas per email+IP ada di controller
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/register', [AuthController::class, 'buatakun']);

Route::post('/register', [AuthController::class, 'register'])
    ->name('register');