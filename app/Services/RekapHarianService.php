<?php

namespace App\Services;

use App\Models\Kantin;
use App\Models\Lapak;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sumber data tunggal P-05 (ringkasan, grafik, tabel, CSV: tanggal dan sumber yang sama).
 * - Hanya lapak milik penjual; transaksi = pesanan_lapak aktif pada pesanan 'diteruskan' (batal tidak dihitung).
 * - Nilai dialokasikan per item lapak. QRIS/tunai dihitung dengan mencocokkan item ke pembayaran lunas
 *   milik pemilik item yang sama, sehingga satu pembayaran lintas lapak tidak dihitung ulang di tiap lapak.
 */
class RekapHarianService
{
    private const AKTIF = ['diterima', 'dimasak', 'siap', 'selesai'];

    private const STOK_KRITIS = 5;

    public function data(Lapak $lapak, Kantin $kantin, string $tanggal, string $q = ''): array
    {
        $transaksi = $this->transaksi($lapak->id, $tanggal, $q)->paginate(15)->withQueryString()
            ->through(fn ($r) => $this->baris($r));

        return $this->ringkasan($lapak, $kantin, $tanggal) + ['transaksi' => $transaksi];
    }

    public function ringkasan(Lapak $lapak, Kantin $kantin, string $tanggal): array
    {
        $id    = $lapak->id;
        $total = (int) $this->item($id, $tanggal)->sum('ip.subtotal');
        $trx   = (int) $this->item($id, $tanggal)->distinct()->count('pl.id');

        $split = $this->itemBayar($id, $tanggal)->groupBy('b.metode')
            ->selectRaw('b.metode, SUM(ip.subtotal) AS total, COUNT(DISTINCT pl.id) AS trx')->get()->keyBy('metode');
        // Persentase dihitung dari NILAI penjualan (sesuai Figma P-05: Rp812rb dari Rp1,248jt = 65%),
        // bukan dari jumlah transaksi.
        $bagi = function (string $m) use ($split, $total) {
            $r = $split->get($m);

            return ['total' => (int) ($r->total ?? 0), 'trx' => (int) ($r->trx ?? 0),
                'persen' => $total > 0 ? (int) round(($r->total ?? 0) / $total * 100) : 0];
        };

        $menu = $this->item($id, $tanggal)->groupBy('ip.menu_id')
            ->selectRaw('ip.menu_id, MAX(ip.nama_menu) AS nama, SUM(ip.jumlah) AS porsi, SUM(ip.subtotal) AS omzet')
            ->orderByDesc('porsi')->orderByDesc('omzet')->get();
        $totalPorsi = (int) $menu->sum('porsi');
        $terlaris = $menu->take(3)->map(fn ($m) => [
            'nama' => $m->nama, 'porsi' => (int) $m->porsi, 'omzet' => (int) $m->omzet,
            'persen' => $totalPorsi > 0 ? round($m->porsi / $totalPorsi * 100, 1) : 0,
        ])->values()->all();

        $kritis = DB::table('menu')->where('lapak_id', $id)->where('stok', '<=', self::STOK_KRITIS)->orderBy('stok')->first(['nama', 'stok']);

        return [
            'tanggal' => Carbon::parse($tanggal), 'total' => $total, 'trx' => $trx,
            'qris' => $bagi('qris'), 'tunai' => $bagi('tunai'),
            'terlaris' => $terlaris, 'totalPorsi' => $totalPorsi,
            'kritis' => $kritis ? ['nama' => $kritis->nama, 'stok' => (int) $kritis->stok] : null,
            'jam' => $this->perJam($id, $kantin, $tanggal),
        ];
    }

    /** Baris CSV (tanpa email/token) dari sumber yang sama dengan halaman. */
    public function csv(Lapak $lapak, Kantin $kantin, string $tanggal): array
    {
        $r = $this->ringkasan($lapak, $kantin, $tanggal);
        $baris = [['No. struk', 'Jam', 'Pemesan', 'Sumber', 'Metode', 'Total']];

        foreach ($this->transaksi($lapak->id, $tanggal)->get() as $row) {
            $b = $this->baris($row);
            $baris[] = [$b['nomor'], $b['jam'], $b['pemesan'], $b['sumber'], $b['metode'], $b['total']];
        }

        array_push($baris, [], ['Ringkasan', $tanggal], ['Total penjualan', $r['total']], ['Jumlah transaksi', $r['trx']],
            ['Pembayaran QRIS', $r['qris']['total']], ['Pembayaran tunai', $r['tunai']['total']]);

        return array_map(fn ($b) => array_map(fn ($v) => $this->aman($v), $b), $baris);
    }

    public function transaksi(int $lapakId, string $tanggal, string $q = ''): Builder
    {
        $e = addcslashes($q, '%_\\');

        return $this->itemBayar($lapakId, $tanggal)
            ->leftJoin('keranjang_grup as kg', 'kg.id', '=', 'p.keranjang_grup_id')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('p.nomor_transaksi', 'like', "%{$e}%")->orWhere('p.nama_pemesan', 'like', "%{$e}%")))
            ->groupBy('pl.id', 'p.nomor_transaksi', 'p.nama_pemesan', 'p.sumber', 'p.jenis', 'p.diteruskan_pada', 'p.created_at', 'kg.nomor_meja')
            ->selectRaw('pl.id, p.nomor_transaksi, p.nama_pemesan, p.sumber, p.jenis, kg.nomor_meja, COALESCE(p.diteruskan_pada, p.created_at) AS waktu, SUM(ip.subtotal) AS total, MIN(b.metode) AS m1, MAX(b.metode) AS m2')
            ->orderByRaw('COALESCE(p.diteruskan_pada, p.created_at) DESC')->orderByDesc('pl.id');
    }

    private function item(int $lapakId, string $tanggal): Builder
    {
        return DB::table('item_pesanan as ip')
            ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
            ->join('pesanan as p', 'p.id', '=', 'pl.pesanan_id')
            ->where('pl.lapak_id', $lapakId)
            ->where('p.status', 'diteruskan')
            ->whereIn('pl.status', self::AKTIF)
            ->where('ip.dibatalkan', false)
            ->whereDate('p.tanggal', $tanggal);
    }

    private function itemBayar(int $lapakId, string $tanggal): Builder
    {
        return $this->item($lapakId, $tanggal)->join('pembayaran as b', function ($j) {
            $j->on('b.pesanan_id', '=', 'p.id')
                ->whereRaw('(b.anggota_grup_id = ip.anggota_grup_id OR (b.anggota_grup_id IS NULL AND ip.anggota_grup_id IS NULL))') // sama dengan <=> MySQL, tapi jalan juga di SQLite (test)
                ->where('b.status', 'lunas');
        });
    }

    private function perJam(int $lapakId, Kantin $kantin, string $tanggal): array
    {
        // HOUR() khusus MySQL/MariaDB; SQLite (dipakai php artisan test) memakai strftime.
        $waktu = 'COALESCE(p.diteruskan_pada, p.created_at)';
        $ekspr = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%H', {$waktu}) AS INTEGER)" : "HOUR({$waktu})";
        $m = $this->item($lapakId, $tanggal)->groupByRaw($ekspr)
            ->selectRaw("{$ekspr} AS j, COUNT(DISTINCT pl.id) AS n")->pluck('n', 'j');

        $buka  = Carbon::parse($kantin->jam_buka ?? '07:00');
        $tutup = Carbon::parse($kantin->jam_tutup ?? '16:00');
        $jam   = $m->keys()->push($buka->hour, $tutup->hour);

        $seri = [];
        foreach (range((int) $jam->min(), (int) $jam->max()) as $j) {
            $seri[] = ['jam' => sprintf('%02d', $j), 'n' => (int) $m->get($j, 0)];
        }

        $maks = collect($seri)->max('n');
        $puncak = $maks > 0 ? (int) collect($seri)->firstWhere('n', $maks)['jam'] : null;

        return [
            'seri' => $seri, 'maks' => (int) $maks,
            'puncak' => $puncak === null ? null : sprintf('%02d.00 – %02d.00', $puncak, $puncak + 1),
            'puncakJam' => $puncak,
            'buka' => $buka->format('H.i'), 'tutup' => $tutup->format('H.i'),
        ];
    }

    private function baris(object $r): array
    {
        $sumber = $r->sumber === 'kasir' ? ['Kasir', 'kasir']
            : ($r->jenis === 'grup' ? ['Grup'.($r->nomor_meja ? " (Meja {$r->nomor_meja})" : ''), 'grup'] : ['Aplikasi', 'apl']);

        return [
            'id' => (int) $r->id, 'nomor' => $r->nomor_transaksi,
            'jam' => Carbon::parse($r->waktu)->format('H.i'),
            'pemesan' => $r->nama_pemesan ?: 'Pembeli',
            'sumber' => $sumber[0], 'kelas' => $sumber[1],
            'metode' => $r->m1 === $r->m2 ? ($r->m1 === 'qris' ? 'QRIS' : 'Tunai') : 'QRIS + Tunai',
            'qris' => $r->m1 === 'qris' && $r->m2 === 'qris',
            'total' => (int) $r->total,
        ];
    }

    private function aman(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}