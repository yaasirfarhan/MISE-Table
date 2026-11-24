<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kantin extends Model
{
    protected $table = 'kantin';

    protected $fillable = ['nama', 'lokasi', 'jam_buka', 'jam_tutup', 'batas_bayar_menit', 'izinkan_talangan'];

    protected function casts(): array
    {
        return ['izinkan_talangan' => 'boolean'];
    }

    public function lapak(): HasMany
    {
        return $this->hasMany(Lapak::class);
    }
}
