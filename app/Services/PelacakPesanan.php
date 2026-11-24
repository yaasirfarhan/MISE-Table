<?php

namespace App\Services;

use App\Models\Menu;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// [MAGFIRAH · Tugas 2 · M-08] Mengambil data halaman status & pengambilan untuk pelanggan.
// HANYA MEMBACA. Perubahan status adalah tugas penjual (Fahry, lewat PesananLapak::ubahStatus()).
// Tabel dibaca lewat DB::table karena model Pesanan dkk (Tugas 1) belum ada di main.
class PelacakPesanan
{
    // Posisi langkah di tampilan: Diterima(0) Dimasak(1) Siap(2) Selesai(3). 4 = semua langkah lewat.
    private const LANGKAH = ['menunggu_bayar' => -1, 'diterima' => 0, 'dimasak' => 1, 'siap' => 2, 'selesai' => 4, 'batal' => -1];

    // PRD 8.8: perkiraan siap = waktu masak terlama + 2 menit per pesanan aktif lain di depannya.
    private const MENIT_PER_ANTREAN = 2;

    public function __construct(private KatalogService $katalog)
    {
    }

    // [MAGFIRAH · M-08] Token tidak ditemukan = 404 (PRD 10.1: mengganti token di URL tidak membuka pesanan lain).
    public function data(string $token): array
    {
        $pesanan = DB::table('pesanan')->where('token_akses', $token)->first();
        abort_if($pesanan === null, 404);

        // Privasi (PRD 10.2): email tidak pernah dikirim ke tampilan status.
        unset($pesanan->email_pemesan);

        $bagian = DB::table('pesanan_lapak')
            ->join('lapak', 'lapak.id', '=', 'pesanan_lapak.lapak_id')
            ->where('pesanan_lapak.pesanan_id', $pesanan->id)
            ->orderBy('lapak.nomor')
            ->get(['pesanan_lapak.*', 'lapak.nomor as lapak_nomor', 'lapak.nama as lapak_nama']);

        // Item aktif per bagian lapak (item batal tidak ditampilkan).
        $items = DB::table('item_pesanan')
            ->whereIn('pesanan_lapak_id', $bagian->pluck('id'))
            ->where('dibatalkan', false)
            ->orderBy('id')
            ->get()
            ->groupBy('pesanan_lapak_id');

        $menu = Menu::query()
            ->whereIn('id', $items->flatten(1)->pluck('menu_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $daftar = $bagian->map(function ($b) use ($items, $menu) {
            $isi = $items->get($b->id, collect());
            $diambil = $b->status === 'selesai' || $b->kode_dipakai_pada !== null;
            $aktif = in_array($b->status, ['diterima', 'dimasak'], true);
            [$perkiraan, $antreanLapak] = $aktif ? $this->perkiraan($b, $isi, $menu) : [null, null];
            $menuPertama = $menu->get($isi->first()?->menu_id);

            return [
                'id' => (int) $b->id,
                'lapak_nomor' => $b->lapak_nomor,
                'lapak_nama' => $b->lapak_nama,
                'status' => $b->status,
                'kode_ambil' => $b->kode_ambil,
                'sudah_diambil' => $diambil,
                'alasan_batal' => $b->alasan_batal,
                'subtotal' => (int) $b->subtotal,
                'langkah' => $diambil ? 4 : (self::LANGKAH[$b->status] ?? -1),
                'perkiraan' => $perkiraan,          // Carbon|null, hanya saat Diterima/Dimasak
                'antrean_lapak' => $antreanLapak,   // jumlah pesanan aktif di lapak ini
                'foto' => $menuPertama ? $this->katalog->fotoUrl($menuPertama) : null,
                'items' => $isi->map(fn ($i) => [
                    'nama' => $i->nama_menu,
                    'jumlah' => (int) $i->jumlah,
                    'catatan' => $i->catatan,
                    'subtotal' => (int) $i->subtotal,
                ])->values(),
            ];
        })->values();

        return [
            'pesanan' => $pesanan,
            'bagian' => $daftar,
            // Semua bagian sudah final (selesai/batal) -> polling di browser dihentikan (PRD 9).
            'selesai' => $daftar->isNotEmpty()
                && $daftar->every(fn ($b) => in_array($b['status'], ['selesai', 'batal'], true)),
            'menunggu_bayar' => $pesanan->status === 'menunggu_bayar',
        ];
    }

    // [MAGFIRAH · M-08] Perkiraan siap sebuah bagian lapak + jumlah pesanan aktif di lapak itu.
    // "Di depan" = pesanan aktif lain di lapak yang sama yang diterima lebih dulu.
    private function perkiraan(object $b, Collection $isi, Collection $menu): array
    {
        $aktifDiLapak = DB::table('pesanan_lapak')
            ->where('lapak_id', $b->lapak_id)
            ->whereIn('status', ['diterima', 'dimasak'])
            ->get(['id', 'diterima_pada']);

        // Urutan antre: waktu diterima, lalu id sebagai pemisah bila waktunya sama.
        $urutan = fn ($o) => ($o->diterima_pada ?? '9999-12-31 00:00:00').sprintf('%012d', $o->id);
        $milikku = $urutan($b);
        $didepan = $aktifDiLapak
            ->filter(fn ($o) => (int) $o->id !== (int) $b->id && $urutan($o) < $milikku)
            ->count();

        $masakTerlama = (int) $isi
            ->map(fn ($i) => (int) ($menu->get($i->menu_id)?->waktu_masak_menit ?? 0))
            ->max();

        $mulai = $b->diterima_pada ? Carbon::parse($b->diterima_pada) : now();

        return [
            $mulai->copy()->addMinutes($masakTerlama + self::MENIT_PER_ANTREAN * $didepan),
            $aktifDiLapak->count(),
        ];
    }
}