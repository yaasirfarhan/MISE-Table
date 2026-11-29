<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

// Data contoh untuk semua anggota. Semua akun memakai kata sandi: password
// Jalankan: php artisan migrate:fresh --seed
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $sandi = Hash::make('password');

        $kantinId = DB::table('kantin')->insertGetId([
            'nama' => 'Kantin Teknik',
            'lokasi' => 'Gedung Fakultas Teknik, lantai dasar',
            'jam_buka' => '07:00',
            'jam_tutup' => '16:00',
            'batas_bayar_menit' => 10,
            'izinkan_talangan' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('users')->insert([
            'name' => 'Pak Rahmat',
            'email' => 'pengelola@mise.test',
            'password' => $sandi,
            'peran' => 'pengelola',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $lapakList = [
            ['nomor' => 2, 'nama' => 'Nasi & Lauk', 'penjual' => 'Bu Ani', 'email' => 'ani@mise.test', 'status' => 'buka', 'menu' => [
                ['Nasi Ayam Goreng', 'Nasi', 15000, 20, 10, 'Ayam goreng bumbu kuning, sambal'],
                ['Nasi Ikan Bakar', 'Nasi', 18000, 12, 15, 'Ikan bakar kecap, lalapan'],
                ['Nasi Telur Balado', 'Nasi', 12000, 25, 8, 'Telur rebus sambal balado'],
            ]],
            ['nomor' => 3, 'nama' => 'Mie & Bakso', 'penjual' => 'Pak Hasan', 'email' => 'hasan@mise.test', 'status' => 'buka', 'menu' => [
                ['Bakso Urat', 'Bakso', 15000, 30, 7, 'Kuah kaldu sapi, mi kuning'],
                ['Mie Ayam', 'Mie', 13000, 25, 8, 'Ayam kecap, pangsit renyah'],
                ['Mie Goreng Spesial', 'Mie', 14000, 0, 10, 'Telur, bakso, sayur'], // stok habis, untuk uji
            ]],
            ['nomor' => 5, 'nama' => 'Minuman', 'penjual' => 'Kak Wulan', 'email' => 'wulan@mise.test', 'status' => 'buka', 'menu' => [
                ['Es Teh Manis', 'Minuman', 4000, 50, 2, 'Teh melati, gula aren'],
                ['Es Jeruk', 'Minuman', 6000, 40, 3, 'Jeruk peras segar'],
                ['Kopi Susu', 'Minuman', 10000, 30, 4, 'Robusta, susu kental manis'],
            ]],
            ['nomor' => 6, 'nama' => 'Jajanan', 'penjual' => 'Pak Yusuf', 'email' => 'yusuf@mise.test', 'status' => 'tutup', 'menu' => [
                ['Pisang Goreng', 'Jajanan', 5000, 20, 5, 'Pisang kepok, tepung renyah'],
            ]],
        ];

        foreach ($lapakList as $lapak) {
            $penjualId = DB::table('users')->insertGetId([
                'name' => $lapak['penjual'],
                'email' => $lapak['email'],
                'password' => $sandi,
                'peran' => 'penjual',
                // Akun contoh dianggap sudah mengatur sandinya. Lapak 6 sengaja belum,
                // supaya status "Perlu atur kata sandi" di A-01 tetap bisa didemokan.
                'email_verified_at' => $lapak['nomor'] === 6 ? null : $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $lapakId = DB::table('lapak')->insertGetId([
                'kantin_id' => $kantinId,
                'penjual_id' => $penjualId,
                'nomor' => $lapak['nomor'],
                'nama' => $lapak['nama'],
                'status' => $lapak['status'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($lapak['menu'] as [$nama, $kategori, $harga, $stok, $waktuMasak, $deskripsi]) {
                DB::table('menu')->insert([
                    'lapak_id' => $lapakId,
                    'nama' => $nama,
                    'deskripsi' => $deskripsi,
                    // Foto contoh dari `php artisan menu:foto-contoh` (public/img/menu), bila sudah diunduh.
                    'foto' => is_file(public_path('img/menu/' . Str::slug($nama) . '.jpg')) ? 'img/menu/' . Str::slug($nama) . '.jpg' : null,
                    'kategori' => $kategori,
                    'harga' => $harga,
                    'stok' => $stok,
                    'waktu_masak_menit' => $waktuMasak,
                    'tersedia' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
