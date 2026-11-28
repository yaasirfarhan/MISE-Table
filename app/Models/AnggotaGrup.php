<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// [DANI · Tugas 3 · M-02/M-06] Anggota keranjang grup. Tabel: anggota_grup.
// Dibuat Dani karena model ini belum ada di main. Token dan email disembunyikan dari
// serialisasi (PRD 10.2); keduanya hanya diisi oleh server, tidak pernah dari form.
class AnggotaGrup extends Model
{
    protected $table = 'anggota_grup';

    protected $fillable = [
        'keranjang_grup_id', 'nama', 'email', 'token', 'adalah_pembuat', 'dibatalkan_pada',
    ];

    protected $hidden = ['token', 'email'];

    protected function casts(): array
    {
        return [
            'adalah_pembuat'  => 'boolean',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function grup(): BelongsTo
    {
        return $this->belongsTo(KeranjangGrup::class, 'keranjang_grup_id');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemKeranjangGrup::class);
    }

    // Anggota yang bagiannya belum dibatalkan (Batalkan bagianku, PRD 8.6).
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('dibatalkan_pada');
    }
}
