<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    // Nilai kolom 'sumber' dan 'status' ditulis sebagai konstanta,
    // supaya tidak ada salah ketik seperti 'kasr' atau 'diterusakn' di kode lain.
    public const SUMBER_ONLINE = 'online';
    public const SUMBER_KASIR  = 'kasir';

    public const STATUS_MENUNGGU_BAYAR = 'menunggu_bayar';
    public const STATUS_DITERUSKAN     = 'diteruskan';
    public const STATUS_BATAL          = 'batal';

    protected $table = 'pesanan';

    protected $fillable = [
        'kantin_id', 'keranjang_grup_id', 'dibuat_oleh', 'sumber', 'jenis',
        'nomor_transaksi', 'tanggal', 'nomor_antrean', 'token_akses',
        'nama_pemesan', 'email_pemesan', 'total', 'status',
        'batas_bayar', 'diteruskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'         => 'date',
            'nomor_antrean'   => 'integer',
            'total'           => 'integer',
            'batas_bayar'     => 'datetime',
            'diteruskan_pada' => 'datetime',
        ];
    }

    public function kantin(): BelongsTo
    {
        return $this->belongsTo(Kantin::class);
    }

    // Hanya terisi untuk pesanan grup.
    public function keranjangGrup(): BelongsTo
    {
        return $this->belongsTo(KeranjangGrup::class);
    }

    // Satu pesanan dibagi per lapak (misal: nasi dari Lapak 2, es teh dari Lapak 5).
    public function bagianLapak(): HasMany
    {
        return $this->hasMany(PesananLapak::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    // Penjual yang membuat pesanan lewat kasir (kosong kalau pesanan online).
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}