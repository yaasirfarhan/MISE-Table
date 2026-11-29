<?php

namespace App\Services;

use App\Models\Lapak;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\PesananLapak;
use App\Models\User;
use App\Services\Pembayaran\MetodePembayaran;
use App\Services\Pembayaran\PembayaranQris;
use App\Support\KodeGenerator;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KasirService
{
    // KasirService butuh PesananStatusService untuk membatalkan pesanan.
    // Laravel otomatis membuatkan dan mengirimkannya (dependency injection).
    public function __construct(private readonly PesananStatusService $status)
    {
    }

    /**
     * Membuat pesanan kasir lalu membayarnya.
     *
     * @param  array<int, int>  $keranjang  [menu_id => jumlah], misal [1 => 2, 3 => 1]
     */
    public function buatPesanan(
        Lapak $lapak,
        User $penjual,
        array $keranjang,
        MetodePembayaran $metode,
        ?string $namaPemesan = null,
        ?string $emailPemesan = null,
    ): Pesanan {
        $keranjang = array_filter($keranjang, fn ($jumlah) => (int) $jumlah > 0);

        if ($keranjang === []) {
            throw new DomainException('Keranjang masih kosong.');
        }

        // Semua langkah di dalam transaction: berhasil semua, atau batal semua.
        return DB::transaction(function () use ($lapak, $penjual, $keranjang, $metode, $namaPemesan, $emailPemesan) {
            $daftarMenu = $this->kunciMenu($lapak, array_keys($keranjang));

            // 1-2. Periksa setiap menu dan hitung total
            $total = 0;
            $baris = [];
            foreach ($keranjang as $menuId => $jumlah) {
                $menu = $daftarMenu->get($menuId);
                $jumlah = (int) $jumlah;

                if (! $menu) {
                    throw new DomainException('Ada menu yang tidak ditemukan di lapak ini.');
                }
                if (! $menu->tersedia) {
                    throw new DomainException("{$menu->nama} sedang tidak tersedia.");
                }
                if ($menu->stok < $jumlah) {
                    throw new DomainException("Stok {$menu->nama} tinggal {$menu->stok} porsi.");
                }

                $subtotal = $menu->harga * $jumlah;
                $total += $subtotal;
                $baris[] = [$menu, $jumlah, $subtotal];
            }

            // 3. Buat pesanan, bagian lapak, dan item
            $pesanan = Pesanan::create([
                'kantin_id'       => $lapak->kantin_id,
                'dibuat_oleh'     => $penjual->id,
                'sumber'          => Pesanan::SUMBER_KASIR,
                'jenis'           => 'solo',
                'nomor_transaksi' => KodeGenerator::nomorTransaksi(),
                'tanggal'         => today()->toDateString(), // sama dengan Checkout: simpan tanggal saja
                'nama_pemesan'    => $namaPemesan,
                'email_pemesan'   => $emailPemesan,
                // Token hanya dibuat kalau ada email, supaya struk email bisa memuat tautan status/rating.
                'token_akses'     => $emailPemesan ? KodeGenerator::token() : null,
                'total'           => $total,
                'status'          => Pesanan::STATUS_MENUNGGU_BAYAR,
            ]);

            $bagian = $pesanan->bagianLapak()->create([
                'lapak_id'   => $lapak->id,
                'subtotal'   => $total,
                'status'     => PesananLapak::STATUS_MENUNGGU_BAYAR,
                'kode_ambil' => KodeGenerator::kodeAmbilUnik(),
            ]);

            foreach ($baris as [$menu, $jumlah, $subtotal]) {
                $bagian->item()->create([
                    'menu_id'      => $menu->id,
                    'nama_menu'    => $menu->nama,   // salinan, supaya struk lama tidak berubah
                    'harga_satuan' => $menu->harga,
                    'jumlah'       => $jumlah,
                    'subtotal'     => $subtotal,
                ]);

                // 4. Kurangi stok (method dari model Menu yang kita buat di P-04)
                $menu->kurangiStok($jumlah);
            }

            // 5. Bayar. Di sinilah polymorphism bekerja:
            //    KasirService tidak tahu (dan tidak perlu tahu) ini tunai atau QRIS.
            $pembayaran = $metode->bayar($pesanan);

            // 6. Tunai langsung lunas → teruskan ke dapur. QRIS menunggu dulu.
            if ($pembayaran->status === Pembayaran::STATUS_LUNAS) {
                $this->teruskan($pesanan);
            }

            return $pesanan->load('bagianLapak.item', 'pembayaran');
        });
    }

    // Dipanggil saat kasir menekan "Cek pembayaran" atau saat halaman QR dibuka setelah waktu habis.
    public function periksaQris(Pembayaran $pembayaran, PembayaranQris $qris): Pesanan
    {
        return DB::transaction(function () use ($pembayaran, $qris) {
            $qris->cekStatus($pembayaran);
            $pesanan = $pembayaran->pesanan;

            if ($pesanan->status === Pesanan::STATUS_MENUNGGU_BAYAR) {
                if ($pembayaran->status === Pembayaran::STATUS_LUNAS) {
                    $this->teruskan($pesanan);
                } elseif (in_array($pembayaran->status, [Pembayaran::STATUS_KEDALUWARSA, Pembayaran::STATUS_BATAL], true)) {
                    $this->status->batalkanKarenaTidakDibayar($pesanan); // stok kembali
                }
            }

            return $pesanan->fresh(['bagianLapak.item', 'pembayaran']);
        });
    }

    // Pesanan lunas → dapat nomor antrean, dan lapak mulai menerimanya.
    private function teruskan(Pesanan $pesanan): void
    {
        $pesanan->update([
            'status'          => Pesanan::STATUS_DITERUSKAN,
            'nomor_antrean'   => KodeGenerator::nomorAntrean($pesanan->kantin_id, $pesanan->tanggal),
            'diteruskan_pada' => now(),
        ]);

        $pesanan->bagianLapak()->update([
            'status'        => PesananLapak::STATUS_DITERIMA,
            'diterima_pada' => now(),
        ]);
    }

    // Ambil menu milik lapak ini saja, sekaligus "dikunci" sampai transaksi selesai.
    private function kunciMenu(Lapak $lapak, array $daftarId): Collection
    {
        return Menu::whereIn('id', $daftarId)
            ->where('lapak_id', $lapak->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }
}
