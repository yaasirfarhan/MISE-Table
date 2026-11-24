<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Services\KasirService;
use App\Services\Pembayaran\MetodePembayaran;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PembayaranTunai;
use DomainException;
use Illuminate\Http\Request;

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

    // KasirService "disuntikkan" otomatis oleh Laravel lewat type-hint di parameter.
    public function store(Request $request, KasirService $kasir)
    {
        $data = $request->validate([
            'items'         => ['required', 'array', 'min:1'],
            'items.*'       => ['integer', 'min:1', 'max:99'],
            'nama_pemesan'  => ['nullable', 'string', 'max:100'],
            'metode'        => ['required', 'in:tunai,qris'],
            'uang_diterima' => ['nullable', 'required_if:metode,tunai', 'integer', 'min:0'],
        ], [
            'items.required'            => 'Pilih minimal satu menu.',
            'uang_diterima.required_if' => 'Isi uang yang diterima dari pembeli.',
        ]);

        // Sementara: halaman QR dibuat di langkah berikutnya.
        if ($data['metode'] === 'qris') {
            return back()->withInput()->withErrors(['kasir' => 'Pembayaran QRIS di kasir sedang dikerjakan.']);
        }

        try {
            $pesanan = $kasir->buatPesanan(
                $this->lapakAktif(),
                $request->user(),
                $data['items'],
                $this->pilihMetode($data),
                $data['nama_pemesan'] ?? null,
            );
        } catch (DomainException $e) {
            // Stok kurang, menu tidak tersedia, uang kurang, dll.
            return back()->withInput()->withErrors(['kasir' => $e->getMessage()]);
        }

        return redirect()->route('penjual.kasir.index')->with('struk', [
            'nomor_transaksi' => $pesanan->nomor_transaksi,
            'nomor_antrean'   => $pesanan->nomor_antrean,
            'kode_ambil'      => $pesanan->bagianLapak->first()->kode_ambil,
            'total'           => $pesanan->total,
            'kembalian'       => $pesanan->pembayaran->first()->kembalian,
        ]);
    }

    // Satu-satunya tempat yang memilih class pembayaran.
    // Setelah objek dibuat, KasirService tidak pernah lagi bertanya "ini tunai atau QRIS?".
    private function pilihMetode(array $data): MetodePembayaran
    {
        return match ($data['metode']) {
            'tunai' => new PembayaranTunai((int) $data['uang_diterima']),
            'qris'  => new PembayaranQris(),
        };
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}