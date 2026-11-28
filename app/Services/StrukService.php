<?php

namespace App\Services;

use App\Mail\StrukPesanan;
use App\Models\ItemPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananLapak;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * [Tugas 5] Menyusun isi struk (PRD 8.11) untuk dua keperluan:
 *  - untukBagian():     struk cetak 58 mm milik SATU lapak (P-06, dicetak penjual),
 *  - untukPembayaran(): struk email untuk SATU pembayaran (pelanggan solo, kasir, atau anggota grup).
 *
 * Keduanya menghasilkan array dengan bentuk yang sama, jadi view cetak dan view email
 * cukup membaca satu bentuk data. Service ini tidak mengubah pesanan sama sekali:
 * gagal cetak atau gagal kirim email tidak pernah membatalkan atau menggandakan transaksi.
 */
class StrukService
{
    // Struk cetak satu bagian lapak. Pesanan grup/lintas lapak: lapak lain tidak ikut tercetak.
    public function untukBagian(PesananLapak $bagian): array
    {
        $bagian->loadMissing('lapak', 'item.anggota', 'pesanan.kantin', 'pesanan.pembayaran');
        $pesanan = $bagian->pesanan;
        $lunas = $pesanan->pembayaran->where('status', Pembayaran::STATUS_LUNAS);

        // Uang diterima dan kembalian hanya untuk transaksi tunai di kasir (satu pembayaran).
        $tunai = $pesanan->sumber === Pesanan::SUMBER_KASIR && $lunas->count() === 1
            && $lunas->first()->metode === Pembayaran::METODE_TUNAI
            ? $lunas->first() : null;

        $blok = $this->blokBagian($bagian, $bagian->item->where('dibatalkan', false));

        return $this->susun($pesanan, [$blok], [
            'nomor_struk'   => $pesanan->nomor_transaksi,
            'total'         => $blok['subtotal'],
            'metode'        => $this->labelMetode($lunas->pluck('metode')->unique()),
            'lunas'         => $lunas->isNotEmpty(),
            'uang_diterima' => $tunai?->uang_diterima,
            'kembalian'     => $tunai?->kembalian,
            'waktu'         => $lunas->max('dibayar_pada') ?? $pesanan->diteruskan_pada ?? $pesanan->created_at,
        ]);
    }

    // Struk email satu pembayaran. Grup: hanya item milik anggota yang ditagih (talangan tetap
    // mencatat pemilik item, karena yang disaring adalah anggota_grup_id pemilik tagihan).
    public function untukPembayaran(Pembayaran $pembayaran): array
    {
        $pembayaran->loadMissing('anggota', 'pesanan.kantin', 'pesanan.bagianLapak.lapak', 'pesanan.bagianLapak.item.anggota');
        $pesanan = $pembayaran->pesanan;

        $blok = [];
        foreach ($pesanan->bagianLapak->sortBy(fn ($b) => $b->lapak->nomor) as $bagian) {
            $item = $bagian->item->where('dibatalkan', false)
                ->when($pembayaran->anggota_grup_id, fn ($c) => $c->where('anggota_grup_id', $pembayaran->anggota_grup_id));

            if ($item->isNotEmpty()) {
                $blok[] = $this->blokBagian($bagian, $item);
            }
        }

        $tunai = $pembayaran->metode === Pembayaran::METODE_TUNAI;

        return $this->susun($pesanan, $blok, [
            'nomor_struk'   => $pembayaran->nomor_struk ?? $pesanan->nomor_transaksi,
            'total'         => (int) $pembayaran->jumlah,
            'metode'        => $this->labelMetode(collect([$pembayaran->metode])),
            'lunas'         => $pembayaran->status === Pembayaran::STATUS_LUNAS,
            'uang_diterima' => $tunai ? $pembayaran->uang_diterima : null,
            'kembalian'     => $tunai ? $pembayaran->kembalian : null,
            'waktu'         => $pembayaran->dibayar_pada ?? $pesanan->created_at,
            'pemesan'       => $pembayaran->anggota?->nama ?? $pesanan->nama_pemesan,
        ]);
    }

    // Kirim struk ke email pemesan. Dipanggil SETELAH pembayaran lunas, oleh kasir (Tugas 4)
    // dan oleh alur pembayaran online/webhook (Tugas 3). Aman dipanggil berkali-kali:
    // email hanya terkirim sekali per pembayaran. Mengembalikan true bila email terkirim.
    public function kirimEmail(Pembayaran $pembayaran): bool
    {
        $pembayaran->loadMissing('anggota', 'pesanan');
        $email = $pembayaran->anggota?->email ?? $pembayaran->pesanan->email_pemesan;

        if ($pembayaran->status !== Pembayaran::STATUS_LUNAS || blank($email)) {
            return false;
        }

        // "Klaim" pengiriman secara atomik: hanya satu proses yang berhasil mengisi kolom ini,
        // jadi dua request bersamaan (misal webhook + cek manual) tidak mengirim dua email.
        $diklaim = Pembayaran::whereKey($pembayaran->id)
            ->whereNull('email_terkirim_pada')
            ->update(['email_terkirim_pada' => now()]);

        if ($diklaim === 0) {
            return false;
        }

        try {
            Mail::to($email)->send(new StrukPesanan($this->untukPembayaran($pembayaran)));

            return true;
        } catch (Throwable $e) {
            // Email gagal tidak membatalkan transaksi (PRD 8.11). Klaim dilepas supaya bisa dicoba lagi.
            report($e);
            Pembayaran::whereKey($pembayaran->id)->update(['email_terkirim_pada' => null]);

            return false;
        }
    }

    // Kirim ulang dari halaman struk penjual: email yang sudah terkirim boleh dikirim lagi.
    public function kirimUlangEmail(Pesanan $pesanan): int
    {
        $terkirim = 0;

        foreach ($pesanan->pembayaran()->where('status', Pembayaran::STATUS_LUNAS)->get() as $pembayaran) {
            $pembayaran->update(['email_terkirim_pada' => null]);
            $terkirim += (int) $this->kirimEmail($pembayaran);
        }

        return $terkirim;
    }

    private function blokBagian(PesananLapak $bagian, Collection $item): array
    {
        return [
            'lapak'      => "Lapak {$bagian->lapak->nomor} · {$bagian->lapak->nama}",
            'kode_ambil' => $bagian->kode_ambil,
            'status'     => $bagian->status,
            'subtotal'   => (int) $item->sum('subtotal'),
            'item'       => $item->map(fn (ItemPesanan $i) => [
                'nama'     => $i->nama_menu,
                'jumlah'   => (int) $i->jumlah,
                'harga'    => (int) $i->harga_satuan,
                'subtotal' => (int) $i->subtotal,
                'catatan'  => $i->catatan,
                'pemilik'  => $i->anggota?->nama,
            ])->values()->all(),
        ];
    }

    private function susun(Pesanan $pesanan, array $blok, array $bayar): array
    {
        $ada = fn (string $nama) => $pesanan->token_akses && Route::has($nama);

        return $bayar + [
            'kantin'          => $pesanan->kantin?->nama ?? 'Mise Table',
            'lokasi'          => $pesanan->kantin?->lokasi,
            'nomor_transaksi' => $pesanan->nomor_transaksi,
            'antrean'         => $pesanan->nomor_antrean,
            'pemesan'         => $pesanan->nama_pemesan,
            'jenis'           => $pesanan->jenis,
            'sumber'          => $pesanan->sumber,
            'bagian'          => $blok,
            'tautan_status'   => $ada('pesanan.show') ? route('pesanan.show', $pesanan->token_akses) : null,
            'tautan_rating'   => $ada('rating.show') ? route('rating.show', $pesanan->token_akses) : null,
        ];
    }

    private function labelMetode(Collection $metode): string
    {
        return $metode->map(fn ($m) => $m === Pembayaran::METODE_TUNAI ? 'Tunai' : 'QRIS')->implode(' + ') ?: '-';
    }
}
