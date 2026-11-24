<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapak extends Model
{
    protected $table = 'lapak';

    protected $fillable = ['kantin_id', 'penjual_id', 'nomor', 'nama', 'status'];

    public function kantin(): BelongsTo
    {
        return $this->belongsTo(Kantin::class);
    }

    public function penjual(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penjual_id');
    }

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class);
    }
}