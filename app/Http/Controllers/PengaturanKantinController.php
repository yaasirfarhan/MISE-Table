<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Lapak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

/** A-03 Pengaturan kantin (hanya pengelola, lewat LapakPolicy::kelola). */
class PengaturanKantinController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['can:kelola,'.Lapak::class];
    }

    public function edit()
    {
        return view('pengelola.pengaturan', ['kantin' => Kantin::query()->firstOrFail()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama'              => ['required', 'string', 'max:100'],
            'lokasi'            => ['required', 'string', 'max:150'],
            'jam_buka'          => ['required', 'date_format:H:i'],
            'jam_tutup'         => ['required', 'date_format:H:i', 'after:jam_buka'],
            'batas_bayar_menit' => ['required', 'integer', 'between:5,30'],
            'izinkan_talangan'  => ['boolean'],
        ], [
            'required'          => ':attribute wajib diisi.',
            'max'               => ':attribute terlalu panjang.',
            'date_format'       => 'Format jam harus JJ:MM.',
            'jam_tutup.after'   => 'Jam tutup harus setelah jam buka.',
            'integer'           => 'Batas bayar harus berupa angka.',
            'between'           => 'Batas bayar harus antara 5 dan 30 menit.',
        ], [
            'nama' => 'Nama kantin', 'lokasi' => 'Lokasi', 'jam_buka' => 'Jam buka', 'jam_tutup' => 'Jam tutup',
            'batas_bayar_menit' => 'Batas bayar',
        ]);

        $data['izinkan_talangan'] = $request->boolean('izinkan_talangan');
        Kantin::query()->firstOrFail()->update($data);

        return redirect()->route('pengelola.pengaturan')->with('sukses', 'Pengaturan kantin disimpan.');
    }
}