<?php

namespace App\Services\Checkout;

use RuntimeException;

// [MAGFIRAH · Tugas 2 · M-04] Dilempar saat checkout ditolak (stok berubah, lapak tutup, dan sebagainya).
// Membawa daftar pesan yang bisa langsung ditampilkan ke pelanggan.
class CheckoutGagal extends RuntimeException
{
    /** @param string[] $pesan */
    public function __construct(public readonly array $pesan)
    {
        parent::__construct(implode(' ', $pesan));
    }
}