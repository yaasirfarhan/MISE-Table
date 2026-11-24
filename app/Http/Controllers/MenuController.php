<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\KatalogService;
use App\Services\KeranjangSolo;

// [MAGFIRAH · Tugas 2 · M-03] Controller halaman detail menu pelanggan.
class MenuController extends Controller
{
    // [MAGFIRAH · M-03] Detail satu menu. Menu tidak ditemukan otomatis 404.
    public function show(Menu $menu, KatalogService $katalog, KeranjangSolo $keranjang)
    {
        $menu->load('lapak');
        $katalog->lengkapi([$menu]);

        // Porsi yang masih boleh ditambah = stok dikurangi yang sudah ada di keranjang.
        $sudahDiKeranjang = $keranjang->jumlahMenu($menu->id);
        $sisaBisaDitambah = max(0, (int) $menu->stok - $sudahDiKeranjang);

        return view('pelanggan.detail-menu', [
            'menu' => $menu,
            'lapak' => $menu->lapak,
            'sudahDiKeranjang' => $sudahDiKeranjang,
            'sisaBisaDitambah' => $sisaBisaDitambah,
            'maks' => min(20, $sisaBisaDitambah), // sama dengan batas 20 di KeranjangController
            'ringkasan' => $keranjang->ringkasan(),
        ]);
    }
}