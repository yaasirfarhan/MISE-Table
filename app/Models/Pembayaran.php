<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    public const METODE_TUNAI = 'tunai';
    public const METODE_QRIS  = 'qris';

    public const STATUS_MENUNGGU    = 'menunggu';
    public const STATUS_LUNAS       = 'lunas';
    public const STATUS_KEDALUWARSA = 'kedaluwarsa';
    public const STATUS_BATAL       = 'batal';

    protected $table = 'pembayaran';

    protected $fillable = [
        'pesanan_id', 'anggota_grup_id', 'dibayar_oleh_anggota_id', 'metode',
        'jumlah', 'status', 'uang_diterima', 'kembalian',
        'midtrans_order_id', 'midtrans_transaction_id', 'qris_string',
        'batas_bayar', 'dibayar_pada', 'nomor_struk', 'email_terkirim_pada',
        'status_refund',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'              => 'integer',
            'uang_diterima'       => 'integer',
            'kembalian'           => 'integer',
            'batas_bayar'         => 'datetime',
            'dibayar_pada'        => 'datetime',
            'email_terkirim_pada' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    // Pemilik tagihan pada pesanan grup (null untuk solo dan kasir).
    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaGrup::class, 'anggota_grup_id');
    }

    // Talangan: anggota yang benar-benar membayar (pembuat grup). Null = dibayar pemiliknya.
    public function pembayar(): BelongsTo
    {
        return $this->belongsTo(AnggotaGrup::class, 'dibayar_oleh_anggota_id');
    }
}
