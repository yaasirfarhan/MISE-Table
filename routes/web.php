<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Penjual\KelolaMenuController;

Route::get('/', function () {
    return view('welcome');
});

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