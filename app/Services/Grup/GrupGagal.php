<?php

namespace App\Services\Grup;

use RuntimeException;

// [DANI · Tugas 3 · M-06] Dilempar saat kode grup tidak bisa dipakai bergabung.
// $jenis menentukan tampilan di M-06 (PRD 9 dan 18: kode salah, grup ditutup, dan grup penuh
// harus tampil berbeda dari "grup ditemukan").
class GrupGagal extends RuntimeException
{
    public const SALAH    = 'salah';
    public const TERTUTUP = 'tertutup';
    public const PENUH    = 'penuh';

    public function __construct(public readonly string $jenis, string $pesan)
    {
        parent::__construct($pesan);
    }
}
