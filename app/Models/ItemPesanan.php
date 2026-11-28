<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPesanan extends Model
{
    protected $table = 'item_pesanan';

    protected $fillable = [
        'pesanan_lapak_id', 'menu_id', 'anggota_grup_id', 'nama_menu',
        'harga_satuan', 'jumlah', 'subtotal', 'catatan',
        'dibatalkan', 'stok_dikembalikan',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan'      => 'integer',
            'jumlah'            => 'integer',
            'subtotal'          => 'integer',
            'dibatalkan'        => 'boolean',
            'stok_dikembalikan' => 'boolean',
        ];
    }

    public function pesananLapak(): BelongsTo
    {
        return $this->belongsTo(PesananLapak::class);
    }

    // Bisa null kalau menunya sudah dihapus; nama & harga tetap tersimpan di item.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    // Pemilik item pada pesanan grup (null untuk pesanan solo dan kasir).
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaGrup::class, 'anggota_grup_id');
    }
}
