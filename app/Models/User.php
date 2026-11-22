<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PERAN_PENGELOLA = 'pengelola';
    public const PERAN_PENJUAL   = 'penjual';

    /** Halaman awal per peran. Tambah peran baru cukup di sini. */
    private const BERANDA = [
        self::PERAN_PENGELOLA => '/pengelola/laporan',
        self::PERAN_PENJUAL   => '/penjual/menu',
    ];

    /**
     * 'peran' SENGAJA tidak ada di sini (PRD §10.1, mass assignment).
     * Isi lewat $user->peran = ... atau forceFill() di kode server/seeder.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'peran',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function beranda(): string
    {
        return self::BERANDA[$this->peran] ?? '/';
    }

    public function adalahPengelola(): bool
    {
        return $this->peran === self::PERAN_PENGELOLA;
    }

    public function adalahPenjual(): bool
    {
        return $this->peran === self::PERAN_PENJUAL;
    }
    
    public function lapak()
    {
        return $this->hasOne(Lapak::class, 'penjual_id');
    }
}
