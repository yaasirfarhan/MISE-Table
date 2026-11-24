<?php

namespace App\Services\Pembayaran;

use App\Models\Pembayaran;
use App\Models\Pesanan;

// Kontrak untuk semua cara membayar (tunai, QRIS, dan yang mungkin ditambah nanti).
// Kode kasir hanya mengenal interface ini, bukan class tunai atau QRIS secara langsung.
interface MetodePembayaran
{
    // Nilai untuk kolom 'metode' di tabel pembayaran.
    public function metode(): string;

    // Membayar pesanan dan mengembalikan catatan pembayarannya.
    public function bayar(Pesanan $pesanan): Pembayaran;
}