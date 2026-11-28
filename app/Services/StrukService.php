<?php

namespace App\Services;

use App\Mail\StrukPesanan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Menyusun struk (cetak 58 mm dan email) dan mengirim email lewat queue. */
class StrukService
{
    private const AKTIF = ['diterima', 'dimasak', 'siap', 'selesai'];

    /** Struk satu bagian lapak untuk dicetak penjual. 404 jika tidak ada, 403 jika bukan lapaknya. */
    public function untukPenjual(int $pesananLapakId, User $user): array
    {
        $bagian = DB::table('pesanan_lapak as pl')->join('lapak as l', 'l.id', '=', 'pl.lapak_id')
            ->where('pl.id', $pesananLapakId)->first(['pl.pesanan_id', 'pl.lapak_id', 'l.penjual_id']);

        abort_if(! $bagian, 404);
        abort_unless((int) $bagian->penjual_id === $user->id, 403);

        $s = $this->susun((int) $bagian->pesanan_id, (int) $bagian->lapak_id);
        $s['bagian'][0]['qr'] = $this->qrSvg($s['bagian'][0]['kode']);
        $s['punyaEmail'] = filled($s['email']);
        unset($s['email'], $s['token']);   // penjual tidak melihat email dan token pelanggan

        return $s;
    }

    /** Susun isi struk. $lapakId null = semua bagian pesanan (untuk email pelanggan). */
    public function susun(int $pesananId, ?int $lapakId = null): array
    {
        $p = DB::table('pesanan as p')->join('kantin as k', 'k.id', '=', 'p.kantin_id')->where('p.id', $pesananId)
            ->first(['p.id', 'p.nomor_transaksi', 'p.nomor_antrean', 'p.nama_pemesan', 'p.email_pemesan', 'p.token_akses',
                'p.sumber', 'p.diteruskan_pada', 'p.created_at', 'k.nama as kantin', 'k.lokasi']);
        abort_if(! $p, 404);

        $bagian = DB::table('pesanan_lapak as pl')->join('lapak as l', 'l.id', '=', 'pl.lapak_id')
            ->where('pl.pesanan_id', $pesananId)->whereIn('pl.status', self::AKTIF)
            ->when($lapakId, fn ($q) => $q->where('pl.lapak_id', $lapakId))
            ->orderBy('l.nomor')->get(['pl.id', 'pl.kode_ambil', 'l.nomor', 'l.nama']);
        abort_if($bagian->isEmpty(), 404);

        $item = DB::table('item_pesanan')->whereIn('pesanan_lapak_id', $bagian->pluck('id'))->where('dibatalkan', false)
            ->get(['pesanan_lapak_id', 'nama_menu', 'harga_satuan', 'jumlah', 'subtotal'])->groupBy('pesanan_lapak_id');

        $hasil = $bagian->map(function ($b) use ($item) {
            $baris = ($item[$b->id] ?? collect())->map(fn ($i) => [
                'nama' => $i->nama_menu, 'harga' => (int) $i->harga_satuan, 'jumlah' => (int) $i->jumlah, 'subtotal' => (int) $i->subtotal,
            ])->values()->all();

            return ['lapak' => "Lapak {$b->nomor} · {$b->nama}", 'kode' => $b->kode_ambil, 'item' => $baris,
                'subtotal' => array_sum(array_column($baris, 'subtotal'))];
        })->values()->all();

        $total = array_sum(array_column($hasil, 'subtotal'));
        $bayar = DB::table('pembayaran')->where('pesanan_id', $pesananId)->where('status', 'lunas')
            ->get(['metode', 'jumlah', 'uang_diterima', 'kembalian']);
        $label = ['qris' => 'QRIS', 'tunai' => 'Tunai'];
        $metode = $bayar->pluck('metode')->unique()->map(fn ($m) => $label[$m] ?? $m)->implode(' + ');

        // Uang diterima & kembalian hanya untuk tunai tunggal yang nilainya sama dengan struk
        $t = $bayar->first();
        $tunai = $bayar->count() === 1 && $t->metode === 'tunai' && $t->uang_diterima !== null && (int) $t->jumlah === $total
            ? ['diterima' => (int) $t->uang_diterima, 'kembalian' => (int) $t->kembalian] : null;

        return [
            'pesananId' => $pesananId, 'kantin' => $p->kantin, 'lokasi' => $p->lokasi, 'sumber' => $p->sumber,
            'nomor' => $p->nomor_transaksi, 'antrean' => $p->nomor_antrean,
            'waktu' => Carbon::parse($p->diteruskan_pada ?? $p->created_at)->format('d/m/Y H:i'),
            'pemesan' => $p->nama_pemesan ?: 'Pembeli',
            'email' => $p->email_pemesan, 'token' => $p->token_akses,
            'bagian' => $hasil, 'total' => $total, 'metode' => $metode ?: '-', 'tunai' => $tunai, 'lunas' => $bayar->isNotEmpty(),
        ];
    }

    /** Kirim email struk lewat queue. Kegagalan tidak pernah membatalkan transaksi. */
    public function kirimEmail(int $pesananId): bool
    {
        try {
            $s = $this->susun($pesananId);
            if (blank($s['email'])) {
                return false;
            }

            Mail::to($s['email'])->queue(new StrukPesanan($s));
            DB::table('pembayaran')->where('pesanan_id', $pesananId)->where('status', 'lunas')->update(['email_terkirim_pada' => now()]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Dipanggil alur pembayaran (webhook QRIS / kasir) setelah lunas; tidak mengirim dua kali. */
    public function kirimSetelahLunas(int $pesananId): void
    {
        $sudah = DB::table('pembayaran')->where('pesanan_id', $pesananId)->where('status', 'lunas')->whereNotNull('email_terkirim_pada')->exists();

        if (! $sudah) {
            $this->kirimEmail($pesananId);
        }
    }

    /** QR dari kode ambil, digambar ulang di server. Butuh: composer require simplesoftwareio/simple-qrcode */
    private function qrSvg(string $kode): ?string
    {
        $kelas = '\SimpleSoftwareIO\QrCode\Facades\QrCode';
        if (! class_exists($kelas)) {
            return null;
        }

        try {
            return preg_replace('/^<\?xml.*?\?>\s*/s', '', (string) $kelas::format('svg')->size(120)->margin(0)->generate($kode));
        } catch (\Throwable) {
            return null;
        }
    }
}