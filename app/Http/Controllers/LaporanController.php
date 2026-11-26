<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Lapak;
use App\Services\LaporanKantinService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

/** A-02 Laporan kantin (hanya pengelola, lewat LapakPolicy::kelola). */
class LaporanController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:kelola,'.Lapak::class];
    }

    public function index(Request $request, LaporanKantinService $laporan)
    {
        $periode = LaporanKantinService::periode($request->query('periode'));
        $kantin  = Kantin::query()->firstOrFail();

        return view('pengelola.laporan', [
            'periode' => $periode,
            'd'       => $laporan->data($kantin, $periode),
            'sorot'   => $request->integer('lapak'),   // dari menu "Lihat laporan lapak" di A-01
        ]);
    }

    public function unduh(Request $request, LaporanKantinService $laporan)
    {
        $periode = LaporanKantinService::periode($request->query('periode'));
        $baris   = $laporan->csv(Kantin::query()->firstOrFail(), $periode);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8

            foreach ($baris as $b) {
                fputcsv($out, $b, ',', '"', '');
            }
            fclose($out);
        }, "laporan-kantin-{$periode}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}