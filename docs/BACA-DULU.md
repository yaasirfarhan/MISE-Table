# Database Mise Table

Migration Laravel untuk 12 tabel sesuai PRD FIX (16 November 2026), ditambah seeder data contoh.

## Cara pakai

1. Salin isi folder `database/migrations` ke `database/migrations` proyek Laravel.
2. Ganti `database/seeders/DatabaseSeeder.php` dengan file dari folder ini.
3. Atur `.env` ke MySQL Laragon/XAMPP:
   ```
   DB_CONNECTION=mysql
   DB_DATABASE=mise_table
   DB_USERNAME=root
   DB_PASSWORD=
   APP_TIMEZONE=Asia/Makassar
   ```
4. Buat database `mise_table`, lalu jalankan:
   ```
   php artisan migrate:fresh --seed
   ```

Akun contoh (semua kata sandi `password`):

| Email | Peran | Lapak |
|---|---|---|
| pengelola@mise.test | pengelola | - |
| ani@mise.test | penjual | 2 · Nasi & Lauk |
| hasan@mise.test | penjual | 3 · Mie & Bakso |
| wulan@mise.test | penjual | 5 · Minuman |
| yusuf@mise.test | penjual | 6 · Jajanan (tutup) |

## Urutan tabel dan relasi

```
users ──< lapak (penjual_id, satu penjual satu lapak)
kantin ──< lapak ──< menu
kantin ──< keranjang_grup ──< anggota_grup
                          └─< item_keranjang_grup >── menu
kantin ──< pesanan ──< pesanan_lapak ──< item_pesanan ──1 rating
            └─< pembayaran (pemilik: anggota_grup_id, pembayar: dibayar_oleh_anggota_id)
```

## Penting untuk model

Nama tabel memakai bahasa Indonesia tunggal, jadi setiap model wajib menulis nama tabelnya:

```php
class Kantin extends Model { protected $table = 'kantin'; }
class Lapak extends Model { protected $table = 'lapak'; }
class Menu extends Model { protected $table = 'menu'; }
class KeranjangGrup extends Model { protected $table = 'keranjang_grup'; }
class AnggotaGrup extends Model { protected $table = 'anggota_grup'; }
class ItemKeranjangGrup extends Model { protected $table = 'item_keranjang_grup'; }
class Pesanan extends Model { protected $table = 'pesanan'; }
class PesananLapak extends Model { protected $table = 'pesanan_lapak'; }
class ItemPesanan extends Model { protected $table = 'item_pesanan'; }
class Pembayaran extends Model { protected $table = 'pembayaran'; }
class Rating extends Model { protected $table = 'rating'; }
```

## Aturan PRD yang dijaga database

| Aturan PRD | Cara dijaga |
|---|---|
| Nomor lapak unik per kantin (8.10) | `unique(kantin_id, nomor)` di `lapak` |
| Satu penjual satu lapak | `penjual_id` unik |
| Stok tidak minus (8.9) | `stok` unsigned; tetap pakai `lockForUpdate()` saat checkout |
| Harga lama tidak berubah (8.9) | `item_pesanan` menyimpan `nama_menu` dan `harga_satuan` |
| Antrean mulai dari 1 tiap hari (8.8) | `unique(kantin_id, tanggal, nomor_antrean)` |
| Kode ambil sekali pakai (8.8) | `kode_ambil` unik + `kode_dipakai_pada` |
| Status per lapak (8.7) | `status` di `pesanan_lapak`, bukan di `pesanan` |
| Tagihan tidak dilunasi dua kali (8.5) | `unique(pesanan_id, anggota_grup_id)` di `pembayaran` |
| Webhook tidak diproses dua kali (8.1) | `midtrans_order_id` unik + cek `status` sebelum diubah |
| Talangan mencatat pemilik dan pembayar (8.5) | `anggota_grup_id` dan `dibayar_oleh_anggota_id` |
| Stok kembali tepat sekali (8.6, 8.9) | `item_pesanan.stok_dikembalikan` |
| Pembatalan tidak menghapus jejak (12) | `dibatalkan_pada`, `dibatalkan`, status `batal` |
| Refund manual dibedakan (8.13) | `pembayaran.status_refund` |
| Rating sekali per item (8.12) | `rating.item_pesanan_id` unik |

Aturan yang tetap dicek di aplikasi (bukan database): maksimal 10 anggota grup, batas bayar 5–30 menit, bintang 1–5, kode undangan tanpa O/0/I/1, urutan status tidak boleh mundur atau melompat, dan izin talangan kantin + grup.

## Catatan talangan

Sebelum pembuat grup membuat QRIS talangan, batalkan dulu QRIS milik anggota tersebut di Midtrans, lalu ganti `midtrans_order_id` di baris tagihan yang sama. Kalau webhook datang untuk order yang sudah tidak cocok atau tagihan yang sudah lunas, jangan proses ulang. Tandai `status_refund = perlu`.
