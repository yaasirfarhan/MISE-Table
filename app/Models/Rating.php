<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// [Tugas 1] Rating satu item pesanan (tabel rating). item_pesanan_id unik di database,
// jadi satu item hanya bisa dinilai sekali (PRD 8.12). Logika simpan ada di RatingService.
class Rating extends Model
{
    protected $table = 'rating';

    protected $fillable = ['item_pesanan_id', 'menu_id', 'bintang', 'tag', 'catatan'];

    protected function casts(): array
    {
        return [
            'bintang' => 'integer',
            'tag'     => 'array',
        ];
    }

    public function itemPesanan(): BelongsTo
    {
        return $this->belongsTo(ItemPesanan::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }
}
