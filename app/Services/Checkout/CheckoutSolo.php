<?php

namespace App\Services\Checkout;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// [MAGFIRAH · Tugas 2 · M-04] Checkout pesanan solo (PRD 7.1 dan 13).
// Mewarisi Checkout (Tugas 1): satu pesanan, satu pesanan_lapak per lapak, item dengan
// salinan harga, token akses, dan SATU tagihan QRIS. Semua dalam satu transaksi database;
// jika ada yang gagal, tidak ada data yang tersimpan dan stok tidak berubah.
class CheckoutSolo extends Checkout
{
    // [MAGFIRAH] $data = ['nama' => string, 'email' => string, 'baris' => [['menu_id','jumlah','catatan'], ...]]
    // Mengembalikan baris pesanan (stdClass). Melempar CheckoutGagal bila ditolak.
    public function proses(array $data): object
    {
        $baris = array_values($data['baris'] ?? []);
        if ($baris === []) {
            throw new CheckoutGagal(['Keranjangmu masih kosong.']);
        }

        // Nomor transaksi dan kode ambil dibuat di dalam transaksi. Bila bertabrakan dengan
        // transaksi lain (kolom unik), seluruh transaksi diulang dengan nomor baru.
        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($data, $baris) {
                    $menu = $this->ambilMenuTerkunci($baris);
                    $kantinId = (int) $menu->first()->lapak->kantin_id;
                    $menitBayar = (int) DB::table('kantin')->where('id', $kantinId)->value('batas_bayar_menit') ?: 10;
                    $batasBayar = now()->addMinutes($menitBayar);

                    $pesanan = $this->simpanPesanan([
                        'kantin_id' => $kantinId,
                        'jenis' => 'solo',
                        'nama_pemesan' => $data['nama'],
                        'email_pemesan' => $data['email'],
                        'batas_bayar' => $batasBayar,
                    ], $menu, $baris);

                    // Satu tagihan QRIS. QRIS Midtrans dibuat oleh PembayaranQris/M-07 (Tugas 3):
                    // midtrans_order_id dan qris_string diisi di sana.
                    DB::table('pembayaran')->insert([
                        'pesanan_id' => $pesanan->id,
                        'anggota_grup_id' => null,
                        'metode' => 'qris',
                        'jumlah' => $pesanan->total,
                        'status' => 'menunggu',
                        'batas_bayar' => $batasBayar,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    return $pesanan;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }
    }
}