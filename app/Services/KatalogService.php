<?php

namespace App\Services;

use App\Models\Lapak;
use App\Models\Menu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// [MAGFIRAH · Tugas 2 · M-01 & M-03]
// Sumber tunggal data katalog pelanggan. Aturan "menu bisa dipesan atau tidak"
// ada di sini supaya beranda, detail menu, dan tombol tambah memakai logika yang sama
// (PRD 8.9 dan 8.10).
class KatalogService
{
    // [MAGFIRAH] Data kantin. Sementara memakai DB::table karena model Kantin
    // (Tugas 1) belum ada di main. Ganti ke Kantin::firstOrFail() setelah model itu di-merge.
    public function kantin(): object
    {
        $kantin = DB::table('kantin')->first();
        abort_if($kantin === null, 404, 'Data kantin belum ada.');

        return $kantin;
    }

    // [MAGFIRAH] Semua lapak untuk chip filter, urut nomor lapak.
    public function semuaLapak(int $kantinId): Collection
    {
        return Lapak::query()->where('kantin_id', $kantinId)->orderBy('nomor')->get();
    }

    // [MAGFIRAH] Lapak beserta menunya. Hanya lapak yang punya menu.
    // Menu yang bisa dipesan tampil lebih dulu, yang habis ada di bawah.
    // $lapakId diisi bila pelanggan memilih satu lapak di filter.
    public function lapakDenganMenu(int $kantinId, ?int $lapakId = null): Collection
    {
        $daftar = Lapak::query()
            ->where('kantin_id', $kantinId)
            ->when($lapakId, fn ($q) => $q->whereKey($lapakId))
            ->with(['menu' => fn ($q) => $q
                ->orderByRaw('(tersedia = 1 and stok > 0) desc')
                ->orderBy('id')])
            ->orderBy('nomor')
            ->get()
            ->filter(fn ($lapak) => $lapak->menu->isNotEmpty())
            ->values();

        foreach ($daftar as $lapak) {
            foreach ($lapak->menu as $menu) {
                $menu->setRelation('lapak', $lapak); // hindari query ulang
            }
            $this->lengkapi($lapak->menu);
        }

        return $daftar;
    }

    // [MAGFIRAH] Menambah atribut khusus tampilan (tidak disimpan ke database):
    // alasan_tidak_bisa dan foto_url.
    public function lengkapi(iterable $daftarMenu): void
    {
        foreach ($daftarMenu as $menu) {
            $menu->setAttribute('alasan_tidak_bisa', $this->alasan($menu));
            $menu->setAttribute('foto_url', $this->fotoUrl($menu));
        }
    }

    // [MAGFIRAH] null = bisa dipesan. Selain itu berisi label alasan yang ditampilkan.
    public function alasan(Menu $menu): ?string
    {
        $lapak = $menu->relationLoaded('lapak') ? $menu->lapak : $menu->lapak()->first();

        if ($lapak && $lapak->status !== 'buka') {
            return 'Lapak tutup';
        }
        if (! $menu->tersedia) {
            return 'Tidak tersedia';
        }
        if ((int) $menu->stok <= 0) {
            return 'Habis';
        }

        return null;
    }

    // [MAGFIRAH] Alamat foto menu. Kosong bila menu belum punya foto.
    public function fotoUrl(Menu $menu): ?string
    {
        $foto = $menu->foto;
        if (! $foto) {
            return null;
        }
        if (Str::startsWith($foto, ['http://', 'https://', '/'])) {
            return $foto;
        }

        if (Str::startsWith($foto, ['img/'])) {
            return asset($foto);
        }

        return Storage::disk('public')->url($foto);
    }
}