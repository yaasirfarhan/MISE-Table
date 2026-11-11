# Mise Table

Mise Table merupakan aplikasi pemesanan makanan berbasis website yang dirancang untuk memudahkan mahasiswa dalam memesan makanan di lingkungan kampus tanpa harus mengantre secara langsung. Aplikasi ini juga mendukung pemesanan bersama melalui fitur keranjang grup.

Project ini dikembangkan menggunakan **Laravel** sebagai framework utama.

## 🛠️ Teknologi yang Digunakan

- **Framework:** Laravel 13
- **Bahasa Pemrograman:** PHP 8.5
- **Frontend:** HTML, CSS, JavaScript, Blade
- **Database:** MySQL
- **Version Control:** Git & GitHub
- **Fitur Pembayaran:** Midtrans
- **Fitur Struk:** SMTP Brevo

## 📁 Struktur Folder Penting

Berikut beberapa folder dan file yang perlu diperhatikan ketika mengembangkan project:

| Folder/File | Fungsi |
|---|---|
| `resources/views/` | Tempat menyimpan seluruh file tampilan (halaman website) dengan format `.blade.php`. |
| `routes/web.php` | Tempat mendaftarkan URL atau route untuk mengakses halaman website. |
| `app/Http/Controllers/` | Tempat menyimpan controller yang mengatur proses dan logika aplikasi. |
| `app/Models/` | Tempat menyimpan model untuk menghubungkan aplikasi dengan tabel database. |
| `database/migrations/` | Tempat menyimpan file untuk membuat atau mengubah struktur tabel database. |
| `public/` | Tempat menyimpan file publik seperti gambar, CSS, JavaScript, dan aset lainnya. |

## 📝 Panduan Menambahkan atau Mengubah Halaman

**1. Mengubah atau Menambahkan Tampilan (View)**

Jika ingin membuat halaman baru atau mengubah tampilan website, silakan buka folder:

`resources/views/`

Contoh:
- `resources/views/home.blade.php`
- `resources/views/menu/index.blade.php`
- `resources/views/pesanan/index.blade.php`

Pastikan file tampilan menggunakan ekstensi `.blade.php`.

**2. Menambahkan Route**

Setelah membuat halaman, jangan lupa mendaftarkan route pada file:

`routes/web.php`

Contoh:

```php
use Illuminate\Support\Facades\Route;

Route::get('/menu', function () {
    return view('menu.index');
});
```

Route tersebut digunakan untuk mengakses halaman menu melalui URL `/menu`.

**Penting:** Nama view yang dipanggil harus sesuai dengan lokasi file di dalam folder `resources/views/`.

**3. Menambahkan Controller**

Jika halaman membutuhkan proses atau logika tertentu, buat controller di folder:

`app/Http/Controllers/`

Contoh perintah:

```bash
php artisan make:controller MenuController
```

Kemudian hubungkan route dengan controller tersebut.

```php
use App\Http\Controllers\MenuController;

Route::get('/menu', [MenuController::class, 'index']);
```

**4. Menambahkan Model dan Database**

Jika ingin menambahkan fitur yang berhubungan dengan database, perhatikan folder:

- `app/Models/` untuk membuat model.
- `database/migrations/` untuk membuat atau mengubah tabel database.

Contoh membuat model sekaligus migration:

```bash
php artisan make:model Menu -m
```

## ⚙️ Cara Menjalankan Project

Pastikan PHP, Composer, dan MySQL sudah terpasang.

1. Clone repository:

```bash
git clone LINK_REPOSITORY
```

2. Masuk ke folder project:

```bash
cd mise-table
```

3. Install dependency:

```bash
composer install
```

4. Salin file konfigurasi:

```bash
cp .env.example .env
```

5. Generate application key:

```bash
php artisan key:generate
```

6. Atur konfigurasi database pada file `.env` sesuai database lokal masing-masing.

7. Jalankan migration:

```bash
php artisan migrate
```

8. Jalankan server Laravel:

```bash
php artisan serve
```

Kemudian buka `http://127.0.0.1:8000` melalui browser.

## 👥 Panduan Kolaborasi

Untuk menjaga kerja sama antaranggota kelompok, perhatikan beberapa hal berikut:

- Sebelum mulai bekerja, lakukan `git pull` untuk mengambil perubahan terbaru dari repository.
- Kerjakan fitur sesuai pembagian tugas masing-masing.
- Gunakan `git add` untuk memasukkan perubahan ke staging.
- Gunakan `git commit` untuk menyimpan perubahan secara lokal.
- Gunakan `git push` untuk mengirim perubahan ke GitHub.
- Hindari mengubah file yang sedang dikerjakan anggota lain tanpa koordinasi.

## 📌 Catatan Penting

- Setiap penambahan halaman baru harus memiliki route yang didaftarkan di `routes/web.php`.
- Semua file tampilan website diletakkan di `resources/views/`.
- Pisahkan logika aplikasi ke dalam controller, jangan menumpuk seluruh proses di file view.
- Gunakan model untuk berinteraksi dengan database.
- Jangan mengunggah file `.env` ke GitHub karena berisi konfigurasi dan informasi sensitif.
- Jangan mengunggah folder `vendor/` ke repository karena dependency dapat dipasang kembali menggunakan Composer.

---

**Mise Table — Campus Food Ordering System**
