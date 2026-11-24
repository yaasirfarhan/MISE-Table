<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PesananLapak extends Model
{
    public const STATUS_MENUNGGU_BAYAR = 'menunggu_bayar';
    public const STATUS_DITERIMA       = 'diterima';
    public const STATUS_DIMASAK        = 'dimasak';
    public const STATUS_SIAP           = 'siap';
    public const STATUS_SELESAI        = 'selesai';
    public const STATUS_BATAL          = 'batal';

    protected $table = 'pesanan_lapak';

    protected $fillable = [
        'pesanan_id', 'lapak_id', 'subtotal', 'status', 'kode_ambil',
        'kode_dipakai_pada', 'alasan_batal', 'diterima_pada', 'dimasak_pada',
        'siap_pada', 'selesai_pada', 'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'          => 'integer',
            'kode_dipakai_pada' => 'datetime',
            'diterima_pada'     => 'datetime',
            'dimasak_pada'      => 'datetime',
            'siap_pada'         => 'datetime',
            'selesai_pada'      => 'datetime',
            'dibatalkan_pada'   => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPesanan::class);
    }
}