<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\KatalogService;
use App\Services\KeranjangSolo;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Services\Checkout\CheckoutGagal;
use App\Services\Checkout\CheckoutSolo;
use Illuminate\Support\Facades\Route;

// [MAGFIRAH · Tugas 2 · M-04] Controller keranjang solo.
class KeranjangController extends Controller
{
    // [MAGFIRAH · M-04] Halaman keranjang: item per lapak, data pemesan, rincian pembayaran.
    public function index(KeranjangSolo $keranjang)
    {
        $kelompok = $keranjang->kelompokPerLapak();

        // Ada item yang habis, lapaknya tutup, atau jumlahnya melebihi stok:
        // tombol bayar dinonaktifkan sampai pelanggan memperbaikinya.
        $adaMasalah = $kelompok->contains(fn ($g) => $g['baris']->contains(
            fn ($b) => $b['menu']->alasan_tidak_bisa || $b['jumlah'] > $b['menu']->stok
        ));

        return view('pelanggan.keranjang', [
            'kelompok' => $kelompok,
            'jumlahLapak' => $kelompok->count(),
            'jumlahItem' => (int) $kelompok->sum(fn ($g) => $g['baris']->sum('jumlah')),
            'total' => (int) $kelompok->sum('subtotal'), // dihitung dari harga database
            'adaMasalah' => $adaMasalah,
        ]);
    }

    // [MAGFIRAH · M-04] Ubah jumlah satu baris (tombol − dan +). Jumlah 0 = hapus baris.
    public function ubah(Request $request, string $kunci, KeranjangSolo $keranjang)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:0', 'max:20'],
        ]);
        $jumlah = (int) $data['jumlah'];

        $baris = $keranjang->semua()[$kunci] ?? null;
        if ($baris === null) {
            return redirect()->route('keranjang.index');
        }

        if ($jumlah > 0) {
            $menu = Menu::find($baris['menu_id']);
            if (! $menu) {
                $keranjang->hapus($kunci);

                return redirect()->route('keranjang.index');
            }

            // Baris lain dengan menu yang sama (catatan berbeda) memakai stok yang sama.
            $barisLain = $keranjang->jumlahMenu($menu->id) - (int) $baris['jumlah'];
            if ($barisLain + $jumlah > (int) $menu->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$menu->nama} tinggal {$menu->stok} porsi.",
                ]);
            }
        }

        $keranjang->ubahJumlah($kunci, $jumlah);

        return redirect()->route('keranjang.index');
    }

    // [MAGFIRAH · M-04] Hapus satu baris dari keranjang.
    public function hapus(string $kunci, KeranjangSolo $keranjang)
    {
        $keranjang->hapus($kunci);

        return redirect()->route('keranjang.index');
    }

    // [MAGFIRAH · M-04] Bayar: validasi data pemesan, lalu CheckoutSolo membuat pesanan.
    // Harga dan total TIDAK dibaca dari form; semuanya dihitung ulang di server.
    public function bayar(Request $request, KeranjangSolo $keranjang, CheckoutSolo $checkout)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
        ]);

        $baris = array_values($keranjang->semua());
        if ($baris === []) {
            return redirect()->route('keranjang.index')
                ->withErrors(['keranjang' => 'Keranjangmu masih kosong.']);
        }

        try {
            $pesanan = $checkout->proses([
                'nama' => trim($data['nama']),
                'email' => trim($data['email']),
                'baris' => $baris,
            ]);
        } catch (CheckoutGagal $e) {
            // Stok berubah, lapak tutup, dan sebagainya: tidak ada yang tersimpan, keranjang utuh.
            return redirect()->route('keranjang.index')->withInput()->withErrors(['checkout' => $e->pesan]);
        }

        $keranjang->kosongkan();

         // Halaman pembayaran M-07 milik Dani (Tugas 3). Kesepakatan nama route:
        // pembayaran.show dengan satu parameter token_akses.
        if (Route::has('pembayaran.show')) {
            return redirect()->route('pembayaran.show', $pesanan->token_akses);
        }

        // [MAGFIRAH · M-08] Selama M-07 belum ada, arahkan ke halaman status pesanan.
        return redirect()->route('pesanan.show', $pesanan->token_akses);
    }

    // [MAGFIRAH · M-01/M-03] Tambah menu ke keranjang solo.
    // Dipakai tombol "+" beranda (fetch JSON) dan form detail menu (POST biasa).
    // Semua aturan dicek di server walau tombol di browser sudah dinonaktifkan.
    public function tambah(Request $request, KatalogService $katalog, KeranjangSolo $keranjang)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menu,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:120'],
        ], [
            'menu_id.exists' => 'Menu tidak ditemukan.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'jumlah.max' => 'Jumlah maksimal 20 per kali tambah.',
            'catatan.max' => 'Catatan maksimal 120 karakter.',
        ]);

        $menu = Menu::with('lapak')->findOrFail($data['menu_id']);
        $jumlah = (int) $data['jumlah'];

        // Lapak tutup, menu nonaktif, atau stok 0 tidak bisa ditambahkan.
        if ($alasan = $katalog->alasan($menu)) {
            $pesan = match ($alasan) {
                'Lapak tutup' => "{$menu->lapak->nama} sedang tutup dan belum menerima pesanan.",
                'Tidak tersedia' => "{$menu->nama} sedang tidak tersedia.",
                default => "{$menu->nama} sudah habis.",
            };
            throw ValidationException::withMessages(['menu_id' => $pesan]);
        }

        // Jumlah di keranjang + yang baru tidak boleh melebihi stok.
        $sudah = $keranjang->jumlahMenu($menu->id);
        if ($sudah + $jumlah > (int) $menu->stok) {
            throw ValidationException::withMessages([
                'jumlah' => "Stok {$menu->nama} tinggal {$menu->stok} porsi"
                    .($sudah ? " ({$sudah} sudah ada di keranjangmu)." : '.'),
            ]);
        }

        $keranjang->tambah($menu, $jumlah, $data['catatan'] ?? null);
        $ringkasan = $keranjang->ringkasan();
        $pesan = "{$menu->nama} ditambahkan ke keranjang.";

        if ($request->expectsJson()) {
            return response()->json([
                'pesan' => $pesan,
                'jumlah_item' => $ringkasan['jumlah'],
                'total' => $ringkasan['total'],
                'per_menu' => $ringkasan['per_menu'],
            ]);
        }

        return redirect()->route('beranda')->with('status', $pesan);
    }

    // Tombol − di kartu beranda: kurangi satu porsi menu dari keranjang (JSON).
    public function kurangi(Request $request, KeranjangSolo $keranjang)
    {
        $data = $request->validate(['menu_id' => ['required', 'integer']]);

        $keranjang->kurangiSatu((int) $data['menu_id']);
        $ringkasan = $keranjang->ringkasan();

        return response()->json([
            'jumlah_item' => $ringkasan['jumlah'],
            'total' => $ringkasan['total'],
            'per_menu' => $ringkasan['per_menu'],
        ]);
    }
}
