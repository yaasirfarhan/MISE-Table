<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananLapak;
use DomainException;
use Illuminate\Support\Facades\DB;

class PesananStatusService
{
    // Peta perpindahan yang sah: status sekarang => status berikutnya.
    private const ALUR = [
        PesananLapak::STATUS_DITERIMA => PesananLapak::STATUS_DIMASAK,
        PesananLapak::STATUS_DIMASAK  => PesananLapak::STATUS_SIAP,
        PesananLapak::STATUS_SIAP     => PesananLapak::STATUS_SELESAI,
    ];

    // Kolom waktu yang diisi saat masuk ke status tertentu (dipakai rekap per jam).
    private const KOLOM_WAKTU = [
        PesananLapak::STATUS_DIMASAK => 'dimasak_pada',
        PesananLapak::STATUS_SIAP    => 'siap_pada',
        PesananLapak::STATUS_SELESAI => 'selesai_pada',
        PesananLapak::STATUS_BATAL   => 'dibatalkan_pada',
    ];

    public function statusBerikutnya(PesananLapak $bagian): ?string
    {
        return self::ALUR[$bagian->status] ?? null;
    }

    // diterima → dimasak → siap → selesai
    public function majukan(PesananLapak $bagian): PesananLapak
    {
        return DB::transaction(function () use ($bagian) {
            // Kunci baris supaya dua klik bersamaan tidak memajukan dua langkah.
            $bagian = PesananLapak::lockForUpdate()->findOrFail($bagian->id);

            $berikut = $this->statusBerikutnya($bagian);
            if (! $berikut) {
                throw new DomainException("Pesanan berstatus {$bagian->status} tidak bisa dimajukan.");
            }

            $this->ubahStatus($bagian, $berikut);

            return $bagian;
        });
    }

    public function batalkan(PesananLapak $bagian, string $alasan): PesananLapak
    {
        return DB::transaction(function () use ($bagian, $alasan) {
            $bagian = PesananLapak::with('item', 'pesanan')->lockForUpdate()->findOrFail($bagian->id);

            if (in_array($bagian->status, [PesananLapak::STATUS_SELESAI, PesananLapak::STATUS_BATAL], true)) {
                throw new DomainException('Pesanan yang sudah selesai atau batal tidak bisa dibatalkan.');
            }

            $bagian->alasan_batal = $alasan;
            $this->ubahStatus($bagian, PesananLapak::STATUS_BATAL);
            $this->kembalikanStok($bagian);

            $pesanan = $bagian->pesanan;

            // Semua bagian lapak batal → pesanan induknya ikut batal.
            if ($pesanan->bagianLapak()->where('status', '!=', PesananLapak::STATUS_BATAL)->doesntExist()) {
                $pesanan->update(['status' => Pesanan::STATUS_BATAL]);
            }

            // Sudah dibayar → tandai perlu dikembalikan uangnya (diurus pengelola).
            $pesanan->pembayaran()
                ->where('status', Pembayaran::STATUS_LUNAS)
                ->update(['status_refund' => 'perlu']);

            return $bagian;
        });
    }

    // P-02: pelanggan mengambil pesanan. Kode ambil hanya boleh dipakai SEKALI.
    public function serahkan(PesananLapak $bagian): PesananLapak
    {
        return DB::transaction(function () use ($bagian) {
            // Kunci baris: dua kasir memindai kode yang sama bersamaan → hanya satu yang berhasil.
            $bagian = PesananLapak::lockForUpdate()->findOrFail($bagian->id);

            if ($bagian->kode_dipakai_pada !== null) {
                throw new DomainException('Kode ini sudah dipakai.');
            }
            if ($bagian->status !== PesananLapak::STATUS_SIAP) {
                throw new DomainException("Pesanan berstatus {$bagian->status}, belum bisa diserahkan.");
            }

            $bagian->kode_dipakai_pada = now();
            $this->ubahStatus($bagian, PesananLapak::STATUS_SELESAI);

            return $bagian;
        });
    }

    // QRIS tidak dibayar sampai batas waktu → batalkan semua bagian yang masih menunggu.
    public function batalkanKarenaTidakDibayar(Pesanan $pesanan): void
    {
        foreach ($pesanan->bagianLapak as $bagian) {
            if ($bagian->status === PesananLapak::STATUS_MENUNGGU_BAYAR) {
                $this->batalkan($bagian, 'Tidak dibayar sampai batas waktu.');
            }
        }
    }

    private function ubahStatus(PesananLapak $bagian, string $status): void
    {
        $bagian->status = $status;

        if (isset(self::KOLOM_WAKTU[$status])) {
            $bagian->{self::KOLOM_WAKTU[$status]} = now();
        }

        $bagian->save();
    }

    private function kembalikanStok(PesananLapak $bagian): void
    {
        foreach ($bagian->item as $item) {
            if ($item->stok_dikembalikan) {
                continue; // sudah pernah dikembalikan → jangan dobel
            }

            // Menu dikunci juga, supaya tidak bentrok dengan kasir yang sedang menjual.
            Menu::lockForUpdate()->find($item->menu_id)?->kembalikanStok($item->jumlah);

            $item->update(['dibatalkan' => true, 'stok_dikembalikan' => true]);
        }
    }
}