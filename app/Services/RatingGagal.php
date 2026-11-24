<?php

namespace App\Services;

use RuntimeException;

// [MAGFIRAH · Tugas 2 · M-09] Dilempar saat rating ditolak (item belum selesai, sudah dinilai, dan sebagainya).
// Pesannya langsung boleh ditampilkan ke pelanggan.
class RatingGagal extends RuntimeException
{
}