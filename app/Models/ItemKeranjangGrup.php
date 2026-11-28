<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// [Tugas 1] Item di keranjang grup (tabel item_keranjang_grup). Setiap item tercatat milik
// satu anggota, supaya split bill dan talangan tahu siapa pemilik item (PRD 8.5).
// Dipakai Tugas 3 untuk M-05 Keranjang grup dan CheckoutGrup.
class ItemKeranjangGrup extends Model
{
    protected $table = 'item_keranjang_grup';

    protected $fillable = ['keranjang_grup_id', 'anggota_grup_id', 'menu_id', 'jumlah', 'catatan'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    public function grup(): BelongsTo
    {
        return $this->belongsTo(KeranjangGrup::class, 'keranjang_grup_id');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaGrup::class, 'anggota_grup_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }
}
