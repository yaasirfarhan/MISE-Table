<?php

namespace App\Http\Controllers;

use App\Services\PelacakPesanan;
use App\Services\PesananSaya;

// [MAGFIRAH · Tugas 2 · M-08] Halaman status & pengambilan pesanan pelanggan (solo dan grup).
// Dibuka lewat token acak 64 karakter; token salah = 404 (PRD 10.1). Halaman ini HANYA
// menampilkan. Perubahan status dilakukan penjual (P-01), pembayaran oleh M-07.
class StatusPesananController extends Controller
{
    // [MAGFIRAH · M-08] Halaman penuh: /pesanan/{token}. Tidak pernah mengalihkan ke beranda.
    public function show(string $token, PelacakPesanan $pelacak, PesananSaya $pesananSaya)
    {
        $data = $pelacak->data($token);

        // Catat pesanan ini sebagai milik browser ini, lalu ambil semua yang belum selesai
        // supaya pelanggan dengan beberapa pesanan bisa berpindah di antaranya.
        $pesananSaya->ingat($token);

        return view('pelanggan.status-pesanan', $data + $this->teksHeader($data) + [
            'token' => $token,
            'pesananAktif' => $pesananSaya->aktif(),
        ]);
    }

    // [MAGFIRAH · M-08] Hanya potongan HTML bagian status, dipanggil polling tiap 5 detik (PRD 9).
    public function status(string $token, PelacakPesanan $pelacak)
    {
        $data = $pelacak->data($token);

        return response()
            ->view('pelanggan.partials.status-bagian', $data + $this->teksHeader($data) + ['token' => $token])
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    // [MAGFIRAH · M-08] Judul dan keterangan header. Nomor antrean baru ada setelah pembayaran lunas.
    private function teksHeader(array $data): array
    {
        $p = $data['pesanan'];

        $judul = $p->nomor_antrean
            ? 'Antrean #'.$p->nomor_antrean
            : ($p->status === 'batal' ? 'Pesanan dibatalkan' : 'Menunggu pembayaran');

        return [
            'judul' => $judul,
            'keterangan' => $p->nomor_transaksi.' · Atas nama '.$p->nama_pemesan,
        ];
    }
}