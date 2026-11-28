<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// [Tugas 1] Satu tempat untuk semua kode di aplikasi (PRD 11): nomor transaksi, nomor antrean,
// kode undangan grup, kode ambil, dan token akses. Awalnya ditulis Magfirah untuk M-04,
// lalu ditetapkan sebagai versi akhir Tugas 1.
// Semua method static: kelas ini tidak menyimpan data (tidak punya state), jadi tidak perlu
// dibuat objeknya dulu. Dipakai oleh Checkout, CheckoutSolo, GrupService, dan KasirService.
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
        // lockForUpdate: bila dipanggil di dalam DB::transaction, transaksi lain menunggu dulu
        // sehingga dua pesanan tidak mendapat nomor yang sama.
        $terakhir = DB::table('pesanan')->where('nomor_transaksi', 'like', $awalan.'%')
            ->lockForUpdate()->max('nomor_transaksi');
        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    // Nomor antrean mulai dari 1 setiap hari per kantin, dipakai bersama oleh pesanan kasir dan
    // online. Diberikan saat pesanan diteruskan ke lapak (setelah lunas), bukan saat dibuat.
    public static function nomorAntrean(int $kantinId, CarbonInterface|string $tanggal): int
    {
        $tanggal = $tanggal instanceof CarbonInterface ? $tanggal->toDateString() : $tanggal;

        $terakhir = DB::table('pesanan')
            ->where('kantin_id', $kantinId)
            ->whereDate('tanggal', $tanggal)
            ->lockForUpdate()
            ->max('nomor_antrean');

        return (int) $terakhir + 1;
    }
}
