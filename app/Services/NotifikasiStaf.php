<?php

namespace App\Services;

use App\Models\Lapak;
use App\Models\Menu;
use App\Models\PesananLapak;
use App\Models\User;

// Isi lonceng notifikasi di panel staf. Notifikasi tidak disimpan di tabel:
// dihitung langsung dari data yang ada (pesanan menunggu, stok menipis, akun lapak).
// Jadi tidak ada notifikasi basi: begitu pesanan dimasak atau stok ditambah, notifikasinya hilang.
class NotifikasiStaf
{
    /** @return list<array{jenis: string, judul: string, teks: string, url: string, waktu: ?string}> */
    public function untuk(User $u): array
    {
        return $u->adalahPengelola() ? $this->pengelola() : $this->penjual($u);
    }

    private function penjual(User $u): array
    {
        $lapak = $u->lapak;
        if (! $lapak) {
            return [];
        }

        $daftar = [];

        $baru = PesananLapak::query()->with('pesanan:id,nomor_antrean,nama_pemesan,sumber')
            ->where('lapak_id', $lapak->id)->where('status', 'diterima')
            ->latest('diterima_pada')->limit(5)->get();
        foreach ($baru as $b) {
            $daftar[] = [
                'jenis' => 'pesanan',
                'judul' => 'Pesanan baru #'.$b->pesanan?->nomor_antrean,
                'teks' => ($b->pesanan?->nama_pemesan ?: 'Pelanggan').' menunggu dimasak',
                'url' => route('penjual.pesanan.index'),
                'waktu' => ($b->diterima_pada ?? $b->created_at)?->locale('id')->diffForHumans(),
            ];
        }

        $semuaBaru = PesananLapak::query()->where('lapak_id', $lapak->id)->where('status', 'diterima')->count();
        if ($semuaBaru > $baru->count()) {
            $daftar[] = [
                'jenis' => 'pesanan',
                'judul' => '+'.($semuaBaru - $baru->count()).' pesanan lain menunggu',
                'teks' => 'Buka Pesanan masuk untuk melihat semuanya',
                'url' => route('penjual.pesanan.index'),
                'waktu' => null,
            ];
        }

        $menipis = Menu::query()->where('lapak_id', $lapak->id)->where('tersedia', true)
            ->where('stok', '<=', Menu::BATAS_STOK_MENIPIS)->orderBy('stok')->limit(3)->get(['id', 'nama', 'stok']);
        foreach ($menipis as $m) {
            $daftar[] = [
                'jenis' => 'stok',
                'judul' => $m->stok > 0 ? "Stok {$m->nama} tinggal {$m->stok}" : "{$m->nama} habis",
                'teks' => 'Tambah stok di Menu & stok',
                'url' => route('penjual.menu.index'),
                'waktu' => null,
            ];
        }

        return $daftar;
    }

    private function pengelola(): array
    {
        $daftar = [];

        $perlu = Lapak::query()->with('penjual:id,name,email_verified_at')
            ->whereHas('penjual', fn ($q) => $q->whereNull('email_verified_at'))->orderBy('nomor')->get();
        foreach ($perlu as $l) {
            $daftar[] = [
                'jenis' => 'akun',
                'judul' => "Lapak {$l->nomor} perlu setup akun",
                'teks' => ($l->penjual?->name ?? 'Penjual').' belum mengatur kata sandi',
                'url' => route('pengelola.lapak.index'),
                'waktu' => null,
            ];
        }

        $tutup = Lapak::query()->where('status', 'tutup')->orderBy('nomor')->get(['id', 'nomor', 'nama']);
        foreach ($tutup as $l) {
            $daftar[] = [
                'jenis' => 'lapak',
                'judul' => "Lapak {$l->nomor} · {$l->nama} tutup",
                'teks' => 'Pelanggan belum bisa memesan dari lapak ini',
                'url' => route('pengelola.lapak.index'),
                'waktu' => null,
            ];
        }

        return $daftar;
    }
}
