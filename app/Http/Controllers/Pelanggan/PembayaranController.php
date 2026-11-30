<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\AnggotaGrup;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Grup\GrupService;
use App\Services\Grup\SplitBillService;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PenyelesaianPesanan;
use App\Services\PesananSaya;
use App\Support\QrSvg;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * [DANI · Tugas 3 · M-07] Pembayaran QRIS untuk pesanan solo DAN grup (PRD 6, M-07).
 *
 * Akses lewat token pesanan (64 karakter). Pada grup, anggota dikenali dari cookie token
 * perangkatnya, sehingga setiap anggota melihat tagihannya sendiri.
 *
 * Pelanggan tidak pernah bisa menandai lunas sendiri: tombol "Cek status" hanya meminta
 * server bertanya ke Midtrans (PRD 8.1).
 */
class PembayaranController extends Controller
{
    public function __construct(
        private readonly PenyelesaianPesanan $penyelesaian,
        private readonly SplitBillService $splitBill,
    ) {
    }

    public function show(Request $request, string $token)
    {
        $pesanan = $this->pesanan($token);
        app(PesananSaya::class)->ingat($token); // muncul di daftar "Pesanan aktif" beranda
        $this->penyelesaian->selesaikan($pesanan); // batas lewat → putuskan dulu
        $pesanan->refresh();

        if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_BAYAR) {
            return redirect()->route('pembayaran.hasil', $token);
        }

        $saya = $this->anggotaSaya($request, $pesanan);
        $tagihan = $this->tagihanYangDibayar($request, $pesanan, $saya);
        $galatQris = null;

        // QRIS baru dibuat saat tagihan pertama kali dibuka (bukan saat checkout), supaya
        // anggota grup yang tidak membuka halaman tidak membuat transaksi Midtrans sia-sia.
        if ($tagihan && $tagihan->status === Pembayaran::STATUS_MENUNGGU && ! $tagihan->qris_string) {
            try {
                (new PembayaranQris())->tagih($tagihan);
            } catch (RuntimeException $e) {
                $galatQris = 'QRIS belum bisa dibuat. ' . $e->getMessage() . ' Coba muat ulang halaman.';
            }
        }

        $semua = $pesanan->pembayaran()->with(['anggota', 'pembayar'])->orderBy('id')->get();
        $grup = $pesanan->keranjangGrup?->loadMissing('kantin');

        return view('pelanggan.pembayaran', [
            'pesanan'   => $pesanan,
            'token'     => $token,
            'saya'      => $saya,
            'tagihan'   => $tagihan?->fresh(['anggota']),
            'semua'     => $semua,
            'item'      => $this->itemTagihan($pesanan, $tagihan),
            'qr'        => $tagihan?->fresh()->qris_string ? QrSvg::dari($tagihan->fresh()->qris_string, 260) : null,
            'galatQris' => $galatQris,
            'batas'     => $pesanan->batas_bayar ?? $semua->max('batas_bayar'),
            'bisaTalangi' => $grup && $saya?->adalah_pembuat && $this->splitBill->talanganTersedia($grup),
            // Hanya di Sandbox: URL gambar QR untuk ditempel di simulator QRIS Midtrans.
            'simulator' => ! config('services.midtrans.is_production') && $tagihan?->midtrans_transaction_id
                ? (\Illuminate\Support\Facades\Cache::get("qris_url_{$tagihan->id}")
                    ?? "https://api.sandbox.midtrans.com/v2/qris/{$tagihan->midtrans_transaction_id}/qr-code")
                : null,
        ]);
    }

    // Dipanggil JavaScript tiap 5 detik. Hanya membaca database (webhook yang memperbaruinya),
    // ditambah memutuskan pesanan bila batas bayar sudah lewat.
    public function status(Request $request, string $token): JsonResponse
    {
        $pesanan = $this->pesanan($token);
        $this->penyelesaian->selesaikan($pesanan);
        $pesanan->refresh();

        return response()->json([
            'selesai' => $pesanan->status !== Pesanan::STATUS_MENUNGGU_BAYAR,
            'tujuan'  => route('pesanan.show', $token),
            'tagihan' => $pesanan->pembayaran()->pluck('status', 'id'),
        ])->header('Cache-Control', 'no-store');
    }

    // Tombol "Cek status pembayaran": server bertanya ke Midtrans untuk tagihan yang masih menunggu.
    public function cek(string $token): RedirectResponse
    {
        $pesanan = $this->pesanan($token);

        try {
            $qris = new PembayaranQris();
            foreach ($pesanan->pembayaran()->where('status', Pembayaran::STATUS_MENUNGGU)->whereNotNull('midtrans_order_id')->get() as $t) {
                $this->penyelesaian->catatHasil($t, $qris->statusMidtrans($t));
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['bayar' => 'Belum bisa menghubungi Midtrans. ' . $e->getMessage()]);
        }

        // Hasil pengecekan selalu ditampilkan di halaman tersendiri (lunas / belum / dibatalkan).
        return redirect()->route('pembayaran.hasil', array_filter([$token, 'tagihan' => request()->integer('tagihan') ?: null]));
    }

    // Halaman hasil setelah "Cek status pembayaran" (atau saat pesanan sudah diputuskan).
    public function hasil(Request $request, string $token)
    {
        $pesanan = $this->pesanan($token);
        $this->penyelesaian->selesaikan($pesanan);
        $pesanan->refresh();

        $saya = $this->anggotaSaya($request, $pesanan);
        $tagihan = $this->tagihanYangDibayar($request, $pesanan, $saya);
        $semua = $pesanan->pembayaran()->with(['anggota', 'pembayar'])->orderBy('id')->get();

        $keadaan = match (true) {
            $pesanan->status === Pesanan::STATUS_DITERUSKAN => 'berhasil',
            $pesanan->status === Pesanan::STATUS_BATAL => 'batal',
            $tagihan?->status === Pembayaran::STATUS_LUNAS => 'menunggu_lain',
            default => 'belum',
        };

        return view('pelanggan.pembayaran-hasil', compact('pesanan', 'token', 'saya', 'tagihan', 'semua', 'keadaan'));
    }

    // Talangan: pembuat grup mengambil alih pembayaran tagihan anggota lain (QR-nya tampil di perangkat pembuat).
    public function talangi(Request $request, string $token, int $tagihan): RedirectResponse
    {
        $pesanan = $this->pesanan($token);
        $saya = $this->anggotaSaya($request, $pesanan);
        abort_unless($saya, 403);

        $t = $pesanan->pembayaran()->whereKey($tagihan)->firstOrFail();

        try {
            $this->splitBill->talangi($t, $saya);
        } catch (DomainException $e) {
            return back()->withErrors(['bayar' => $e->getMessage()]);
        }

        return redirect()->route('pembayaran.show', [$token, 'tagihan' => $t->id])
            ->with('info', "Kamu menalangi bagian {$t->anggota?->nama}. Bayar QR di bawah ini.");
    }

    // Batalkan bagianku: hanya sebelum lunas dan belum ditalangi.
    public function batal(Request $request, string $token): RedirectResponse
    {
        $pesanan = $this->pesanan($token);
        $saya = $this->anggotaSaya($request, $pesanan);
        abort_unless($saya, 403);

        try {
            $this->splitBill->batalkanBagian($pesanan, $saya, $this->qrisAtauNull());
        } catch (DomainException $e) {
            return back()->withErrors(['bayar' => $e->getMessage()]);
        }

        $pesanan->refresh();

        return redirect()->route($pesanan->status === Pesanan::STATUS_MENUNGGU_BAYAR ? 'pembayaran.show' : 'pesanan.show', $token)
            ->with('info', 'Bagianmu sudah dibatalkan dan tidak akan ditagih.');
    }

    private function pesanan(string $token): Pesanan
    {
        return Pesanan::with('keranjangGrup')->where('token_akses', $token)->where('sumber', Pesanan::SUMBER_ONLINE)->firstOrFail();
    }

    // Grup: anggota dari cookie perangkat. Solo: null (pemegang token = pemesan).
    private function anggotaSaya(Request $request, Pesanan $pesanan): ?AnggotaGrup
    {
        $grup = $pesanan->keranjangGrup;
        if (! $grup) {
            return null;
        }

        $token = $request->cookie(GrupService::namaCookie($grup->kode));

        return is_string($token) && strlen($token) === 64
            ? $grup->anggota()->where('token', $token)->first()
            : null;
    }

    // Tagihan yang QR-nya ditampilkan:
    //  - solo: satu-satunya tagihan,
    //  - grup: tagihan milik anggota ini, atau ?tagihan=id yang sedang ia talangi.
    private function tagihanYangDibayar(Request $request, Pesanan $pesanan, ?AnggotaGrup $saya): ?Pembayaran
    {
        if (! $pesanan->keranjangGrup) {
            return $pesanan->pembayaran()->orderBy('id')->first();
        }
        if (! $saya) {
            return null;
        }

        $pilihan = $request->integer('tagihan');
        if ($pilihan) {
            $t = $pesanan->pembayaran()->whereKey($pilihan)->where('dibayar_oleh_anggota_id', $saya->id)->first();
            if ($t) {
                return $t;
            }
        }

        $milik = $pesanan->pembayaran()->where('anggota_grup_id', $saya->id)->first();

        // Tagihan yang ditalangi pembuat tidak dibayar lagi oleh pemiliknya.
        return $milik && $milik->dibayar_oleh_anggota_id && (int) $milik->dibayar_oleh_anggota_id !== (int) $saya->id ? null : $milik;
    }

    private function itemTagihan(Pesanan $pesanan, ?Pembayaran $tagihan)
    {
        return $pesanan->bagianLapak()->with('lapak', 'item')->get()
            ->flatMap(fn ($b) => $b->item->map(fn ($i) => (object) [
                'nama' => $i->nama_menu, 'jumlah' => $i->jumlah, 'subtotal' => $i->subtotal, 'catatan' => $i->catatan,
                'lapak' => "Lapak {$b->lapak->nomor}", 'anggota' => $i->anggota_grup_id, 'batal' => $i->dibatalkan,
            ]))
            ->when($tagihan?->anggota_grup_id, fn ($c) => $c->where('anggota', $tagihan->anggota_grup_id))
            ->values();
    }

    private function qrisAtauNull(): ?PembayaranQris
    {
        try {
            return new PembayaranQris();
        } catch (RuntimeException) {
            return null; // server key kosong: pembatalan tetap jalan, QR lama mati sendiri saat batas habis
        }
    }
}
