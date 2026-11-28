<?php

namespace App\Services\Checkout;

use App\Models\Menu;
use App\Services\KatalogService;
use App\Support\KodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// [Tugas 1] Kelas abstrak checkout (PRD 11). Awalnya ditulis Magfirah untuk M-04, lalu
// ditetapkan sebagai versi akhir Tugas 1.
// - abstract: tidak bisa dibuat langsung (new Checkout() ditolak), harus lewat turunannya.
// - proses() abstract: setiap turunan WAJIB punya proses() sendiri (CheckoutSolo, CheckoutGrup).
// - Method protected di bawah adalah proses bersama, diwarisi turunannya, supaya logika
//   stok dan penyimpanan pesanan tidak disalin ke banyak tempat.
abstract class Checkout
{
    // Kontrak: setiap jenis checkout menjalankan prosesnya sendiri dan mengembalikan baris pesanan.
    abstract public function proses(array $data): object;

    // Proses bersama 1: kunci baris menu (lockForUpdate) lalu validasi lapak buka, menu aktif,
    // dan stok cukup. Harus dipanggil di dalam DB::transaction.
    // $baris = [['menu_id', 'jumlah', ...], ...]
    protected function ambilMenuTerkunci(array $baris): Collection
    {
        $perMenu = collect($baris)->groupBy('menu_id')->map(fn ($g) => (int) $g->sum('jumlah'));

        // Urut id agar dua checkout bersamaan mengunci dalam urutan yang sama (hindari deadlock).
        $menu = Menu::query()->with('lapak')
            ->whereIn('id', $perMenu->keys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $katalog = app(KatalogService::class);
        $galat = [];

        foreach ($perMenu as $id => $jumlah) {
            $m = $menu->get($id);
            if (! $m) {
                $galat[] = 'Ada menu di keranjangmu yang sudah tidak tersedia.';
                continue;
            }
            if ($alasan = $katalog->alasan($m)) {
                $galat[] = match ($alasan) {
                    'Lapak tutup' => "{$m->lapak->nama} sedang tutup, {$m->nama} tidak bisa dipesan.",
                    'Tidak tersedia' => "{$m->nama} sedang tidak tersedia.",
                    default => "{$m->nama} sudah habis.",
                };
                continue;
            }
            if ($jumlah > (int) $m->stok) {
                $galat[] = "Stok {$m->nama} tinggal {$m->stok} porsi, sedangkan di keranjangmu {$jumlah} porsi.";
            }
        }

        if ($galat) {
            throw new CheckoutGagal(array_values(array_unique($galat)));
        }

        return $menu;
    }

    // Proses bersama 2: simpan pesanan, satu pesanan_lapak per lapak, item dengan salinan
    // nama dan harga, lalu kurangi stok. Harga dan total dihitung dari menu yang terkunci,
    // bukan dari data yang dikirim browser (PRD 8.1). Dipanggil di dalam DB::transaction.
    // $header: kantin_id, jenis, nama_pemesan, email_pemesan, batas_bayar, keranjang_grup_id?
    // $baris: menu_id, jumlah, catatan?, anggota_grup_id?
    protected function simpanPesanan(array $header, Collection $menu, array $baris): object
    {
        $sekarang = now();
        $perLapak = collect($baris)->groupBy(fn ($b) => $menu[$b['menu_id']]->lapak_id);
        $subtotalLapak = $perLapak->map(
            fn ($items) => (int) $items->sum(fn ($b) => $menu[$b['menu_id']]->harga * (int) $b['jumlah'])
        );

        $pesananId = DB::table('pesanan')->insertGetId([
            'kantin_id' => $header['kantin_id'],
            'keranjang_grup_id' => $header['keranjang_grup_id'] ?? null,
            'dibuat_oleh' => null,
            'sumber' => 'online',
            'jenis' => $header['jenis'],
            'nomor_transaksi' => KodeGenerator::nomorTransaksi($sekarang),
            'tanggal' => $sekarang->toDateString(),
            'nomor_antrean' => null,               // diisi saat pesanan diteruskan (setelah lunas)
            'token_akses' => KodeGenerator::token(),
            'nama_pemesan' => $header['nama_pemesan'],
            'email_pemesan' => $header['email_pemesan'],
            'total' => (int) $subtotalLapak->sum(),
            'status' => 'menunggu_bayar',
            'batas_bayar' => $header['batas_bayar'],
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        foreach ($perLapak as $lapakId => $items) {
            $bagianId = DB::table('pesanan_lapak')->insertGetId([
                'pesanan_id' => $pesananId,
                'lapak_id' => $lapakId,
                'subtotal' => $subtotalLapak[$lapakId],
                'status' => 'menunggu_bayar',
                'kode_ambil' => KodeGenerator::kodeAmbilUnik(),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            foreach ($items as $b) {
                $m = $menu[$b['menu_id']];
                $jumlah = (int) $b['jumlah'];
                DB::table('item_pesanan')->insert([
                    'pesanan_lapak_id' => $bagianId,
                    'menu_id' => $m->id,
                    'anggota_grup_id' => $b['anggota_grup_id'] ?? null,
                    'nama_menu' => $m->nama,          // salinan: perubahan menu tidak mengubah transaksi
                    'harga_satuan' => (int) $m->harga, // salinan harga
                    'jumlah' => $jumlah,
                    'subtotal' => (int) $m->harga * $jumlah,
                    'catatan' => ($b['catatan'] ?? '') !== '' ? $b['catatan'] : null,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ]);
            }
        }

        // Kurangi stok lewat method model (menolak stok minus), satu kali per menu.
        foreach (collect($baris)->groupBy('menu_id') as $menuId => $items) {
            $menu[$menuId]->kurangiStok((int) $items->sum('jumlah'));
        }

        return DB::table('pesanan')->find($pesananId);
    }
}