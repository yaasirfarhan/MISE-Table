<?php

namespace App\Http\Controllers;

use App\Services\KatalogService;
use App\Services\KeranjangSolo;
use App\Services\PesananSaya;
use App\Services\RatingService;
use Illuminate\Http\Request;

// [MAGFIRAH · Tugas 2 · M-01] Controller beranda kantin pelanggan.
class KantinController extends Controller
{
    // [MAGFIRAH · M-01] Beranda: menu per lapak, filter, favorit, ringkasan keranjang.
    public function index(
        Request $request,
        KatalogService $katalog,
        RatingService $rating,
        KeranjangSolo $keranjang,
        PesananSaya $pesananSaya,
    ) {
        $lapakAktifId = $request->integer('lapak') ?: null;
        $kantin = $katalog->kantin();

        $palingLaris = $rating->palingLaris($kantin->id);
        $ratingTerbaik = $rating->ratingTerbaik($kantin->id);
        $katalog->lengkapi($palingLaris);
        $katalog->lengkapi($ratingTerbaik);

        return view('pelanggan.beranda', [
            'kantin' => $kantin,
            'semuaLapak' => $katalog->semuaLapak($kantin->id),
            'daftarLapak' => $katalog->lapakDenganMenu($kantin->id, $lapakAktifId),
            'lapakAktifId' => $lapakAktifId,
            'palingLaris' => $palingLaris,
            'ratingTerbaik' => $ratingTerbaik,
            'ringkasan' => $keranjang->ringkasan(),
            'pesananAktif' => $pesananSaya->aktif(),
        ]);
    }
}