<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\PesananLapak;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

// Daftar pesanan milik browser ini (pelanggan tidak login). Setiap kali halaman
// pembayaran atau status sebuah pesanan dibuka, tokennya dicatat di session.
// Dari situ beranda dan halaman status bisa menampilkan SEMUA pesanan yang belum
// selesai, bukan hanya pesanan terakhir.
//
// OOP: encapsulation. Controller cukup memanggil ingat() dan aktif(); cara
// menyimpan (session), batas jumlah, dan aturan "masih aktif" ada di sini saja.
class PesananSaya
{
    private const KUNCI = 'pesanan_saya';
    private const MAKS = 10;

    public function __construct(private Session $session) {}

    public function ingat(string $token): void
    {
        $daftar = array_values(array_diff($this->token(), [$token]));
        array_unshift($daftar, $token);
        $this->session->put(self::KUNCI, array_slice($daftar, 0, self::MAKS));
    }

    /**
     * Pesanan yang belum selesai, terbaru di atas. Pesanan yang sudah selesai, batal,
     * atau tidak ada lagi di database (misal setelah reset) dibuang dari daftar.
     *
     * @return Collection<int, array{token: string, judul: string, keterangan: string, status: string, kelas: string, url: string}>
     */
    public function aktif(): Collection
    {
        $token = $this->token();
        if ($token === []) {
            return collect();
        }

        $pesanan = Pesanan::query()
            ->with(['bagianLapak' => fn ($q) => $q->select('id', 'pesanan_id', 'lapak_id', 'status')->with('lapak:id,nomor,nama')])
            ->whereIn('token_akses', $token)
            ->get()
            ->keyBy('token_akses');

        $hasil = collect($token)
            ->map(fn ($t) => $pesanan->get($t))
            ->filter()
            ->map(fn (Pesanan $p) => $this->ringkas($p))
            ->filter()
            ->values();

        // Simpan ulang hanya yang masih aktif, supaya daftar tidak menumpuk.
        $this->session->put(self::KUNCI, $hasil->pluck('token')->all());

        return $hasil;
    }

    private function token(): array
    {
        return array_values(array_filter((array) $this->session->get(self::KUNCI, []), 'is_string'));
    }

    private function ringkas(Pesanan $p): ?array
    {
        if ($p->status === Pesanan::STATUS_BATAL) {
            return null;
        }

        $lapak = $p->bagianLapak->map(fn ($b) => 'Lapak '.$b->lapak?->nomor)->unique()->implode(', ');

        if ($p->status === Pesanan::STATUS_MENUNGGU_BAYAR) {
            return [
                'token' => $p->token_akses,
                'judul' => 'Menunggu pembayaran',
                'keterangan' => $p->nomor_transaksi.' · '.$lapak,
                'status' => 'Belum dibayar',
                'kelas' => 'bayar',
                'url' => route('pembayaran.show', $p->token_akses),
            ];
        }

        $berjalan = $p->bagianLapak->whereNotIn('status', [PesananLapak::STATUS_SELESAI, PesananLapak::STATUS_BATAL]);
        if ($berjalan->isEmpty()) {
            return null; // semua bagian sudah diambil atau dibatalkan
        }

        $status = $berjalan->pluck('status');
        [$label, $kelas] = match (true) {
            $status->contains(PesananLapak::STATUS_SIAP) => ['Siap diambil', 'siap'],
            $status->contains(PesananLapak::STATUS_DIMASAK) => ['Dimasak', 'masak'],
            default => ['Diterima', 'terima'],
        };

        return [
            'token' => $p->token_akses,
            'judul' => 'Antrean #'.$p->nomor_antrean,
            'keterangan' => $p->nomor_transaksi.' · '.$lapak,
            'status' => $label,
            'kelas' => $kelas,
            'url' => route('pesanan.show', $p->token_akses),
        ];
    }
}
