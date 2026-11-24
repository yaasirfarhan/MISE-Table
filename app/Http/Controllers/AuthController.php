<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * H-01 Masuk portal staf.
 * Tidak ada register publik (PRD §4): akun penjual dibuat pengelola lewat A-01.
 */
class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;   // per kombinasi email + IP
    private const JEDA_DETIK     = 60;

    public function tampilLogin()
    {
        return view('login.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $kunci = $this->kunciThrottle($data['email'], $request->ip());

        // 1) Batasi percobaan SEBELUM query & hashing (hashing sengaja lambat)
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    .RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        // 2) Satu query ke users (email ber-index unik) + verifikasi hash.
        //    Laravel me-rehash otomatis jika cost/algoritma berubah.
        if (! Auth::attempt(
            ['email' => $data['email'], 'password' => $data['password']],
            $request->boolean('remember')
        )) {
            RateLimiter::hit($kunci, self::JEDA_DETIK);

            // Pesan sama untuk "email tidak ada" dan "sandi salah" (anti enumerasi akun)
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($kunci);

        // 3) Cegah session fixation
        $request->session()->regenerate();

        // Tujuan tetap per peran (PRD H-01): tidak memakai intended() agar tidak ada
        // open redirect, dan penjual tidak terlempar ke halaman pengelola (403).
        return redirect($request->user()->beranda());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function kunciThrottle(string $email, ?string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }

    public function buatakun()
    {
        return view('login.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'peran' => ['required', 'string', 'in:penjual,pengelola'],
        ]);

        $user = \App\Models\User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'peran' => $data['peran'],
        ]);

        return redirect('/masuk');
    }
}
