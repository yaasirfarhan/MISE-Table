<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// [DANI · Tugas 3 · M-02/M-06] Keranjang grup (pesan bareng). Tabel: keranjang_grup.
// Dibuat Dani karena model ini belum ada di main. Jika Tugas 1 sudah punya versinya,
// pakai versi mereka dan pertahankan konstanta serta method bisaDigabungi() di bawah.
class KeranjangGrup extends Model
{
    public const STATUS_TERBUKA  = 'terbuka';
    public const STATUS_TERKUNCI = 'terkunci';
    public const STATUS_CHECKOUT = 'checkout';
    public const STATUS_BATAL    = 'batal';

    // PRD 8.3
    public const MAKS_ANGGOTA = 10;
    public const MASA_BERLAKU_MENIT = 60;

    protected $table = 'keranjang_grup';

    protected $fillable = [
        'kantin_id', 'kode', 'status', 'izinkan_talangan', 'nomor_meja', 'kedaluwarsa_pada',
    ];

    protected function casts(): array
    {
        return [
            'izinkan_talangan' => 'boolean',
            'kedaluwarsa_pada' => 'datetime',
        ];
    }

    public function kantin(): BelongsTo
    {
        return $this->belongsTo(Kantin::class);
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaGrup::class);
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemKeranjangGrup::class);
    }

    // PRD 8.3: kode hanya bisa dipakai bergabung bila grup masih terbuka dan belum lewat 60 menit.
    // Terkunci, checkout, batal, atau kedaluwarsa = tertutup.
    public function bisaDigabungi(): bool
    {
        return $this->status === self::STATUS_TERBUKA
            && $this->kedaluwarsa_pada !== null
            && $this->kedaluwarsa_pada->isFuture();
    }
}
