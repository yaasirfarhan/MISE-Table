<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KelolaMenuController extends Controller
{
        // Halaman utama P-04: hanya tabel, panel tertutup.
    public function index(Request $request)
    {
        return $this->tampilkan($request, null, false);
    }

    // Tabel + panel kanan berisi form "Tambah menu".
    public function create(Request $request)
    {
        return $this->tampilkan($request, null, true);
    }

    // Tabel + panel kanan berisi form "Ubah menu".
    public function edit(Request $request, Menu $menu)
    {
        $this->pastikanMilikSendiri($menu);

        return $this->tampilkan($request, $menu, true);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['tersedia'] = $request->boolean('tersedia');
        $data['foto'] = $this->simpanFoto($request);

        $this->lapakAktif()->menu()->create($data);

        return redirect()->route('penjual.menu.index')->with('pesan', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu)
    {
        $this->pastikanMilikSendiri($menu);

        $data = $this->validasi($request);
        $data['tersedia'] = $request->boolean('tersedia');

        $fotoBaru = $this->simpanFoto($request);
        if ($fotoBaru) {
            // Foto contoh seeder (public/img/menu) dipakai bersama, jadi tidak ikut dihapus.
            if ($menu->foto && ! str_starts_with($menu->foto, 'img/')) {
                Storage::disk('public')->delete($menu->foto);
            }
            $data['foto'] = $fotoBaru;
        } else {
            unset($data['foto']);
        }

        $menu->update($data);

        return redirect()->route('penjual.menu.index')->with('pesan', "{$menu->nama} berhasil diubah.");
    }

    public function tandaiHabis(Menu $menu)
    {
        $this->pastikanMilikSendiri($menu);

        $menu->tandaiHabis();

        return back()->with('pesan', "{$menu->nama} ditandai habis.");
    }

    public function ubahKetersediaan(Menu $menu)
    {
        $this->pastikanMilikSendiri($menu);

        $menu->tersedia = ! $menu->tersedia;
        $menu->save();

        $status = $menu->tersedia ? 'ditampilkan ke pelanggan' : 'disembunyikan dari pelanggan';

        return back()->with('pesan', "{$menu->nama} {$status}.");
    }

    // ---------- method bantu (private: hanya dipakai di class ini) ----------

    private function tampilkan(Request $request, ?Menu $dipilih, bool $panelTerbuka)
    {
        $lapak = $this->lapakAktif();

        $query = $lapak->menu()->orderBy('nama');

        if ($request->filled('cari')) {
            $query->where('nama', 'like', '%' . $request->input('cari') . '%');
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        return view('penjual.menu.index', [
            'lapak'          => $lapak,
            'menu'           => $query->get(),
            'dipilih'        => $dipilih,
            'daftarKategori' => $lapak->menu()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'jumlahAktif'    => $lapak->menu()->where('tersedia', true)->where('stok', '>', 0)->count(),
            'terakhirDiubah' => $lapak->menu()->max('updated_at'),
            'panelTerbuka' => $panelTerbuka,
        ]);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama'              => 'required|string|max:100',
            'deskripsi'         => 'nullable|string|max:160',
            'kategori'          => 'nullable|string|max:50',
            'harga'             => 'required|integer|min:0',
            'stok'              => 'required|integer|min:0',
            'waktu_masak_menit' => 'required|integer|min:1|max:120',
            'foto'              => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
    }

    private function simpanFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        // Disimpan di storage/app/public/menu dengan nama acak buatan Laravel.
        return $request->file('foto')->store('menu', 'public');
    }

    private function pastikanMilikSendiri(Menu $menu): void
    {
        abort_if($menu->lapak_id !== $this->lapakAktif()->id, 403);
    }

    private function lapakAktif(): Lapak
    {
        if (auth()->check()) {
            return Lapak::where('penjual_id', auth()->id())->firstOrFail();
        }

        // Sementara login tim belum jadi: hanya di laptop, pakai lapak pertama.
        abort_unless(app()->isLocal(), 403);

        return Lapak::firstOrFail();
    }
}