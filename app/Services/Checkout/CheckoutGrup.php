<?php

namespace App\Services\Checkout;

use App\Models\AnggotaGrup;
use App\Models\KeranjangGrup;
use App\Models\Pesanan;
use App\Services\Grup\SplitBillService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// [DANI · Tugas 3] Checkout pesanan grup (PRD 7.2 dan 8.4).
// Mewarisi Checkout (Tugas 1) seperti CheckoutSolo: memakai proses bersama yang sama
// (kunci menu, cek stok, simpan pesanan, kurangi stok). Yang berbeda hanya:
//  - item diambil dari keranjang grup, setiap item membawa anggota pemiliknya,
//  - tagihan dibuat SATU PER ANGGOTA oleh SplitBillService (bukan satu tagihan seperti solo).
// Inilah polymorphism: pemanggil cukup memanggil proses(), perilakunya sesuai jenis checkout.
class CheckoutGrup extends Checkout
{
    public function __construct(private readonly SplitBillService $splitBill)
    {
    }

    // $data = ['grup' => KeranjangGrup, 'pembuat' => AnggotaGrup]
    public function proses(array $data): object
    {
        /** @var KeranjangGrup $grup */
        $grup = $data['grup'];
        /** @var AnggotaGrup $pembuat */
        $pembuat = $data['pembuat'];

        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($grup, $pembuat) {
                    // Kunci grup: dua klik checkout bersamaan → yang kedua melihat status "checkout".
                    $grup = KeranjangGrup::with('kantin')->lockForUpdate()->findOrFail($grup->id);

                    if (! $pembuat->adalah_pembuat || (int) $pembuat->keranjang_grup_id !== (int) $grup->id) {
                        throw new CheckoutGagal(['Hanya pembuat grup yang bisa checkout.']);
                    }
                    if ($grup->status !== KeranjangGrup::STATUS_TERKUNCI) {
                        throw new CheckoutGagal(['Kunci grup dulu sebelum checkout, supaya isi keranjang tidak berubah.']);
                    }
                    if ($grup->kedaluwarsa_pada?->isPast()) {
                        throw new CheckoutGagal(['Grup sudah lewat 60 menit dan ditutup.']);
                    }

                    // Item anggota yang masih aktif (anggota yang membatalkan diri tidak ikut).
                    $baris = $grup->item()
                        ->whereHas('anggota', fn ($q) => $q->whereNull('dibatalkan_pada'))
                        ->orderBy('id')
                        ->get()
                        ->map(fn ($i) => [
                            'menu_id'         => $i->menu_id,
                            'jumlah'          => $i->jumlah,
                            'catatan'         => (string) $i->catatan,
                            'anggota_grup_id' => $i->anggota_grup_id,
                        ])->all();

                    if ($baris === []) {
                        throw new CheckoutGagal(['Keranjang grup masih kosong.']);
                    }

                    $menu = $this->ambilMenuTerkunci($baris);
                    $menit = (int) ($grup->kantin->batas_bayar_menit ?: 10);

                    $row = $this->simpanPesanan([
                        'kantin_id'         => $grup->kantin_id,
                        'keranjang_grup_id' => $grup->id,
                        'jenis'             => 'grup',
                        'nama_pemesan'      => $pembuat->nama,
                        'email_pemesan'     => $pembuat->email,
                        'batas_bayar'       => now()->addMinutes($menit),
                    ], $menu, $baris);

                    $pesanan = Pesanan::findOrFail($row->id);
                    $this->splitBill->buatTagihan($pesanan);
                    $grup->update(['status' => KeranjangGrup::STATUS_CHECKOUT]);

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
