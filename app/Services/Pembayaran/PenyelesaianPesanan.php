<?php

namespace App\Services\Pembayaran;

use App\Models\ItemPesanan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananLapak;
use App\Services\PesananStatusService;
use App\Services\StrukService;
use App\Support\KodeGenerator;
use Illuminate\Support\Facades\DB;

/**
 * [DANI · Tugas 3] Apa yang terjadi SETELAH status pembayaran berubah (PRD 8.4 dan 8.6).
 *
 * Dipanggil dari tiga pintu: tombol "Cek status" (M-07), webhook Midtrans, dan command
 * CekBatasBayar. Ketiganya memakai method yang sama, jadi aturannya pasti sama.
 *
 * Aman dipanggil berulang (idempoten): setiap method mengunci baris lalu memeriksa status
 * TERBARU sebelum mengubah apa pun. Webhook yang datang dua kali tidak menggandakan
 * pesanan, email, atau pengembalian stok.
 */
class PenyelesaianPesanan
{
    public function __construct(
        private readonly PesananStatusService $status,
        private readonly StrukService $struk,
    ) {
    }

    // Catat hasil dari Midtrans ke satu tagihan. Hanya tagihan "menunggu" yang boleh berubah,
    // sehingga tagihan yang sudah lunas/batal tidak bisa ditimpa notifikasi lama.
    // Mengembalikan true bila tagihan BARU SAJA menjadi lunas.
    public function catatHasil(Pembayaran $pembayaran, string $statusBaru): bool
    {
        $jadiLunas = DB::transaction(function () use ($pembayaran, $statusBaru) {
            $p = Pembayaran::lockForUpdate()->findOrFail($pembayaran->id);

            if ($p->status !== Pembayaran::STATUS_MENUNGGU || $statusBaru === Pembayaran::STATUS_MENUNGGU) {
                // Pembayaran masuk untuk tagihan yang sudah dibatalkan → uangnya perlu dikembalikan manual.
                if ($p->status === Pembayaran::STATUS_BATAL && $statusBaru === Pembayaran::STATUS_LUNAS) {
                    $p->update(['status_refund' => 'perlu']);
                }

                return false;
            }

            $p->status = $statusBaru;
            if ($statusBaru === Pembayaran::STATUS_LUNAS) {
                $p->dibayar_pada = now();
                $p->nomor_struk = PembayaranQris::nomorStruk($p);
            }
            $p->save();

            return $statusBaru === Pembayaran::STATUS_LUNAS;
        });

        $pembayaran->refresh();
        $this->selesaikan($pembayaran->pesanan);

        return $jadiLunas;
    }

    /**
     * Putuskan nasib pesanan yang masih "menunggu bayar":
     *  - semua tagihan aktif lunas                 → teruskan ke lapak (tidak perlu menunggu batas),
     *  - batas lewat, sebagian lunas               → batalkan bagian yang belum lunas, teruskan sisanya,
     *  - batas lewat / semua dibatalkan, tak ada lunas → batalkan seluruh pesanan.
     * Selain itu: tetap menunggu.
     */
    public function selesaikan(Pesanan $pesanan): void
    {
        DB::transaction(function () use ($pesanan) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_BAYAR) {
                return; // sudah diputuskan sebelumnya
            }

            $tagihan = $pesanan->pembayaran()->lockForUpdate()->get();
            $aktif = $tagihan->where('status', '!=', Pembayaran::STATUS_BATAL);
            $lunas = $aktif->where('status', Pembayaran::STATUS_LUNAS);
            $belum = $aktif->where('status', '!=', Pembayaran::STATUS_LUNAS);

            $batas = $pesanan->batas_bayar ?? $tagihan->max('batas_bayar');
            $lewat = $batas !== null && now()->greaterThanOrEqualTo($batas);

            if ($aktif->isNotEmpty() && $belum->isEmpty()) {
                $this->teruskan($pesanan);
                $this->kirimStrukSetelahCommit($pesanan);

                return;
            }

            if (! $lewat && $aktif->isNotEmpty() && $belum->contains('status', Pembayaran::STATUS_MENUNGGU)) {
                return; // masih ada waktu untuk membayar
            }

            // Waktu habis (atau tidak ada tagihan yang bisa dibayar lagi).
            foreach ($belum as $t) {
                if ($t->status === Pembayaran::STATUS_MENUNGGU) {
                    $t->update(['status' => Pembayaran::STATUS_KEDALUWARSA]);
                }
                $this->batalkanItem($pesanan, $t->anggota_grup_id);
            }

            if ($lunas->isNotEmpty()) {
                $this->teruskan($pesanan);
                $this->kirimStrukSetelahCommit($pesanan);
            } else {
                $this->status->batalkanKarenaTidakDibayar($pesanan);
                $pesanan->update(['status' => Pesanan::STATUS_BATAL]);
            }
        });
    }

    // Struk email (StrukService milik Tugas 5) dikirim setelah transaksi database benar-benar
    // tersimpan. kirimSetelahLunas() sendiri menolak mengirim dua kali, dan gagal kirim email
    // tidak pernah membatalkan pesanan.
    private function kirimStrukSetelahCommit(Pesanan $pesanan): void
    {
        DB::afterCommit(fn () => $this->struk->kirimSetelahLunas($pesanan->id));
    }

    // Kembalikan stok item yang belum dibayar. $anggotaId null = semua item pesanan (solo).
    // Bendera stok_dikembalikan mencegah stok dikembalikan dua kali.
    public function batalkanItem(Pesanan $pesanan, ?int $anggotaId): void
    {
        $item = ItemPesanan::query()
            ->whereIn('pesanan_lapak_id', $pesanan->bagianLapak()->pluck('id'))
            ->when($anggotaId, fn ($q) => $q->where('anggota_grup_id', $anggotaId))
            ->where('stok_dikembalikan', false)
            ->lockForUpdate()
            ->get();

        foreach ($item as $i) {
            Menu::lockForUpdate()->find($i->menu_id)?->kembalikanStok($i->jumlah);
            $i->update(['dibatalkan' => true, 'stok_dikembalikan' => true]);
        }
    }

    // Pesanan lunas → dapat nomor antrean dan masuk ke lapak. Bagian lapak yang semua itemnya
    // batal (anggota grup tidak membayar) ikut batal; subtotal dan total dihitung ulang dari item aktif.
    private function teruskan(Pesanan $pesanan): void
    {
        $totalAktif = 0;

        foreach ($pesanan->bagianLapak()->with('item')->lockForUpdate()->get() as $bagian) {
            if ($bagian->status !== PesananLapak::STATUS_MENUNGGU_BAYAR) {
                continue;
            }

            $subtotal = (int) $bagian->item->where('dibatalkan', false)->sum('subtotal');
            $totalAktif += $subtotal;
            $bagian->subtotal = $subtotal;

            if ($subtotal === 0) {
                $bagian->alasan_batal = 'Bagian anggota tidak dibayar sampai batas waktu.';
                $bagian->ubahStatus(PesananLapak::STATUS_BATAL);
            } else {
                $bagian->ubahStatus(PesananLapak::STATUS_DITERIMA);
            }
        }

        $pesanan->update([
            'status'          => Pesanan::STATUS_DITERUSKAN,
            'total'           => $totalAktif,
            'nomor_antrean'   => KodeGenerator::nomorAntrean($pesanan->kantin_id, $pesanan->tanggal),
            'diteruskan_pada' => now(),
        ]);
    }
}
