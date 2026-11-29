<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiStaf;
use Illuminate\Http\Request;

// Isi lonceng notifikasi. Dipanggil ulang oleh lonceng.js tiap 30 detik
// supaya lencana angka tetap terbaru tanpa memuat ulang halaman.
class NotifikasiController extends Controller
{
    public function __invoke(Request $request, NotifikasiStaf $notifikasi)
    {
        return view('components.lonceng-isi', ['daftar' => $notifikasi->untuk($request->user())]);
    }
}
