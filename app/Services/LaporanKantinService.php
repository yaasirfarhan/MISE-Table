<?php

namespace App\Services;

use App\Models\Kantin;
use App\Models\Lapak;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sumber data tunggal A-02: ringkasan, grafik, tabel, dan CSV memakai query & periode yang sama.
 * Penjualan = item_pesanan aktif pada pesanan yang sudah diteruskan, sehingga:
 *  - nilai lintas lapak dialokasikan per item lapak (tidak dobel),
 *  - pesanan grup dihitung 1 kali (dihitung dari tabel pesanan, bukan dari pembayaran anggota),
 *  - pesanan/bagian yang batal tidak ikut.
 * Item dan pembayaran TIDAK pernah di-join dalam satu query (mencegah baris menggandakan nilai).
 */
class LaporanKantinService
{
    public const PERIODE = ['hari-ini' => 1, '7-hari' => 7, '30-hari' => 30];

    private const STATUS_AKTIF = ['diterima', 'dimasak', 'siap', 'selesai'];

    public static function periode(mixed $p): string
    {
        return is_string($p) && array_key_exists($p, self::PERIODE) ? $p : '7-hari';
    }

    public function data(Kantin $kantin, string $periode): array
    {
        [$dari, $sampai, $hari] = $this->rentang($periode);
        $kid = $kantin->id;
        $d = $dari->toDateString();
        $s = $sampai->toDateString();

        $total = (int) $this->itemAktif($kid, $d, $s)->sum('ip.subtotal');
        $lalu  = (int) $this->itemAktif($kid, $dari->copy()->subDays($hari)->toDateString(), $dari->copy()->subDay()->toDateString())->sum('ip.subtotal');

        $p = DB::table('pesanan')->where('kantin_id', $kid)->where('status', 'diteruskan')
            ->whereBetween('tanggal', [$d, $s])
            ->selectRaw("COUNT(*) AS jumlah, COALESCE(SUM(jenis = 'grup'), 0) AS grup")->first();
        $jumlah = (int) $p->jumlah;
        $grup   = (int) $p->grup;

        $bayar = DB::table('pembayaran as b')->join('pesanan as p', 'p.id', '=', 'b.pesanan_id')
            ->where('p.kantin_id', $kid)->where('p.status', 'diteruskan')->where('b.status', 'lunas')
            ->whereBetween('p.tanggal', [$d, $s])
            ->groupBy('b.metode')->selectRaw('b.metode, SUM(b.jumlah) AS total')->pluck('total', 'metode');

        $lapak  = Lapak::query()->where('kantin_id', $kid)->orderBy('nomor')->get(['id', 'nomor', 'nama', 'status']);
        $omzet  = $this->itemAktif($kid, $d, $s)->groupBy('l.id')->selectRaw('l.id, SUM(ip.subtotal) AS total')->pluck('total', 'id');
        $urutan = $lapak->map(fn ($l) => ['id' => $l->id, 'nomor' => $l->nomor, 'nama' => $l->nama, 'omzet' => (int) $omzet->get($l->id, 0)])
            ->sortByDesc('omzet')->values()->all();

        return [
            'dari' => $dari, 'sampai' => $sampai, 'hari' => $hari,
            'total' => $total,
            'selisih' => $lalu > 0 ? round(($total - $lalu) / $lalu * 100, 1) : null,
            'pesanan' => $jumlah,
            'rata' => (int) round($jumlah / $hari),
            'grup' => $grup,
            'persenGrup' => $jumlah > 0 ? (int) round($grup / $jumlah * 100) : 0,
            'lapakBuka' => $lapak->where('status', 'buka')->count(),
            'lapakTotal' => $lapak->count(),
            'qris' => (int) $bayar->get('qris', 0),
            'tunai' => (int) $bayar->get('tunai', 0),
            'seri' => $hari === 1 ? $this->perJam($kantin, $d) : $this->perHari($kid, $d, $s),
            'peringkat' => $urutan,
        ];
    }

    /** Baris CSV (tanpa email/token) dengan sumber & periode yang sama dengan halaman. */
    public function csv(Kantin $kantin, string $periode): array
    {
        $x = $this->data($kantin, $periode);
        $d = $x['dari']->toDateString();
        $s = $x['sampai']->toDateString();

        $baris = [['Tanggal', 'Nomor lapak', 'Nama lapak', 'Jumlah item', 'Omzet']];
        $rinci = $this->itemAktif($kantin->id, $d, $s)
            ->groupBy('p.tanggal', 'l.id', 'l.nomor', 'l.nama')->orderBy('p.tanggal')->orderBy('l.nomor')
            ->selectRaw('p.tanggal, l.nomor, l.nama, SUM(ip.jumlah) AS item, SUM(ip.subtotal) AS omzet')->get();

        foreach ($rinci as $r) {
            $baris[] = [$r->tanggal, $r->nomor, $r->nama, (int) $r->item, (int) $r->omzet];
        }

        array_push($baris, [], ['Ringkasan', "{$d} s/d {$s}"], ['Total penjualan', $x['total']], ['Jumlah pesanan', $x['pesanan']],
            ['Pesanan grup', $x['grup']], ['Pembayaran QRIS', $x['qris']], ['Pembayaran tunai', $x['tunai']]);

        return array_map(fn ($b) => array_map(fn ($v) => $this->aman($v), $b), $baris);
    }

    private function itemAktif(int $kid, string $dari, string $sampai): Builder
    {
        return DB::table('item_pesanan as ip')
            ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
            ->join('pesanan as p', 'p.id', '=', 'pl.pesanan_id')
            ->join('lapak as l', 'l.id', '=', 'pl.lapak_id')
            ->where('p.kantin_id', $kid)
            ->where('p.status', 'diteruskan')
            ->whereIn('pl.status', self::STATUS_AKTIF)
            ->where('ip.dibatalkan', false)
            ->whereBetween('p.tanggal', [$dari, $sampai]);
    }

    private function perHari(int $kid, string $d, string $s): array
    {
        $m = $this->itemAktif($kid, $d, $s)->groupByRaw('DATE(p.tanggal)')
            ->selectRaw('DATE(p.tanggal) AS k, SUM(ip.subtotal) AS total')->pluck('total', 'k');

        $seri = [];
        foreach (\Carbon\CarbonPeriod::create($d, $s) as $t) {
            $seri[] = [
                'label' => $t->locale('id')->isoFormat('ddd'), 'sub' => $t->locale('id')->isoFormat('D MMM'),
                'nilai' => (int) $m->get($t->toDateString(), 0), 'sekarang' => $t->isToday(),
            ];
        }

        return $seri;
    }

    private function perJam(Kantin $kantin, string $tanggal): array
    {
        $ekspr = 'HOUR(COALESCE(p.diteruskan_pada, p.created_at))';
        $m = $this->itemAktif($kantin->id, $tanggal, $tanggal)->groupByRaw($ekspr)
            ->selectRaw("{$ekspr} AS k, SUM(ip.subtotal) AS total")->pluck('total', 'k');

        $buka  = (int) Carbon::parse($kantin->jam_buka ?? '07:00')->format('H');
        $tutup = (int) Carbon::parse($kantin->jam_tutup ?? '16:00')->format('H');
        $jam   = $m->keys()->push($buka, $tutup);

        $seri = [];
        foreach (range((int) $jam->min(), (int) $jam->max()) as $j) {
            $seri[] = ['label' => sprintf('%02d:00', $j), 'sub' => '', 'nilai' => (int) $m->get($j, 0), 'sekarang' => $j === now()->hour];
        }

        return $seri;
    }

    private function rentang(string $periode): array
    {
        $hari   = self::PERIODE[$periode];
        $sampai = Carbon::today();

        return [$sampai->copy()->subDays($hari - 1), $sampai, $hari];
    }

    /** Cegah CSV injection (sel diawali = + - @). */
    private function aman(mixed $v): string
    {
        $v = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}