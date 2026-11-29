<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuatGrupRequest;
use App\Http\Requests\GabungGrupRequest;
use App\Models\AnggotaGrup;
use App\Models\Kantin;
use App\Models\ItemKeranjangGrup;
use App\Models\KeranjangGrup;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\Checkout\CheckoutGagal;
use App\Services\Checkout\CheckoutGrup;
use App\Services\Grup\GrupGagal;
use App\Services\Grup\GrupService;
use App\Services\Grup\KeranjangGrupService;
use App\Services\Grup\SplitBillService;
use App\Services\KatalogService;
use DomainException;
use App\Support\QrSvg;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

// [DANI · Tugas 3 · M-02 Buat grup, M-05 Keranjang grup, M-06 Gabung grup]
// Pelanggan tidak login: anggota dikenali lewat token di cookie perangkat (PRD 8.3 dan 10.1).
class GrupController extends Controller
{
    private const SESI_KODE_DRAF = 'grup_kode_draf';

    public function __construct(private readonly GrupService $grup)
    {
    }

    // ===== M-02 Buat grup =====

    // Figma M-02 menampilkan kode grup SEBELUM grup dibuat. Kode draf disimpan di session supaya
    // tetap sama saat halaman dimuat ulang, lalu dipakai saat tombol "Mulai keranjang grup" ditekan.
    public function formBuat(Request $request)
    {
        $kode = $request->session()->get(self::SESI_KODE_DRAF);
        if (! $kode || KeranjangGrup::query()->where('kode', $kode)->exists()) {
            $kode = $this->grup->kodeUnik();
            $request->session()->put(self::SESI_KODE_DRAF, $kode);
        }

        return view('pelanggan.buat-grup', [
            'kantin' => Kantin::query()->firstOrFail(),
            'grup' => null,
            'kodeDraf' => $kode,
            'tautan' => route('grup.gabung.kode', $kode),
        ]);
    }

    public function simpan(BuatGrupRequest $request): RedirectResponse
    {
        $anggota = $this->grup->buat(
            trim($request->validated('nama')),
            trim($request->validated('email')),
            $request->boolean('talangan'),
            $request->session()->pull(self::SESI_KODE_DRAF),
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

    // ===== M-05 Keranjang grup =====

    // Isi keranjang semua anggota (item orang lain hanya bisa dilihat), total grup, dan aksi pembuat.
    // Setelah checkout, halaman ini mengarahkan ke M-07 Pembayaran.
    public function keranjang(Request $request, string $kode, KatalogService $katalog, SplitBillService $splitBill)
    {
        $grup = KeranjangGrup::query()->with('kantin')->where('kode', $kode)->firstOrFail();
        $saya = $this->anggotaPerangkat($request, $grup);

        if (! $saya) {
            return redirect()->route('grup.gabung.kode', $kode);
        }

        if ($grup->status === KeranjangGrup::STATUS_CHECKOUT) {
            $pesanan = Pesanan::where('keranjang_grup_id', $grup->id)->latest('id')->first();
            if ($pesanan) {
                return redirect()->route('pembayaran.show', $pesanan->token_akses);
            }
        }

        $anggota = $grup->anggota()->aktif()->orderByDesc('adalah_pembuat')->orderBy('id')->get();
        $item = $grup->item()->with('menu.lapak')->orderBy('id')->get()->groupBy('anggota_grup_id');
        $katalog->lengkapi($item->flatten()->pluck('menu')->filter());

        // Anggota sendiri tampil paling atas, lalu pembuat, lalu yang lain.
        $anggota = $anggota->sortBy(fn ($a) => (int) $a->id === (int) $saya->id ? 0 : ($a->adalah_pembuat ? 1 : 2))->values();
        $subtotal = $anggota->mapWithKeys(fn ($a) => [
            $a->id => (int) ($item->get($a->id)?->sum(fn ($i) => $i->menu->harga * $i->jumlah) ?? 0),
        ]);

        return view('pelanggan.keranjang-grup', [
            'grup'      => $grup,
            'saya'      => $saya,
            'anggota'   => $anggota,
            'item'      => $item,
            'subtotal'  => $subtotal,
            'total'     => $subtotal->sum(),
            'jumlahItem' => (int) $item->flatten()->sum('jumlah'),
            'terbuka'   => $grup->status === KeranjangGrup::STATUS_TERBUKA && ! $grup->kedaluwarsa_pada->isPast(),
            'tertutup'  => in_array($grup->status, [KeranjangGrup::STATUS_BATAL], true) || $grup->kedaluwarsa_pada->isPast(),
            'talangan'  => $splitBill->talanganTersedia($grup),
            'katalog'   => $katalog->lapakDenganMenu($grup->kantin_id),
            'tautan'    => route('grup.gabung.kode', $grup->kode),
        ]);
    }

    public function tambahItem(Request $request, string $kode, KeranjangGrupService $keranjang): RedirectResponse
    {
        [$grup, $saya] = $this->grupDanSaya($request, $kode);
        $data = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menu,id'],
            'jumlah'  => ['nullable', 'integer', 'min:1', 'max:' . KeranjangGrupService::MAKS_PORSI],
            'catatan' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $menu = Menu::with('lapak')->findOrFail($data['menu_id']);
            $keranjang->tambahItem($saya, $menu, (int) ($data['jumlah'] ?? 1), $data['catatan'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['grup' => $e->getMessage()]);
        }

        return redirect()->route('grup.keranjang', $kode)->with('status', "{$menu->nama} ditambahkan ke bagianmu.");
    }

    public function ubahItem(Request $request, string $kode, ItemKeranjangGrup $item, KeranjangGrupService $keranjang): RedirectResponse
    {
        [$grup, $saya] = $this->grupDanSaya($request, $kode);
        $jumlah = (int) $request->validate(['jumlah' => ['required', 'integer', 'min:0', 'max:' . KeranjangGrupService::MAKS_PORSI]])['jumlah'];

        try {
            $keranjang->ubahJumlah($saya, $item, $jumlah);
        } catch (DomainException $e) {
            return back()->withErrors(['grup' => $e->getMessage()]);
        }

        return redirect()->route('grup.keranjang', $kode);
    }

    public function kunci(Request $request, string $kode, KeranjangGrupService $keranjang): RedirectResponse
    {
        return $this->aksiPembuat($request, $kode, fn ($saya) => $keranjang->kunci($saya), 'Grup dikunci. Anggota tidak bisa mengubah menu lagi.');
    }

    public function buka(Request $request, string $kode, KeranjangGrupService $keranjang): RedirectResponse
    {
        return $this->aksiPembuat($request, $kode, fn ($saya) => $keranjang->buka($saya), 'Kunci dibuka. Anggota bisa mengubah menu lagi.');
    }

    // Checkout grup: CheckoutGrup membuat pesanan + satu tagihan QRIS per anggota, lalu ke M-07.
    public function checkout(Request $request, string $kode, CheckoutGrup $checkout): RedirectResponse
    {
        [$grup, $saya] = $this->grupDanSaya($request, $kode);

        try {
            $pesanan = $checkout->proses(['grup' => $grup, 'pembuat' => $saya]);
        } catch (CheckoutGagal $e) {
            return back()->withErrors(['grup' => implode(' ', $e->pesan)]);
        }

        return redirect()->route('pembayaran.show', $pesanan->token_akses);
    }

    private function aksiPembuat(Request $request, string $kode, \Closure $aksi, string $pesan): RedirectResponse
    {
        [, $saya] = $this->grupDanSaya($request, $kode);

        try {
            $aksi($saya);
        } catch (DomainException $e) {
            return back()->withErrors(['grup' => $e->getMessage()]);
        }

        return redirect()->route('grup.keranjang', $kode)->with('status', $pesan);
    }

    /** @return array{0: KeranjangGrup, 1: AnggotaGrup} */
    private function grupDanSaya(Request $request, string $kode): array
    {
        $grup = KeranjangGrup::query()->with('kantin')->where('kode', $kode)->firstOrFail();
        $saya = $this->anggotaPerangkat($request, $grup);
        abort_unless($saya, 403, 'Perangkat ini belum bergabung di grup.');

        return [$grup, $saya];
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
