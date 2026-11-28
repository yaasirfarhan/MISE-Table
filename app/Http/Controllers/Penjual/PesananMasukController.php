<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Models\PesananLapak;
use App\Services\PesananStatusService;
use DomainException;
use Illuminate\Http\Request;

// P-01 Pesanan masuk: papan kanban Diterima → Dimasak → Siap.
// Semua aturan perubahan status ada di PesananStatusService; controller ini hanya meneruskan.
class PesananMasukController extends Controller
{
    // Urutan kolom kanban.
    private const KOLOM = [
        PesananLapak::STATUS_DITERIMA,
        PesananLapak::STATUS_DIMASAK,
        PesananLapak::STATUS_SIAP,
    ];

    public function index()
    {
        $lapak = $this->lapakAktif();

        $pesanan = PesananLapak::with(['pesanan', 'item'])
            ->where('lapak_id', $lapak->id)
            ->whereIn('status', self::KOLOM)
            ->orderBy('diterima_pada') // yang paling lama menunggu di atas
            ->get()
            ->groupBy('status');

        return view('penjual.pesanan.index', [
            'lapak'       => $lapak,
            'kolom'       => self::KOLOM,
            'pesanan'     => $pesanan,
            'jumlahAktif' => $pesanan->flatten()->count(),
        ]);
    }

    // Diterima → Dimasak, atau Dimasak → Siap.
    // Siap → Selesai TIDAK lewat sini, tapi lewat pindai QR / kode ambil (P-02).
    public function majukan(PesananLapak $bagian, PesananStatusService $status)
    {
        $this->pastikanMilikSendiri($bagian);

        if ($bagian->status === PesananLapak::STATUS_SIAP) {
            return back()->withErrors(['pesanan' => 'Pesanan siap diselesaikan dengan memindai QR pelanggan.']);
        }

        try {
            $baru = $status->majukan($bagian);
        } catch (DomainException $e) {
            return back()->withErrors(['pesanan' => $e->getMessage()]);
        }

        $antrean = $bagian->pesanan->nomor_antrean;
        $pesan = $baru->status === PesananLapak::STATUS_DIMASAK
            ? "Pesanan #{$antrean} mulai dimasak."
            : "Pesanan #{$antrean} siap diambil.";

        return back()->with('pesan', $pesan);
    }

    public function batal(Request $request, PesananLapak $bagian, PesananStatusService $status)
    {
        $this->pastikanMilikSendiri($bagian);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:200'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        // Sesuai desain: pembatalan hanya untuk pesanan yang belum mulai dimasak.
        if ($bagian->status !== PesananLapak::STATUS_DITERIMA) {
            return back()->withErrors(['pesanan' => 'Pesanan yang sudah dimasak tidak bisa dibatalkan dari sini.']);
        }

        try {
            $status->batalkan($bagian, $data['alasan']);
        } catch (DomainException $e) {
            return back()->withErrors(['pesanan' => $e->getMessage()]);
        }

        return back()->with('pesan', "Pesanan #{$bagian->pesanan->nomor_antrean} dibatalkan. Stok sudah dikembalikan.");
    }

    // Penjual hanya boleh mengubah pesanan untuk lapaknya sendiri.
    private function pastikanMilikSendiri(PesananLapak $bagian): void
    {
        abort_unless($bagian->lapak_id === $this->lapakAktif()->id, 403);
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}
