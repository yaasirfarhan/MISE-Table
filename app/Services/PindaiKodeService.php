<?php

namespace App\Services;

use App\Models\Lapak;
use App\Models\PesananLapak;

// P-02: memeriksa kode ambil (dari QR atau diketik) TANPA mengubah apa pun.
// Hasilnya dipakai halaman Pindai QR untuk memilih kartu yang ditampilkan.
// Perubahan status (serahkan) tetap dikerjakan PesananStatusService.
class PindaiKodeService
{
    public const COCOK           = 'cocok';
    public const TIDAK_DITEMUKAN = 'tidak_ditemukan';
    public const SALAH_LAPAK     = 'salah_lapak';
    public const SUDAH_DIPAKAI   = 'sudah_dipakai';
    public const BELUM_SIAP      = 'belum_siap';
    public const BATAL           = 'batal';

    // "h4tr 9k", "H4TR9K\n" → "H4TR9K"
    public static function rapikan(?string $kode): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $kode));
    }

    /**
     * @return array{0: string, 1: ?PesananLapak}  [jenis hasil, bagian pesanan bila ketemu]
     */
    public function periksa(string $kode, Lapak $lapak): array
    {
        $kode = self::rapikan($kode);

        $bagian = strlen($kode) === 6
            ? PesananLapak::with(['pesanan.pembayaran', 'item', 'lapak'])->where('kode_ambil', $kode)->first()
            : null;

        // Urutan pengecekan penting: yang paling "fatal" diperiksa lebih dulu.
        $jenis = match (true) {
            $bagian === null                                    => self::TIDAK_DITEMUKAN,
            $bagian->lapak_id !== $lapak->id                    => self::SALAH_LAPAK,
            $bagian->kode_dipakai_pada !== null,
            $bagian->status === PesananLapak::STATUS_SELESAI    => self::SUDAH_DIPAKAI,
            $bagian->status === PesananLapak::STATUS_BATAL      => self::BATAL,
            $bagian->status !== PesananLapak::STATUS_SIAP       => self::BELUM_SIAP,
            default                                             => self::COCOK,
        };

        return [$jenis, $bagian];
    }
}
