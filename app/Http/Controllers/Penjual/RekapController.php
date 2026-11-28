<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Services\RekapHarianService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

// [Tugas 5] P-05 Rekap harian penjual. Semua angka dihitung RekapHarianService;
// controller hanya membaca filter (tanggal, cari, halaman) dan memilih tampilan.
class RekapController extends Controller
{
    public function index(Request $request, RekapHarianService $rekap)
    {
        $lapak = $this->lapakAktif();
        $tanggal = RekapHarianService::tanggal($request->query('tanggal'));
        $cari = trim((string) $request->query('cari', ''));

        $d = $rekap->data($lapak, $tanggal);

        // Pencarian hanya menyaring TABEL; kartu ringkasan tetap untuk seluruh hari.
        $daftar = $d['transaksi'];
        if ($cari !== '') {
            $kata = mb_strtolower($cari);
            $daftar = $daftar->filter(fn ($t) => str_contains(mb_strtolower($t['nomor'] . ' ' . $t['pemesan'] . ' ' . $t['kode']), $kata));
        }

        $halaman = max(1, $request->integer('halaman', 1));
        $transaksi = new LengthAwarePaginator(
            $daftar->forPage($halaman, RekapHarianService::PER_HALAMAN)->values(),
            $daftar->count(),
            RekapHarianService::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'pageName' => 'halaman', 'query' => $request->query()],
        );

        return view('penjual.rekap.index', compact('lapak', 'd', 'cari', 'transaksi'));
    }

    public function unduh(Request $request, RekapHarianService $rekap)
    {
        $lapak = $this->lapakAktif();
        $tanggal = RekapHarianService::tanggal($request->query('tanggal'));
        $baris = $rekap->csv($lapak, $tanggal);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            foreach ($baris as $b) {
                fputcsv($out, $b, ',', '"', '');
            }
            fclose($out);
        }, "rekap-lapak-{$lapak->nomor}-{$tanggal->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}
