<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// [SEMENTARA — milik Tugas 1, ditulis Magfirah supaya M-04 bisa diuji]
// Tugas 1 (Prompt 4) membuat versi lengkap: kode undangan, nomor antrean, dan sebagainya.
// Saat Tugas 1 sudah push, pakai versi mereka dan hapus file ini. Yang dipakai CheckoutSolo:
// kodeAmbilUnik(), token(), nomorTransaksi().
class KodeGenerator
{
    // Tanpa huruf O, I dan angka 0, 1 (PRD 8.3) agar tidak tertukar saat dibaca.
    public const ALFABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function kode(int $panjang = 6): string
    {
        $hasil = '';
        $maks = strlen(self::ALFABET) - 1;
        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= self::ALFABET[random_int(0, $maks)];
        }

        return $hasil;
    }

    // Kode ambil 6 karakter, unik di seluruh pesanan_lapak.
    public static function kodeAmbilUnik(): string
    {
        do {
            $kode = self::kode(6);
        } while (DB::table('pesanan_lapak')->where('kode_ambil', $kode)->exists());

        return $kode;
    }

    // Token akses 64 karakter untuk tautan pesanan pelanggan (PRD 10.1).
    public static function token(): string
    {
        return Str::random(64);
    }

    // Format MT-YYYYMMDD-0001 (PRD 8.11). Bila dua transaksi bertabrakan, kolom unik
    // menolak yang kedua dan pemanggil mengulang.
    public static function nomorTransaksi(?CarbonInterface $tanggal = null): string
    {
        $awalan = 'MT-'.($tanggal ?? now())->format('Ymd').'-';
        $terakhir = DB::table('pesanan')->where('nomor_transaksi', 'like', $awalan.'%')->max('nomor_transaksi');
        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}