<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * [Tugas 1] Menu akun staf: ganti kata sandi (penjual dan pengelola).
 * Bukan halaman profil pelanggan; pelanggan tidak punya akun (PRD §4).
 */
class AkunController extends Controller
{
    public function formKataSandi()
    {
        return view('akun.kata-sandi');
    }

    public function ubahKataSandi(Request $request): RedirectResponse
    {
        $request->validate([
            // current_password: Laravel mencocokkan dengan hash sandi user yang sedang login.
            'sandi_lama' => ['required', 'string', 'current_password'],
            'password'   => ['required', 'string', 'confirmed', 'different:sandi_lama', Password::min(8)],
        ], [
            'sandi_lama.current_password' => 'Kata sandi lama tidak cocok.',
            'password.confirmed'          => 'Konfirmasi kata sandi baru tidak sama.',
            'password.different'          => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.min'                => 'Kata sandi baru minimal 8 karakter.',
        ]);

        // Cast 'hashed' di model User otomatis meng-hash nilai ini sebelum disimpan.
        // email_verified_at dipakai A-01 (Tugas 1) sebagai tanda "kata sandi sudah diatur sendiri";
        // null = akun baru / baru di-reset pengelola → tampil "Perlu atur kata sandi".
        $request->user()->forceFill([
            'password'          => $request->input('password'),
            'email_verified_at' => now(),
        ])->save();

        // Token sesi diganti supaya sesi lama (misal yang dicuri) tidak bisa dipakai ulang.
        $request->session()->regenerate();

        return redirect()->route('akun.sandi')->with('sandi_berhasil', 'Kata sandi berhasil diganti.');
    }
}
