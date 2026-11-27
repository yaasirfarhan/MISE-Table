<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuatGrupRequest;
use App\Http\Requests\GabungGrupRequest;
use App\Models\AnggotaGrup;
use App\Models\Kantin;
use App\Models\KeranjangGrup;
use App\Services\Grup\GrupGagal;
use App\Services\Grup\GrupService;
use App\Support\QrSvg;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

// [DANI · Tugas 3 · M-02 Buat grup dan M-06 Gabung grup]
// Pelanggan tidak login: anggota dikenali lewat token di cookie perangkat (PRD 8.3 dan 10.1).
class GrupController extends Controller
{
    public function __construct(private readonly GrupService $grup)
    {
    }

    // ===== M-02 Buat grup =====

    public function formBuat()
    {
        return view('pelanggan.buat-grup', [
            'kantin' => Kantin::query()->firstOrFail(),
            'grup' => null,
        ]);
    }

    public function simpan(BuatGrupRequest $request): RedirectResponse
    {
        $anggota = $this->grup->buat(
            trim($request->validated('nama')),
            trim($request->validated('email')),
            $request->boolean('talangan'),
        );
        $kode = $anggota->grup->kode;

        return redirect()->route('grup.undangan', $kode)
            ->withCookie($this->cookieAnggota($request, $kode, $anggota));
    }

    // M-02 setelah grup dibuat: kode, tautan, dan QR undangan. Hanya anggota grup yang melihatnya.
    public function undangan(Request $request, string $kode)
    {
        $grup = KeranjangGrup::query()->with('kantin')->where('kode', $kode)->firstOrFail();

        if (! $this->anggotaPerangkat($request, $grup)) {
            return redirect()->route('grup.gabung.kode', $kode);
        }

        $tautan = route('grup.gabung.kode', $kode);

        return view('pelanggan.buat-grup', [
            'kantin' => $grup->kantin,
            'grup' => $grup,
            'tautan' => $tautan,
            'qr' => $this->qrUndangan($tautan),
        ]);
    }

    // ===== M-05 (SEMENTARA) =====
    // Halaman keranjang grup dibuat Dani di tahap berikutnya (M-05). Sampai saat itu halaman ini
    // hanya membuktikan bahwa cookie token mengenali anggota. Ganti isinya saat M-05 dibuat.
    public function keranjang(Request $request, string $kode)
    {
        $grup = KeranjangGrup::query()->with('kantin')->where('kode', $kode)->firstOrFail();
        $saya = $this->anggotaPerangkat($request, $grup);

        if (! $saya) {
            return redirect()->route('grup.gabung.kode', $kode);
        }

        return view('pelanggan.keranjang-grup', [
            'grup' => $grup,
            'saya' => $saya,
            'anggota' => $grup->anggota()->aktif()->orderBy('id')->get(),
        ]);
    }

    // ===== M-06 Gabung grup =====

    // Dipakai tiga pintu masuk: /gabung (ketik kode), /gabung?kode=... (hasil form), dan
    // /gabung/{kode} (tautan atau QR undangan). Hasilnya satu dari tiga keadaan:
    // kosong, ditemukan, salah, atau tertutup, masing-masing dengan tampilan sendiri.
    public function formGabung(Request $request, ?string $kode = null)
    {
        $mentah = $kode ?? $request->query('kode');
        $mentah = is_string($mentah) ? $mentah : '';

        if (trim($mentah) === '') {
            return view('pelanggan.gabung-grup', ['keadaan' => 'kosong', 'kode' => '']);
        }

        $kodeBersih = GrupService::normalisasiKode($mentah);

        try {
            $grup = $this->grup->cekKode($kodeBersih);
        } catch (GrupGagal $e) {
            return view('pelanggan.gabung-grup', [
                'keadaan' => $e->jenis,
                'kode' => $kodeBersih,
                'pesan' => $e->getMessage(),
            ]);
        }

        // Perangkat ini sudah anggota grup tersebut (mis. memindai QR dua kali): langsung masuk.
        if ($this->anggotaPerangkat($request, $grup)) {
            return redirect()->route('grup.keranjang', $grup->kode);
        }

        $pembuat = $grup->anggota()->where('adalah_pembuat', true)->first();
        $jumlah = $this->grup->jumlahAnggota($grup);

        return view('pelanggan.gabung-grup', [
            'keadaan' => 'ditemukan',
            'kode' => $grup->kode,
            'grup' => $grup,
            'pembuat' => $pembuat?->nama,
            'jumlah' => $jumlah,
            'penuh' => $jumlah >= KeranjangGrup::MAKS_ANGGOTA,
        ]);
    }

    public function gabung(GabungGrupRequest $request, string $kode): RedirectResponse
    {
        $kodeBersih = GrupService::normalisasiKode($kode);

        try {
            $grup = $this->grup->cekKode($kodeBersih);

            // Perangkat yang sama tidak membuat anggota ganda.
            if ($this->anggotaPerangkat($request, $grup)) {
                return redirect()->route('grup.keranjang', $grup->kode);
            }

            $anggota = $this->grup->gabung(
                $kodeBersih,
                trim($request->validated('nama')),
                trim($request->validated('email')),
            );
        } catch (GrupGagal $e) {
            // Halaman M-06 menghitung ulang keadaannya (salah, tertutup, atau penuh).
            // '-' menjaga parameter route tetap terisi bila input hanya berisi tanda hubung/spasi.
            return redirect()->route('grup.gabung.kode', $kodeBersih !== '' ? $kodeBersih : '-')
                ->withInput()
                ->withErrors(['grup' => $e->getMessage()]);
        }

        return redirect()->route('grup.keranjang', $kodeBersih)
            ->with('status', 'Kamu sudah bergabung di grup ini.')
            ->withCookie($this->cookieAnggota($request, $kodeBersih, $anggota));
    }

    // ===== Pembantu =====

    private function anggotaPerangkat(Request $request, KeranjangGrup $grup): ?AnggotaGrup
    {
        return $this->grup->anggotaDariToken(
            $grup,
            $request->cookie(GrupService::namaCookie($grup->kode)),
        );
    }

    // Token anggota: HttpOnly (tidak terbaca JavaScript), SameSite Lax, Secure bila HTTPS.
    // Nilainya dienkripsi otomatis oleh middleware cookie Laravel.
    private function cookieAnggota(Request $request, string $kode, AnggotaGrup $anggota): Cookie
    {
        return cookie(
            GrupService::namaCookie($kode),
            $anggota->token,
            GrupService::MASA_COOKIE_MENIT,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }

    // QrSvg milik Tugas 2 memberi label "QR kode pengambilan"; untuk undangan labelnya diganti
    // di sini supaya pembaca layar tidak salah paham, tanpa mengubah kelas bersama.
    private function qrUndangan(string $tautan): string
    {
        return str_replace(
            'aria-label="QR kode pengambilan"',
            'aria-label="QR undangan grup"',
            QrSvg::dari($tautan, 200),
        );
    }
}
