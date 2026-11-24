<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// [MAGFIRAH · Tugas 2 · M-01/M-03] Mengisi kolom menu.foto dengan foto di public/img/menu.
// Dipisah dari DatabaseSeeder (milik Tugas 1). Jalankan setelah migrate:fresh --seed:
//   php artisan db:seed --class=FotoMenuSeeder
class FotoMenuSeeder extends Seeder
{
    public function run(): void
    {
        $foto = [
            'Nasi Ayam Goreng' => 'nasi-ayam-goreng.jpg',
            'Nasi Ikan Bakar' => 'nasi-ikan-bakar.jpg',
            'Nasi Telur Balado' => 'nasi-telur-balado.png',
            'Bakso Urat' => 'bakso-urat.jpeg',
            'Mie Ayam' => 'mi-ayam.jpg',
            'Mie Goreng Spesial' => 'mi-goreng.jpg',
            'Es Teh Manis' => 'es-teh.jpg',
            'Es Jeruk' => 'es-jeruk.jpg',
            'Kopi Susu' => 'kopi-susu.jpg',
            'Pisang Goreng' => 'pisang-goreng.jpeg',
        ];

        foreach ($foto as $nama => $berkas) {
            DB::table('menu')->where('nama', $nama)->update(['foto' => 'img/menu/'.$berkas]);
        }
    }
}