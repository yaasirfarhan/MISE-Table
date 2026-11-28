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

    // Kolom waktu yang diisi saat bagian masuk ke status tertentu (dipakai rekap dan status pelanggan).
    public const KOLOM_WAKTU = [
        self::STATUS_DITERIMA => 'diterima_pada',
        self::STATUS_DIMASAK  => 'dimasak_pada',
        self::STATUS_SIAP     => 'siap_pada',
        self::STATUS_SELESAI  => 'selesai_pada',
        self::STATUS_BATAL    => 'dibatalkan_pada',
    ];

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

    // Satu-satunya pintu untuk mengganti status (encapsulation): status dan kolom waktunya
    // selalu berubah bersama, jadi tidak ada bagian yang "siap" tapi siap_pada kosong.
    // Aturan boleh/tidaknya pindah status ada di PesananStatusService.
    public function ubahStatus(string $status): void
    {
        if (! isset(self::KOLOM_WAKTU[$status])) {
            throw new \InvalidArgumentException("Status {$status} tidak dikenal.");
        }

        $this->status = $status;
        $this->{self::KOLOM_WAKTU[$status]} = now();
        $this->save();
    }
}
