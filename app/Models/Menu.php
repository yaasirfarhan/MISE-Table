<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    // Batas stok yang dianggap "menipis" di halaman penjual.
    public const BATAS_STOK_MENIPIS = 10;

    protected $table = 'menu';

    protected $fillable = [
        'lapak_id', 'nama', 'deskripsi', 'foto', 'kategori',
        'harga', 'stok', 'waktu_masak_menit', 'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'lapak_id' => 'integer',
            'harga' => 'integer',
            'stok' => 'integer',
            'waktu_masak_menit' => 'integer',
            'tersedia' => 'boolean',
            'rating_rata' => 'float',
            'jumlah_rating' => 'integer',
        ];
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function stokMenipis(): bool
    {
        return $this->stok > 0 && $this->stok <= self::BATAS_STOK_MENIPIS;
    }

    public function kurangiStok(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new \InvalidArgumentException('Jumlah harus lebih dari 0.');
        }

        if ($this->stok < $jumlah) {
            throw new \RuntimeException("Stok {$this->nama} tidak cukup. Sisa {$this->stok} porsi.");
        }

        $this->stok -= $jumlah;
        $this->save();
    }

    public function kembalikanStok(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new \InvalidArgumentException('Jumlah harus lebih dari 0.');
        }

        $this->stok += $jumlah;
        $this->save();
    }

    public function tandaiHabis(): void
    {
        $this->stok = 0;
        $this->save();
    }

    // Alamat foto untuk tag <img>. Foto bisa berasal dari dua tempat:
    //  - upload penjual (P-04)        → storage/app/public/menu/...  → /storage/menu/...
    //  - foto contoh seeder (public)  → public/img/menu/...           → /img/menu/...
    public function alamatFoto(): ?string
    {
        if (! $this->foto) {
            return null;
        }
        if (str_starts_with($this->foto, 'http') || str_starts_with($this->foto, '/')) {
            return $this->foto;
        }

        return asset(str_starts_with($this->foto, 'img/') ? $this->foto : 'storage/' . $this->foto);
    }
}
