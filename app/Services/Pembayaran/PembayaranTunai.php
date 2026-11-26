<?php

namespace App\Services\Pembayaran;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use DomainException;
use InvalidArgumentException;

class PembayaranTunai implements MetodePembayaran
{
    // Constructor: uang yang diserahkan pembeli wajib diberikan saat objek dibuat.
    // 'private readonly' = hanya class ini yang bisa membacanya, dan nilainya tidak bisa diubah lagi.
    public function __construct(private readonly int $uangDiterima)
    {
        if ($uangDiterima < 0) {
            throw new InvalidArgumentException('Uang diterima tidak boleh negatif.');
        }
    }

    public function metode(): string
    {
        return Pembayaran::METODE_TUNAI;
    }

    public function bayar(Pesanan $pesanan): Pembayaran
    {
        if ($this->uangDiterima < $pesanan->total) {
            $kurang = $pesanan->total - $this->uangDiterima;
            throw new DomainException('Uang kurang Rp ' . number_format($kurang, 0, ',', '.') . '.');
        }

        return $pesanan->pembayaran()->create([
            'metode'        => $this->metode(),
            'jumlah'        => $pesanan->total,
            'status'        => Pembayaran::STATUS_LUNAS,
            'uang_diterima' => $this->uangDiterima,
            'kembalian'     => $this->hitungKembalian($pesanan->total),
            'dibayar_pada'  => now(),
            'nomor_struk'   => 'ST-' . $pesanan->nomor_transaksi,
        ]);
    }

    private function hitungKembalian(int $total): int
    {
        return $this->uangDiterima - $total;
    }
}