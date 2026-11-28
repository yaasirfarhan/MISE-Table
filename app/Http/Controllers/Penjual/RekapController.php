<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Kantin;
use App\Models\Lapak;
use App\Services\RekapHarianService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class RekapController extends Controller
{
    public function index(Request $request, RekapHarianService $rekap)
    {
        [$lapak, $kantin] = $this->milik();
        $tanggal = $this->tanggal($request);
        $q = mb_substr(trim((string) $request->query('q')), 0, 60);

        return view('penjual.rekap', ['d' => $rekap->data($lapak, $kantin, $tanggal, $q), 'lapak' => $lapak, 'q' => $q]);
    }

    public function unduh(Request $request, RekapHarianService $rekap)
    {
        [$lapak, $kantin] = $this->milik();
        $tanggal = $this->tanggal($request);
        $baris = $rekap->csv($lapak, $kantin, $tanggal);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($baris as $b) {
                fputcsv($out, $b, ',', '"', '');
            }
            fclose($out);
        }, "rekap-lapak-{$lapak->nomor}-".str_replace('-', '', $tanggal).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function milik(): array
    {
        $lapak = Lapak::query()->where('penjual_id', Auth::id())->firstOrFail();
        Gate::authorize('lihat', $lapak);

        return [$lapak, Kantin::query()->findOrFail($lapak->kantin_id)];
    }

    private function tanggal(Request $request): string
    {
        $t = $request->query('tanggal');

        try {
            return Carbon::createFromFormat('!Y-m-d', is_string($t) ? $t : '')->toDateString();
        } catch (\Throwable) {
            return Carbon::today()->toDateString();
        }
    }
}