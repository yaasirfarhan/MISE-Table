<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Grup\KeranjangGrupService;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PenyelesaianPesanan;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * [DANI · Tugas 3] Dijalankan Laravel Scheduler tiap menit (routes/console.php).
 *
 * 1. Pesanan yang batas bayarnya lewat: tanya Midtrans sekali lagi (siapa tahu webhook
 *    terlambat), lalu PenyelesaianPesanan memutuskan: teruskan bagian lunas, batalkan bagian
 *    belum lunas, dan kembalikan stoknya SATU kali.
 * 2. Keranjang grup yang tidak checkout dalam 60 menit ditutup.
 *
 * Laptop: jalankan `php artisan schedule:work` di terminal terpisah selama demo.
 */
class CekBatasBayar extends Command
{
    protected $signature = 'pembayaran:cek-batas';

    protected $description = 'Batalkan bagian yang belum lunas setelah batas bayar dan tutup grup kedaluwarsa';

    public function handle(PenyelesaianPesanan $penyelesaian, KeranjangGrupService $keranjang): int
    {
        $qris = $this->qris();
        $jumlah = 0;

        $pesanan = Pesanan::where('status', Pesanan::STATUS_MENUNGGU_BAYAR)
            ->where(fn ($q) => $q->where('batas_bayar', '<=', now())
                ->orWhereHas('pembayaran', fn ($b) => $b->where('status', Pembayaran::STATUS_MENUNGGU)->where('batas_bayar', '<=', now())))
            ->get();

        foreach ($pesanan as $p) {
            foreach ($p->pembayaran()->where('status', Pembayaran::STATUS_MENUNGGU)->whereNotNull('midtrans_order_id')->get() as $t) {
                try {
                    if ($qris) {
                        $penyelesaian->catatHasil($t, $qris->statusMidtrans($t));
                    }
                } catch (RuntimeException $e) {
                    $this->warn("Midtrans: {$t->midtrans_order_id} {$e->getMessage()}");
                }
            }

            $penyelesaian->selesaikan($p);
            $jumlah++;
        }

        $grup = $keranjang->tutupYangKedaluwarsa();
        $this->info("{$jumlah} pesanan diperiksa, {$grup} grup kedaluwarsa ditutup.");

        return self::SUCCESS;
    }

    private function qris(): ?PembayaranQris
    {
        try {
            return new PembayaranQris();
        } catch (RuntimeException) {
            return null;
        }
    }
}
