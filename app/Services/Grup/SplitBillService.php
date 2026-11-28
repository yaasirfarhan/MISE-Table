<?php

namespace App\Services\Grup;

use App\Models\AnggotaGrup;
use App\Models\KeranjangGrup;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PenyelesaianPesanan;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [DANI · Tugas 3] Split bill, talangan, dan "Batalkan bagianku" (PRD 8.4–8.6).
 *
 * - Tagihan anggota = jumlah subtotal item MILIKNYA. Anggota tanpa item tidak ditagih.
 * - Talangan: pembuat grup membayar tagihan anggota lain. Item tetap milik anggota itu;
 *   yang dicatat hanya siapa yang membayar (dibayar_oleh_anggota_id).
 * - Satu tagihan = satu QRIS = satu order_id Midtrans. Jadi tagihan yang sama tidak mungkin
 *   dilunasi dua kali oleh anggota dan pembuat sekaligus.
 */
class SplitBillService
{
    public function __construct(private readonly PenyelesaianPesanan $penyelesaian)
    {
    }

    /** @return array<int, int> [anggota_grup_id => jumlah tagihan] */
    public function hitung(Pesanan $pesanan): array
    {
        return DB::table('item_pesanan as ip')
            ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
            ->where('pl.pesanan_id', $pesanan->id)
            ->where('ip.dibatalkan', false)
            ->whereNotNull('ip.anggota_grup_id')
            ->groupBy('ip.anggota_grup_id')
            ->selectRaw('ip.anggota_grup_id, SUM(ip.subtotal) AS total')
            ->pluck('total', 'anggota_grup_id')
            ->map(fn ($t) => (int) $t)
            ->all();
    }

    // Dipanggil CheckoutGrup di dalam transaksinya: satu tagihan QRIS per anggota yang punya item.
    public function buatTagihan(Pesanan $pesanan): void
    {
        foreach ($this->hitung($pesanan) as $anggotaId => $jumlah) {
            $pesanan->pembayaran()->create([
                'anggota_grup_id' => $anggotaId,
                'metode'          => Pembayaran::METODE_QRIS,
                'jumlah'          => $jumlah,
                'status'          => Pembayaran::STATUS_MENUNGGU,
                'batas_bayar'     => $pesanan->batas_bayar,
            ]);
        }
    }

    // Talangan hanya bila kantin DAN pembuat grup mengizinkan (PRD 8.5).
    public function talanganTersedia(KeranjangGrup $grup): bool
    {
        return (bool) $grup->izinkan_talangan && (bool) $grup->kantin?->izinkan_talangan;
    }

    // Pembuat menandai bahwa ia akan membayar tagihan anggota lain. Setelah itu QR tagihan
    // tersebut tampil di perangkat pembuat, dan pemiliknya tidak bisa lagi membatalkan bagiannya.
    public function talangi(Pembayaran $tagihan, AnggotaGrup $pembuat): Pembayaran
    {
        return DB::transaction(function () use ($tagihan, $pembuat) {
            $t = Pembayaran::with('pesanan.keranjangGrup.kantin', 'anggota')->lockForUpdate()->findOrFail($tagihan->id);
            $grup = $t->pesanan->keranjangGrup;

            if (! $grup || ! $pembuat->adalah_pembuat || (int) $pembuat->keranjang_grup_id !== (int) $grup->id) {
                throw new DomainException('Hanya pembuat grup yang bisa menalangi.');
            }
            if (! $this->talanganTersedia($grup)) {
                throw new DomainException('Talangan tidak diizinkan untuk grup ini.');
            }
            if ((int) $t->anggota_grup_id === (int) $pembuat->id) {
                throw new DomainException('Ini tagihanmu sendiri.');
            }
            if ($t->status !== Pembayaran::STATUS_MENUNGGU || $t->anggota?->dibatalkan_pada) {
                throw new DomainException('Tagihan ini sudah lunas atau dibatalkan.');
            }
            if ($t->dibayar_oleh_anggota_id && (int) $t->dibayar_oleh_anggota_id !== (int) $pembuat->id) {
                throw new DomainException('Tagihan ini sudah ditalangi.');
            }

            $t->update(['dibayar_oleh_anggota_id' => $pembuat->id]);

            return $t;
        });
    }

    // Batalkan bagianku: seluruh item anggota dibatalkan, stok kembali, tagihan batal.
    // Ditolak bila sudah lunas atau sudah ditalangi pembuat.
    public function batalkanBagian(Pesanan $pesanan, AnggotaGrup $anggota, ?PembayaranQris $qris = null): void
    {
        $tagihan = DB::transaction(function () use ($pesanan, $anggota) {
            $t = Pembayaran::where('pesanan_id', $pesanan->id)
                ->where('anggota_grup_id', $anggota->id)
                ->lockForUpdate()->first();

            if (! $t) {
                throw new DomainException('Kamu tidak punya tagihan di pesanan ini.');
            }
            if ($t->status === Pembayaran::STATUS_LUNAS) {
                throw new DomainException('Bagianmu sudah lunas, tidak bisa dibatalkan.');
            }
            if ($t->dibayar_oleh_anggota_id) {
                throw new DomainException('Bagianmu sedang ditalangi pembuat grup, tidak bisa dibatalkan.');
            }
            if ($t->status !== Pembayaran::STATUS_MENUNGGU) {
                throw new DomainException('Tagihan ini sudah tidak aktif.');
            }

            $t->update(['status' => Pembayaran::STATUS_BATAL]);
            $anggota->update(['dibatalkan_pada' => now()]);
            $this->penyelesaian->batalkanItem($pesanan, $anggota->id);

            return $t;
        });

        // QR lama dimatikan di Midtrans (best effort), lalu cek apakah sisa grup sudah lunas semua.
        $qris?->batalkan($tagihan);
        $this->penyelesaian->selesaikan($pesanan);
    }
}
