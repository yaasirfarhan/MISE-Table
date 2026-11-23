<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Collection;

// [MAGFIRAH · Tugas 2 · M-01 & M-09] Daftar favorit beranda (PRD 8.12).
// Method simpan rating (M-09) ditambahkan nanti di Prompt 4.
class RatingService
{
    // [MAGFIRAH] Syarat menu masuk "Rating terbaik": minimal 10 rating.
    public const MINIMAL_RATING = 10;

    // [MAGFIRAH] "Paling laris" dihitung dari penjualan 7 hari terakhir.
    public const HARI_PALING_LARIS = 7;

    // [MAGFIRAH · M-01] Menu terlaris: jumlah porsi terjual 7 hari terakhir.
    // Item batal dan pesanan yang belum dibayar tidak dihitung.
    public function palingLaris(int $kantinId, int $batas = 4): Collection
    {
        $dari = now()->subDays(self::HARI_PALING_LARIS)->toDateString();

        return Menu::query()
            ->select('menu.*')
            ->selectRaw('SUM(item_pesanan.jumlah) AS terjual')
            ->join('item_pesanan', 'item_pesanan.menu_id', '=', 'menu.id')
            ->join('pesanan_lapak', 'pesanan_lapak.id', '=', 'item_pesanan.pesanan_lapak_id')
            ->join('pesanan', 'pesanan.id', '=', 'pesanan_lapak.pesanan_id')
            ->join('lapak', 'lapak.id', '=', 'menu.lapak_id')
            ->where('lapak.kantin_id', $kantinId)
            ->where('menu.tersedia', true)
            ->where('item_pesanan.dibatalkan', false)
            ->whereIn('pesanan_lapak.status', ['diterima', 'dimasak', 'siap', 'selesai'])
            ->where('pesanan.tanggal', '>=', $dari)
            ->groupBy('menu.id')
            ->orderByDesc('terjual')
            ->orderBy('menu.nama')
            ->with('lapak')
            ->limit($batas)
            ->get();
    }

    // [MAGFIRAH · M-01] Menu dengan rata-rata rating tertinggi (minimal 10 rating).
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
}