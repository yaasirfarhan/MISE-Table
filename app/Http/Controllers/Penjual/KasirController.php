<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\KasirService;
use App\Services\Pembayaran\MetodePembayaran;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PembayaranTunai;
use App\Services\StrukService;
use DomainException;
use Illuminate\Http\Request;
use RuntimeException;

class KasirController extends Controller
{
    public function index()
    {
        $lapak = $this->lapakAktif();
        $menu = $lapak->menu()->orderBy('nama')->get();

        return view('penjual.kasir.index', [
            'lapak'          => $lapak,
            'menu'           => $menu,
            'daftarKategori' => $menu->pluck('kategori')->filter()->unique()->sort()->values(),
        ]);
    }

    public function store(Request $request, KasirService $kasir)
    {
        $data = $request->validate([
            'items'         => ['required', 'array', 'min:1'],
            'items.*'       => ['integer', 'min:1', 'max:99'],
            'nama_pemesan'  => ['nullable', 'string', 'max:100'],
            'email_pemesan' => ['nullable', 'email', 'max:255'],
            'metode'        => ['required', 'in:tunai,qris'],
            'uang_diterima' => ['nullable', 'required_if:metode,tunai', 'integer', 'min:0'],
        ], [
            'items.required'            => 'Pilih minimal satu menu.',
            'uang_diterima.required_if' => 'Isi uang yang diterima dari pembeli.',
            'email_pemesan.email'       => 'Format email pembeli tidak valid.',
        ]);

        try {
            $metode = $this->pilihMetode($data);
            $pesanan = $kasir->buatPesanan(
                $this->lapakAktif(),
                $request->user(),
                $data['items'],
                $metode,
                $data['nama_pemesan'] ?? null,
                $data['email_pemesan'] ?? null,
            );
        } catch (DomainException $e) {
            // Stok kurang, menu tidak tersedia, uang kurang, dll.
            return back()->withInput()->withErrors(['kasir' => $e->getMessage()]);
        } catch (RuntimeException $e) {
            // Midtrans tidak bisa dihubungi / key belum diisi. Transaksi DB sudah dibatalkan.
            return back()->withInput()->withErrors(['kasir' => 'QRIS gagal dibuat. ' . $e->getMessage()]);
        }

        $pembayaran = $pesanan->pembayaran->first();

        // Belum lunas (QRIS) → tampilkan QR. Sudah lunas (tunai) → kembali ke kasir.
        if ($pembayaran->status === Pembayaran::STATUS_MENUNGGU) {
            return redirect()
                ->route('penjual.kasir.qris', $pembayaran)
                ->with('url_simulator', $metode instanceof PembayaranQris && app()->isLocal() ? $metode->urlGambarQr() : null);
        }

        return $this->keStruk($pesanan);
    }

    public function qris(Pembayaran $pembayaran, KasirService $kasir)
    {
        $this->pastikanMilikLapak($pembayaran);

        // Waktu sudah habis tapi DB belum tahu → tanya Midtrans dulu.
        if ($pembayaran->status === Pembayaran::STATUS_MENUNGGU && $pembayaran->batas_bayar?->isPast()) {
            return $this->cekQris($pembayaran, $kasir);
        }

        return match ($pembayaran->status) {
            Pembayaran::STATUS_MENUNGGU => view('penjual.kasir.qris', [
                'pembayaran' => $pembayaran->load('pesanan.bagianLapak.item'),
            ]),
            Pembayaran::STATUS_LUNAS => redirect()->route('penjual.struk.show', [
                $pembayaran->pesanan->bagianLapak()->where('lapak_id', $this->lapakAktif()->id)->firstOrFail(),
                'dari' => 'kasir',
            ]),
            default => redirect()
                ->route('penjual.kasir.index')
                ->withErrors(['kasir' => "QRIS {$pembayaran->pesanan->nomor_transaksi} sudah {$pembayaran->status}."]),
        };
    }

    public function cekQris(Pembayaran $pembayaran, KasirService $kasir)
    {
        $this->pastikanMilikLapak($pembayaran);

        try {
            $pesanan = $kasir->periksaQris($pembayaran, new PembayaranQris());
        } catch (RuntimeException $e) {
            return back()->withErrors(['kasir' => 'Tidak bisa menghubungi Midtrans. ' . $e->getMessage()]);
        }

        return match ($pembayaran->status) {
            Pembayaran::STATUS_LUNAS => $this->keStruk($pesanan),
            Pembayaran::STATUS_MENUNGGU => back()
                ->with('info', 'Belum ada pembayaran masuk. Cek lagi setelah pembeli selesai membayar.'),
            default => redirect()
                ->route('penjual.kasir.index')
                ->withErrors(['kasir' => "QRIS {$pesanan->nomor_transaksi} berstatus {$pembayaran->status}. Buat pesanan ulang bila perlu."]),
        };
    }

    // Satu-satunya tempat yang memilih class pembayaran.
    private function pilihMetode(array $data): MetodePembayaran
    {
        return match ($data['metode']) {
            'tunai' => new PembayaranTunai((int) $data['uang_diterima']),
            'qris'  => new PembayaranQris(),
        };
    }

    // Pesanan lunas → kirim struk email (kalau ada email) lalu buka P-06 dan langsung cetak.
    // Dipanggil SETELAH transaksi database selesai: gagal email/cetak tidak membatalkan pesanan.
    private function keStruk(Pesanan $pesanan)
    {
        $pembayaran = $pesanan->pembayaran->first();
        $terkirim = app(StrukService::class)->kirimEmail($pembayaran);

        $pesan = "Pesanan #{$pesanan->nomor_antrean} tersimpan dan diteruskan ke dapur."
            . ($terkirim ? ' Struk dikirim ke email pembeli.' : '');

        return redirect()
            ->route('penjual.struk.show', [$pesanan->bagianLapak->first(), 'dari' => 'kasir', 'cetak' => 1])
            ->with('pesan', $pesan)
            ->with('struk', $this->dataStruk($pesanan));
    }

    private function dataStruk(Pesanan $pesanan): array
    {
        return [
            'nomor_transaksi' => $pesanan->nomor_transaksi,
            'nomor_antrean'   => $pesanan->nomor_antrean,
            'kode_ambil'      => $pesanan->bagianLapak->first()->kode_ambil,
            'total'           => $pesanan->total,
            'kembalian'       => $pesanan->pembayaran->first()->kembalian,
        ];
    }

    // Penjual lain tidak boleh membuka / mengecek QRIS lapak ini.
    private function pastikanMilikLapak(Pembayaran $pembayaran): void
    {
        $milikSaya = $pembayaran->pesanan->bagianLapak()
            ->where('lapak_id', $this->lapakAktif()->id)
            ->exists();

        abort_unless($milikSaya, 403);
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}