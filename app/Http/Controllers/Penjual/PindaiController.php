<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Models\PesananLapak;
use App\Services\PesananStatusService;
use App\Services\PindaiKodeService;
use DomainException;
use Illuminate\Http\Request;

// P-02 Pindai QR kode ambil.
// GET  /penjual/pindai?kode=XXXXXX  → hanya MEMERIKSA (aman diulang, tidak mengubah data)
// POST /penjual/pindai/{bagian}/serahkan → baru MENGUBAH status menjadi selesai
class PindaiController extends Controller
{
    public function index(Request $request, PindaiKodeService $pindai)
    {
        $lapak = $this->lapakAktif();
        $kode = PindaiKodeService::rapikan($request->query('kode'));

        [$hasil, $bagian] = $kode !== '' ? $pindai->periksa($kode, $lapak) : [null, null];

        return view('penjual.pindai.index', [
            'lapak'  => $lapak,
            'kode'   => $kode,
            'hasil'  => $hasil,
            'bagian' => $bagian,
        ]);
    }

    public function serahkan(PesananLapak $bagian, PesananStatusService $status)
    {
        abort_unless($bagian->lapak_id === $this->lapakAktif()->id, 403);

        try {
            $status->serahkan($bagian);
        } catch (DomainException $e) {
            // Tampilkan lagi hasil pemeriksaan kode ini, lengkap dengan alasannya.
            return redirect()
                ->route('penjual.pindai.index', ['kode' => $bagian->kode_ambil])
                ->withErrors(['pindai' => $e->getMessage()]);
        }

        $p = $bagian->pesanan;

        return redirect()
            ->route('penjual.pindai.index')
            ->with('pesan', "Pesanan #{$p->nomor_antrean}" . ($p->nama_pemesan ? " ({$p->nama_pemesan})" : '') . ' sudah diserahkan. Selesai.');
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}
