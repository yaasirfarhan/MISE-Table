<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Services\StrukService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** P-06 Struk cetak 58 mm: cetak lewat dialog browser, kirim email lewat queue. */
class StrukController extends Controller
{
    public function tampil(Request $request, int $pesananLapak, StrukService $struk)
    {
        $kembali = $request->query('kembali') === 'rekap'
            ? [route('penjual.rekap'), 'Kembali ke Rekap Harian']
            : [route('penjual.kasir.index'), 'Kembali ke Kasir / Pesanan'];

        return view('penjual.struk', ['s' => $struk->untukPenjual($pesananLapak, $request->user()), 'id' => $pesananLapak, 'kembali' => $kembali]);
    }

    public function kirim(Request $request, int $pesananLapak, StrukService $struk): RedirectResponse
    {
        $s = $struk->untukPenjual($pesananLapak, $request->user());   // otorisasi lapak

        return $struk->kirimEmail($s['pesananId'])
            ? back()->with('sukses', 'Struk masuk antrean email.')
            : back()->withErrors(['email' => 'Pembeli tidak mengisi email, atau email gagal diantrikan. Transaksi tidak terpengaruh.']);
    }
}