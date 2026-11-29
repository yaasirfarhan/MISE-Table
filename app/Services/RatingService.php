<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// [MAGFIRAH · Tugas 2 · M-01 & M-09] Rating menu dan daftar favorit beranda (PRD 8.12).
class RatingService
{
    // [MAGFIRAH] Syarat menu masuk "Rating terbaik". Awalnya 10, diturunkan ke 1
    // karena kantin kampus kecil: dengan 10, daftar ini hampir selalu kosong.
    // Menu dengan rata-rata sama diurutkan dari yang paling banyak dirating.
    public const MINIMAL_RATING = 1;

    // [MAGFIRAH] "Paling laris" dihitung dari penjualan 7 hari terakhir.
    public const HARI_PALING_LARIS = 7;

    // [MAGFIRAH · M-09] Tag pilihan. Minuman memakai daftar sendiri; selain itu memakai tag makanan.
    public const TAG_MAKANAN = ['Enak', 'Porsi pas', 'Masih hangat', 'Cepat siap'];
    public const TAG_MINUMAN = ['Manisnya pas', 'Segar & dingin', 'Porsi pas', 'Cepat siap'];

    // [MAGFIRAH · M-09] Keterangan di bawah bintang (frame M-09: "4.0 · Sangat Enak!").
    public const LABEL_BINTANG = [1 => 'Kurang enak', 2 => 'Biasa saja', 3 => 'Lumayan', 4 => 'Sangat enak!', 5 => 'Luar biasa!'];

    public function __construct(private KatalogService $katalog)
    {
    }

    // [MAGFIRAH · M-09] Tag yang boleh dipilih untuk sebuah kategori menu.
    public static function tagUntuk(?string $kategori): array
    {
        return $kategori === 'Minuman' ? self::TAG_MINUMAN : self::TAG_MAKANAN;
    }

    // [MAGFIRAH · M-09] Gabungan semua tag (untuk validasi form).
    public static function semuaTag(): array
    {
        return array_values(array_unique(array_merge(self::TAG_MAKANAN, self::TAG_MINUMAN)));
    }

    // [MAGFIRAH · M-01] Menu terlaris: jumlah porsi terjual 7 hari terakhir.
    // Item batal dan pesanan yang belum dibayar tidak dihitung.
    // [FAHRY] Dihitung lewat subquery agar lolos mode ketat MySQL/MariaDB (ONLY_FULL_GROUP_BY).
    public function palingLaris(int $kantinId, int $batas = 4): Collection
    {
        $dari = now()->subDays(self::HARI_PALING_LARIS)->toDateString();

        // Langkah 1: total porsi terjual per menu (hanya menu_id + angka, jadi GROUP BY aman).
        $terjual = DB::table('item_pesanan')
            ->join('pesanan_lapak', 'pesanan_lapak.id', '=', 'item_pesanan.pesanan_lapak_id')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_lapak.pesanan_id')
            ->whereNotNull('item_pesanan.menu_id')
            ->where('item_pesanan.dibatalkan', false)
            ->whereIn('pesanan_lapak.status', ['diterima', 'dimasak', 'siap', 'selesai'])
            ->where('pesanan.tanggal', '>=', $dari)
            ->groupBy('item_pesanan.menu_id')
            ->selectRaw('item_pesanan.menu_id, SUM(item_pesanan.jumlah) AS terjual');

        // Langkah 2: ambil data menu lengkap, lalu tempelkan angka penjualannya.
        return Menu::query()
            ->select('menu.*', 'laris.terjual')
            ->joinSub($terjual, 'laris', 'laris.menu_id', '=', 'menu.id')
            ->join('lapak', 'lapak.id', '=', 'menu.lapak_id')
            ->where('lapak.kantin_id', $kantinId)
            ->where('menu.tersedia', true)
            ->orderByDesc('laris.terjual')
            ->orderBy('menu.nama')
            ->with('lapak')
            ->limit($batas)
            ->get();
    }

    // [MAGFIRAH · M-01] Menu dengan rata-rata rating tertinggi (minimal MINIMAL_RATING rating).
    public function ratingTerbaik(int $kantinId, int $batas = 4): Collection
    {
        return Menu::query()
            ->whereHas('lapak', fn ($q) => $q->where('kantin_id', $kantinId))
            ->where('tersedia', true)
            ->where('jumlah_rating', '>=', self::MINIMAL_RATING)
            ->orderByDesc('rating_rata')
            ->orderByDesc('jumlah_rating')
            ->with('lapak')
            ->limit($batas)
            ->get();
    }

    // [MAGFIRAH · M-09] Item pesanan untuk halaman rating, urut nomor lapak.
    // Tiap item: id, nama, jumlah, lapak_nomor, lapak_nama, deskripsi, kategori, foto, tag_pilihan,
    // bisa_dinilai (bool), alasan (teks bila belum bisa), sudah_dinilai (bool), bintang, tag, catatan.
    // Item yang dibatalkan dan bagian lapak yang batal tidak ikut ditampilkan.
    public function itemPesanan(int $pesananId): Collection
    {
        $baris = DB::table('item_pesanan as ip')
            ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
            ->join('lapak as l', 'l.id', '=', 'pl.lapak_id')
            ->leftJoin('rating as r', 'r.item_pesanan_id', '=', 'ip.id')
            ->where('pl.pesanan_id', $pesananId)
            ->where('ip.dibatalkan', false)
            ->where('pl.status', '!=', 'batal')
            ->orderBy('l.nomor')
            ->orderBy('ip.id')
            ->get([
                'ip.id', 'ip.menu_id', 'ip.nama_menu', 'ip.jumlah',
                'pl.status as status_lapak', 'l.nomor as lapak_nomor', 'l.nama as lapak_nama',
                'r.id as rating_id', 'r.bintang as r_bintang', 'r.tag as r_tag', 'r.catatan as r_catatan',
            ]);

        $menu = Menu::query()->whereIn('id', $baris->pluck('menu_id')->filter()->unique())->get()->keyBy('id');

        return $baris->map(function ($b) use ($menu) {
            $m = $menu->get($b->menu_id);
            $sudah = $b->rating_id !== null;
            $selesai = $b->status_lapak === 'selesai';

            $alasan = null;
            if (! $sudah && ! $selesai) {
                $alasan = "Belum bisa dinilai: pesanan di Lapak {$b->lapak_nomor} belum selesai diambil.";
            } elseif (! $sudah && ! $m) {
                $alasan = 'Menu ini sudah tidak ada, jadi tidak bisa dinilai.';
            }

            return [
                'id' => (int) $b->id,
                'nama' => $b->nama_menu,
                'jumlah' => (int) $b->jumlah,
                'lapak_nomor' => $b->lapak_nomor,
                'lapak_nama' => $b->lapak_nama,
                'deskripsi' => $m?->deskripsi,
                'kategori' => $m?->kategori,
                'foto' => $m ? $this->katalog->fotoUrl($m) : null,
                'tag_pilihan' => self::tagUntuk($m?->kategori),
                'sudah_dinilai' => $sudah,
                'bisa_dinilai' => ! $sudah && $alasan === null,
                'alasan' => $alasan,
                'bintang' => $sudah ? (int) $b->r_bintang : null,
                'tag' => $sudah ? (json_decode((string) $b->r_tag, true) ?: []) : [],
                'catatan' => $sudah ? $b->r_catatan : null,
            ];
        })->values();
    }

    // [MAGFIRAH · M-09] Simpan satu rating lalu perbarui rata-rata menu (PRD 8.12).
    // Ditolak (RatingGagal) bila: bintang di luar 1-5, item bukan milik pesanan ini, item batal,
    // bagian lapak belum selesai, menu sudah tidak ada, atau item ini sudah pernah dinilai.
    // Semuanya dalam satu transaksi; baris menu dikunci agar dua rating bersamaan tidak saling menimpa.
    // Mengembalikan ['rata' => float, 'jumlah' => int] milik menu tersebut.
    public function simpan(int $pesananId, int $itemId, int $bintang, array $tag = [], ?string $catatan = null): array
    {
        if ($bintang < 1 || $bintang > 5) {
            throw new RatingGagal('Bintang harus antara 1 dan 5.');
        }

        try {
            return DB::transaction(function () use ($pesananId, $itemId, $bintang, $tag, $catatan) {
                // Item harus milik pesanan ini (token pelanggan hanya membuka pesanannya sendiri).
                $item = DB::table('item_pesanan as ip')
                    ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
                    ->where('ip.id', $itemId)
                    ->where('pl.pesanan_id', $pesananId)
                    ->lockForUpdate()
                    ->first(['ip.id', 'ip.menu_id', 'ip.nama_menu', 'ip.dibatalkan', 'pl.status as status_lapak']);

                if (! $item) {
                    throw new RatingGagal('Item tidak ditemukan di pesanan ini.');
                }
                if ($item->dibatalkan) {
                    throw new RatingGagal("{$item->nama_menu} dibatalkan, jadi tidak bisa dinilai.");
                }
                if ($item->status_lapak !== 'selesai') {
                    throw new RatingGagal("{$item->nama_menu} belum bisa dinilai karena pesanannya belum selesai diambil.");
                }
                if ($item->menu_id === null) {
                    throw new RatingGagal("{$item->nama_menu} sudah tidak ada di menu, jadi tidak bisa dinilai.");
                }
                if (DB::table('rating')->where('item_pesanan_id', $itemId)->exists()) {
                    throw new RatingGagal("{$item->nama_menu} sudah kamu nilai.");
                }

                $menu = DB::table('menu')->where('id', $item->menu_id)->lockForUpdate()->first(['id', 'kategori']);

                // Hanya tag yang memang tersedia untuk kategori menu ini.
                $tagSah = array_values(array_unique(array_intersect($tag, self::tagUntuk($menu->kategori))));
                $catatan = trim((string) $catatan);

                DB::table('rating')->insert([
                    'item_pesanan_id' => $itemId,
                    'menu_id' => $item->menu_id,
                    'bintang' => $bintang,
                    'tag' => json_encode($tagSah, JSON_UNESCAPED_UNICODE),
                    'catatan' => $catatan !== '' ? $catatan : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Rata-rata dihitung ulang dari seluruh rating menu (bukan ditambah sedikit-sedikit),
                // jadi selalu cocok dengan tabel rating.
                $agg = DB::table('rating')->where('menu_id', $item->menu_id)
                    ->selectRaw('COUNT(*) AS n, AVG(bintang) AS rata')->first();
                $rata = round((float) $agg->rata, 2);

                DB::table('menu')->where('id', $item->menu_id)->update([
                    'rating_rata' => $rata,
                    'jumlah_rating' => (int) $agg->n,
                    'updated_at' => now(),
                ]);

                return ['rata' => $rata, 'jumlah' => (int) $agg->n];
            });
        } catch (UniqueConstraintViolationException) {
            // Dua permintaan bersamaan untuk item yang sama: kolom unik menolak yang kedua.
            throw new RatingGagal('Item ini sudah kamu nilai.');
        }
    }
}