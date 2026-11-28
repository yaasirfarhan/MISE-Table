<?php

namespace App\Services\Grup;

use App\Models\AnggotaGrup;
use App\Models\ItemKeranjangGrup;
use App\Models\KeranjangGrup;
use App\Models\Menu;
use App\Services\KatalogService;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [DANI · Tugas 3 · M-05] Isi keranjang grup (PRD 8.3).
 * - Anggota hanya mengubah item MILIKNYA, dan hanya saat grup terbuka.
 * - Hanya pembuat yang boleh mengunci / membuka kembali sebelum checkout.
 * Semua aturan dicek di server; tombol yang disembunyikan di tampilan hanya kenyamanan.
 */
class KeranjangGrupService
{
    public const MAKS_PORSI = 20;

    public function __construct(private readonly KatalogService $katalog)
    {
    }

    public function tambahItem(AnggotaGrup $saya, Menu $menu, int $jumlah, ?string $catatan): ItemKeranjangGrup
    {
        return DB::transaction(function () use ($saya, $menu, $jumlah, $catatan) {
            $grup = $this->grupTerbuka($saya);

            if ((int) $menu->lapak->kantin_id !== (int) $grup->kantin_id) {
                throw new DomainException('Menu ini bukan dari kantin grup ini.');
            }
            if ($alasan = $this->katalog->alasan($menu)) {
                throw new DomainException("{$menu->nama}: {$alasan}.");
            }

            $catatan = trim((string) $catatan) ?: null;

            // Menu + catatan yang sama digabung, supaya tidak ada dua baris kembar.
            $item = $grup->item()->where('anggota_grup_id', $saya->id)->where('menu_id', $menu->id)
                ->where(fn ($q) => $catatan === null ? $q->whereNull('catatan') : $q->where('catatan', $catatan))
                ->first();

            $baru = ($item?->jumlah ?? 0) + $jumlah;
            $this->cekJumlah($grup, $menu, $baru, $item?->id);

            if ($item) {
                $item->update(['jumlah' => $baru]);

                return $item;
            }

            return $grup->item()->create([
                'anggota_grup_id' => $saya->id,
                'menu_id'         => $menu->id,
                'jumlah'          => $jumlah,
                'catatan'         => $catatan,
            ]);
        });
    }

    // Jumlah 0 = hapus item.
    public function ubahJumlah(AnggotaGrup $saya, ItemKeranjangGrup $item, int $jumlah): void
    {
        DB::transaction(function () use ($saya, $item, $jumlah) {
            $grup = $this->grupTerbuka($saya);

            if ((int) $item->anggota_grup_id !== (int) $saya->id || (int) $item->keranjang_grup_id !== (int) $grup->id) {
                throw new DomainException('Kamu hanya bisa mengubah menu milikmu sendiri.');
            }

            if ($jumlah <= 0) {
                $item->delete();

                return;
            }

            $this->cekJumlah($grup, $item->menu, $jumlah, $item->id);
            $item->update(['jumlah' => $jumlah]);
        });
    }

    public function kunci(AnggotaGrup $saya): void
    {
        $this->ubahStatus($saya, KeranjangGrup::STATUS_TERBUKA, KeranjangGrup::STATUS_TERKUNCI);
    }

    public function buka(AnggotaGrup $saya): void
    {
        $this->ubahStatus($saya, KeranjangGrup::STATUS_TERKUNCI, KeranjangGrup::STATUS_TERBUKA);
    }

    // Grup yang tidak checkout dalam 60 menit dibatalkan (PRD 8.3). Dipanggil CekBatasBayar.
    public function tutupYangKedaluwarsa(): int
    {
        return KeranjangGrup::query()
            ->whereIn('status', [KeranjangGrup::STATUS_TERBUKA, KeranjangGrup::STATUS_TERKUNCI])
            ->where('kedaluwarsa_pada', '<=', now())
            ->update(['status' => KeranjangGrup::STATUS_BATAL]);
    }

    private function ubahStatus(AnggotaGrup $saya, string $dari, string $ke): void
    {
        DB::transaction(function () use ($saya, $dari, $ke) {
            $grup = KeranjangGrup::lockForUpdate()->findOrFail($saya->keranjang_grup_id);

            if (! $saya->adalah_pembuat) {
                throw new DomainException('Hanya pembuat grup yang bisa mengunci atau membuka grup.');
            }
            if ($grup->kedaluwarsa_pada?->isPast()) {
                throw new DomainException('Grup sudah lewat 60 menit dan ditutup.');
            }
            if ($grup->status !== $dari) {
                throw new DomainException('Status grup sudah berubah. Muat ulang halaman.');
            }
            if ($ke === KeranjangGrup::STATUS_TERKUNCI && ! $grup->item()->exists()) {
                throw new DomainException('Keranjang grup masih kosong.');
            }

            $grup->update(['status' => $ke]);
        });
    }

    private function grupTerbuka(AnggotaGrup $saya): KeranjangGrup
    {
        $grup = KeranjangGrup::lockForUpdate()->findOrFail($saya->keranjang_grup_id);

        if ($saya->dibatalkan_pada) {
            throw new DomainException('Kamu sudah keluar dari grup ini.');
        }
        if ($grup->status !== KeranjangGrup::STATUS_TERBUKA || $grup->kedaluwarsa_pada?->isPast()) {
            throw new DomainException($grup->status === KeranjangGrup::STATUS_TERKUNCI
                ? 'Grup sedang dikunci pembuat. Minta pembuat membuka kunci untuk mengubah menu.'
                : 'Grup sudah ditutup.');
        }

        return $grup;
    }

    // Jumlah 1–20 per baris, dan total porsi menu itu di seluruh grup tidak melebihi stok.
    private function cekJumlah(KeranjangGrup $grup, Menu $menu, int $jumlah, ?int $kecualiItemId): void
    {
        if ($jumlah < 1 || $jumlah > self::MAKS_PORSI) {
            throw new DomainException('Jumlah per menu 1 sampai ' . self::MAKS_PORSI . ' porsi.');
        }

        $diGrup = (int) $grup->item()->where('menu_id', $menu->id)
            ->when($kecualiItemId, fn ($q) => $q->whereKeyNot($kecualiItemId))->sum('jumlah');

        if ($diGrup + $jumlah > (int) $menu->stok) {
            throw new DomainException("Stok {$menu->nama} tinggal {$menu->stok} porsi (sudah {$diGrup} di grup).");
        }
    }
}
