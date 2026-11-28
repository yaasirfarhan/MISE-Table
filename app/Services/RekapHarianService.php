<?php

namespace App\Services;

use App\Models\Lapak;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananLapak;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * [Tugas 5] Sumber data tunggal P-05 Rekap harian: kartu ringkasan, menu terlaris, grafik per jam,
 * tabel transaksi, dan CSV dihitung dari SATU kumpulan data yang sama (PRD 8.13), jadi angkanya
 * pasti cocok satu sama lain.
 *
 * Aturan hitung (sama dengan laporan pengelola A-02):
 *  - Hanya lapak penjual sendiri. Pesanan lintas lapak: yang dihitung item lapak ini saja,
 *    bukan total pembayaran pelanggan (tidak dobel).
 *  - Pesanan grup dihitung satu transaksi untuk lapak ini, bukan satu per pembayaran anggota.
 *  - Bagian/item yang batal tidak dihitung penjualan, tapi tetap tampil di daftar transaksi.
 */
class RekapHarianService
{
    public const PER_HALAMAN = 10;

    private const STATUS_AKTIF = [
        PesananLapak::STATUS_DITERIMA, PesananLapak::STATUS_DIMASAK,
        PesananLapak::STATUS_SIAP, PesananLapak::STATUS_SELESAI,
    ];

    public static function tanggal(mixed $masukan): Carbon
    {
        // Tanggal mustahil (misal 2026-02-31) tidak boleh "meluber" ke bulan berikutnya → hari ini.
        if (is_string($masukan) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $masukan)) {
            $t = Carbon::createFromFormat('!Y-m-d', $masukan);
            if ($t && $t->format('Y-m-d') === $masukan) {
                return $t;
            }
        }

        return Carbon::today();
    }

    public function data(Lapak $lapak, Carbon $tanggal): array
    {
        $baris = $this->transaksi($lapak, $tanggal);
        $aktif = $baris->where('aktif', true);

        $total = (int) $aktif->sum('nilai');
        $qris  = (int) $aktif->sum('qris');
        $tunai = (int) $aktif->sum('tunai');

        return [
            'tanggal'     => $tanggal,
            'total'       => $total,
            'jumlah'      => $aktif->count(),
            'qris'        => $qris,
            'tunai'       => $tunai,
            'jumlahQris'  => $aktif->where('qris', '>', 0)->count(),
            'jumlahTunai' => $aktif->where('tunai', '>', 0)->count(),
            'persenQris'  => $total > 0 ? (int) round($qris / $total * 100) : 0,
            'persenTunai' => $total > 0 ? (int) round($tunai / $total * 100) : 0,
            'terlaris'    => $this->terlaris($aktif, $total),
            'porsi'       => (int) $aktif->sum(fn ($b) => collect($b['item'])->sum('jumlah')),
            'perJam'      => $this->perJam($lapak, $aktif),
            'stokKritis'  => Menu::where('lapak_id', $lapak->id)->where('tersedia', true)
                ->where('stok', '<=', Menu::BATAS_STOK_MENIPIS)->orderBy('stok')->limit(2)->get(['nama', 'stok']),
            'transaksi'   => $baris,
        ];
    }

    /** Baris CSV dari data yang sama dengan halaman. */
    public function csv(Lapak $lapak, Carbon $tanggal): array
    {
        $d = $this->data($lapak, $tanggal);

        $baris = [['No. transaksi', 'Jam', 'Pemesan', 'Sumber', 'Metode', 'Status', 'Jumlah porsi', 'Penjualan', 'QRIS', 'Tunai']];
        foreach ($d['transaksi'] as $t) {
            $baris[] = [
                $t['nomor'], $t['jam'], $t['pemesan'], $t['sumber'], $t['metode'], $t['status'],
                collect($t['item'])->sum('jumlah'), $t['nilai'], $t['qris'], $t['tunai'],
            ];
        }

        array_push($baris, [],
            ['Ringkasan', "Lapak {$lapak->nomor} · {$lapak->nama}", $tanggal->toDateString()],
            ['Total penjualan', $d['total']],
            ['Jumlah transaksi', $d['jumlah']],
            ['Pembayaran QRIS', $d['qris']],
            ['Pembayaran tunai', $d['tunai']],
        );

        return array_map(fn ($b) => array_map(fn ($v) => $this->aman($v), $b), $baris);
    }

    // Semua bagian lapak ini pada tanggal tsb. yang pernah diterima (sudah dibayar),
    // termasuk yang kemudian dibatalkan. Pesanan yang tidak pernah dibayar tidak muncul.
    private function transaksi(Lapak $lapak, Carbon $tanggal): Collection
    {
        return PesananLapak::with(['item', 'pesanan.pembayaran', 'pesanan.keranjangGrup'])
            ->where('lapak_id', $lapak->id)
            ->whereNotNull('diterima_pada')
            ->whereHas('pesanan', fn ($q) => $q->whereDate('tanggal', $tanggal->toDateString()))
            ->orderByDesc('diterima_pada')
            ->get()
            ->map(fn (PesananLapak $b) => $this->baris($b));
    }

    private function baris(PesananLapak $bagian): array
    {
        $pesanan = $bagian->pesanan;
        $aktif = $pesanan->status === Pesanan::STATUS_DITERUSKAN && in_array($bagian->status, self::STATUS_AKTIF, true);
        $item = $bagian->item->where('dibatalkan', false);
        $nilai = $aktif ? (int) $item->sum('subtotal') : 0;

        // Alokasi metode: nilai item lapak ini dibagi sesuai porsi QRIS/tunai dari pembayaran lunas.
        $lunas = $pesanan->pembayaran->where('status', Pembayaran::STATUS_LUNAS);
        $semua = (int) $lunas->sum('jumlah');
        $bagianQris = $semua > 0 ? (int) $lunas->where('metode', Pembayaran::METODE_QRIS)->sum('jumlah') / $semua : 0;
        $qris = (int) round($nilai * $bagianQris);

        [$sumber, $jenisSumber] = match (true) {
            $pesanan->sumber === Pesanan::SUMBER_KASIR => ['Kasir', 'kasir'],
            $pesanan->jenis === 'grup' => [
                'Grup' . ($pesanan->keranjangGrup?->nomor_meja ? " (Meja {$pesanan->keranjangGrup->nomor_meja})" : ''), 'grup',
            ],
            default => ['Aplikasi', 'aplikasi'],
        };

        $waktu = ($pesanan->diteruskan_pada ?? $bagian->diterima_pada)?->timezone(config('app.timezone'));

        return [
            'id'          => $bagian->id,
            'nomor'       => $pesanan->nomor_transaksi,
            'jam'         => $waktu?->format('H.i'),
            'jamAngka'    => $waktu ? (int) $waktu->format('G') : null,
            'pemesan'     => $pesanan->nama_pemesan ?: 'Tanpa nama',
            'sumber'      => $sumber,
            'jenisSumber' => $jenisSumber,
            'metode'      => $lunas->pluck('metode')->unique()->map(fn ($m) => $m === 'tunai' ? 'Tunai' : 'QRIS')->implode(' + ') ?: '-',
            'status'      => $bagian->status,
            'aktif'       => $aktif,
            'subtotal'    => (int) $bagian->subtotal,
            'nilai'       => $nilai,
            'qris'        => $qris,
            'tunai'       => $nilai - $qris,
            'kode'        => $bagian->kode_ambil,
            'item'        => $item->map(fn ($i) => ['nama' => $i->nama_menu, 'jumlah' => (int) $i->jumlah, 'subtotal' => (int) $i->subtotal])->values()->all(),
        ];
    }

    private function terlaris(Collection $aktif, int $total): array
    {
        return $aktif->flatMap(fn ($b) => $b['item'])
            ->groupBy('nama')
            ->map(fn ($g, $nama) => [
                'nama'   => $nama,
                'porsi'  => (int) $g->sum('jumlah'),
                'nilai'  => (int) $g->sum('subtotal'),
            ])
            ->sortBy([['porsi', 'desc'], ['nilai', 'desc']])
            ->take(3)
            ->map(fn ($m) => $m + ['persen' => $total > 0 ? round($m['nilai'] / $total * 100, 1) : 0])
            ->values()->all();
    }

    private function perJam(Lapak $lapak, Collection $aktif): array
    {
        $kantin = $lapak->kantin;
        $buka  = (int) Carbon::parse($kantin?->jam_buka ?? '07:00')->format('G');
        $tutup = (int) Carbon::parse($kantin?->jam_tutup ?? '16:00')->format('G');

        $perJam = $aktif->whereNotNull('jamAngka')->groupBy('jamAngka');
        $jam = $perJam->keys()->push($buka, $tutup);

        $seri = [];
        foreach (range((int) $jam->min(), (int) $jam->max()) as $j) {
            $isi = $perJam->get($j, collect());
            $seri[] = ['jam' => sprintf('%02d', $j), 'nilai' => (int) $isi->sum('nilai'), 'jumlah' => $isi->count()];
        }

        return [
            'seri'  => $seri,
            'buka'  => sprintf('%02d.00', $buka),
            'tutup' => sprintf('%02d.00', $tutup),
            'puncak' => collect($seri)->where('nilai', '>', 0)->sortByDesc('nilai')->first(),
        ];
    }

    /** Cegah CSV injection (sel diawali = + - @). */
    private function aman(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
