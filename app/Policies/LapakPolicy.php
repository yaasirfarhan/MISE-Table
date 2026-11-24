<?php

namespace App\Policies;

use App\Models\Lapak;
use App\Models\User;

class LapakPolicy
{
    /** Kelola semua lapak (A-01): hanya pengelola. */
    public function kelola(User $user): bool
    {
        return $user->adalahPengelola();
    }

    /** Lihat/ubah data satu lapak: pengelola, atau penjual pemilik lapak itu (selain itu 403). */
    public function lihat(User $user, Lapak $lapak): bool
    {
        return $user->adalahPengelola() || $lapak->penjual_id === $user->id;
    }
}