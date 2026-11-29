<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;

// [MAGFIRAH · Tugas 2 · M-01/M-03/M-04] Keranjang solo yang disimpan di session.
// Yang disimpan hanya menu_id, jumlah, dan catatan. Harga SELALU diambil ulang dari
// database (PRD 8.1), tidak pernah dari browser.
class KeranjangSolo
{
    private const KUNCI = 'keranjang_solo';

    // [MAGFIRAH · M-04] KatalogService dipakai untuk label habis/tutup dan foto.
    public function __construct(private KatalogService $katalog)
    {
    }

    // [MAGFIRAH] Semua baris keranjang: [kunci => ['menu_id', 'jumlah', 'catatan']]
    public function semua(): array
    {
        return session(self::KUNCI, []);
    }

    // [MAGFIRAH] Total porsi satu menu di keranjang (untuk cek stok).
    public function jumlahMenu(int $menuId): int
    {
        return (int) collect($this->semua())->where('menu_id', $menuId)->sum('jumlah');
    }

    // [MAGFIRAH] Tambah item. Menu sama dengan catatan sama digabung jadi satu baris.
    public function tambah(Menu $menu, int $jumlah, ?string $catatan = null): void
    {
        $catatan = trim((string) $catatan);
        $kunci = md5($menu->id.'|'.$catatan);
        $baris = $this->semua();

        if (isset($baris[$kunci])) {
            $baris[$kunci]['jumlah'] += $jumlah;
        } else {
            $baris[$kunci] = ['menu_id' => $menu->id, 'jumlah' => $jumlah, 'catatan' => $catatan];
        }

        session([self::KUNCI => $baris]);
    }

    // Kurangi satu porsi menu (tombol − di kartu beranda). Baris tanpa catatan
    // dikurangi lebih dulu supaya catatan khusus pelanggan tidak hilang duluan.
    public function kurangiSatu(int $menuId): void
    {
        $baris = collect($this->semua())->where('menu_id', $menuId);
        if ($baris->isEmpty()) {
            return;
        }

        $polos = md5($menuId.'|');
        $kunci = $baris->has($polos) ? $polos : $baris->keys()->last();
        $this->ubahJumlah($kunci, (int) $baris[$kunci]['jumlah'] - 1);
    }

    // [MAGFIRAH · M-04] Ubah jumlah satu baris. Jumlah 0 (atau kurang) berarti hapus baris.
    public function ubahJumlah(string $kunci, int $jumlah): void
    {
        $baris = $this->semua();
        if (! isset($baris[$kunci])) {
            return;
        }

        if ($jumlah <= 0) {
            unset($baris[$kunci]);
        } else {
            $baris[$kunci]['jumlah'] = $jumlah;
        }

        session([self::KUNCI => $baris]);
    }

    // [MAGFIRAH · M-04] Hapus satu baris dari keranjang.
    public function hapus(string $kunci): void
    {
        $this->ubahJumlah($kunci, 0);
    }

    // [MAGFIRAH · M-04] Kosongkan keranjang (dipakai setelah checkout berhasil).
    public function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }

    // [MAGFIRAH] Ringkasan untuk bar keranjang: jumlah item dan total rupiah.
    // Total dihitung dari harga menu di database saat ini.
    public function ringkasan(): array
    {
        $baris = collect($this->semua());
        if ($baris->isEmpty()) {
            return ['jumlah' => 0, 'total' => 0, 'per_menu' => []];
        }

        $harga = Menu::query()->whereIn('id', $baris->pluck('menu_id')->unique())->pluck('harga', 'id');

        return [
            'jumlah' => (int) $baris->sum('jumlah'),
            'total' => (int) $baris->sum(fn ($b) => ($harga[$b['menu_id']] ?? 0) * $b['jumlah']),
            // Jumlah porsi tiap menu, untuk tombol "− n +" di kartu beranda.
            'per_menu' => $baris->groupBy('menu_id')->map(fn ($g) => (int) $g->sum('jumlah'))->all(),
        ];
    }

    // [MAGFIRAH · M-04] Isi keranjang dikelompokkan per lapak, urut nomor lapak.
    // Tiap kelompok: ['lapak' => Lapak, 'baris' => [...], 'subtotal' => int].
    // Tiap baris: ['kunci', 'menu', 'jumlah', 'catatan', 'subtotal'].
    // Baris yang menunya sudah dihapus dari database dibuang dari tampilan.
    public function kelompokPerLapak(): Collection
    {
        $baris = collect($this->semua());
        if ($baris->isEmpty()) {
            return collect();
        }

        $daftarMenu = Menu::query()->with('lapak')
            ->whereIn('id', $baris->pluck('menu_id')->unique())
            ->get()->keyBy('id');
        $this->katalog->lengkapi($daftarMenu);

        return $baris
            ->map(function ($b, $kunci) use ($daftarMenu) {
                $menu = $daftarMenu->get($b['menu_id']);

                return $menu ? [
                    'kunci' => $kunci,
                    'menu' => $menu,
                    'jumlah' => (int) $b['jumlah'],
                    'catatan' => $b['catatan'],
                    'subtotal' => (int) $menu->harga * (int) $b['jumlah'],
                ] : null;
            })
            ->filter()
            ->groupBy(fn ($b) => $b['menu']->lapak_id)
            ->map(fn ($daftar) => [
                'lapak' => $daftar->first()['menu']->lapak,
                'baris' => $daftar->values(),
                'subtotal' => (int) $daftar->sum('subtotal'),
            ])
            ->sortBy(fn ($g) => $g['lapak']->nomor)
            ->values();
    }
}