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
| `database/seeders/` | Tempat menyimpan data awal yang akan dimasukkan ke database. |
| `public/` | Tempat menyimpan file publik seperti gambar dan aset lainnya. |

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
- `database/seeders/` untuk menambahkan data awal ke database.

Contoh membuat model sekaligus migration:

```bash
php artisan make:model Menu -m
```

Setelah membuat migration, jalankan:

```bash
php artisan migrate
```

**Catatan:** Jika ada perubahan struktur database, pastikan file migration ikut di-push ke GitHub agar anggota lain bisa mendapatkan struktur tabel yang sama.

## ⚙️ Cara Menjalankan Project

Pastikan PHP, Composer, dan MySQL sudah terpasang di komputer masing-masing.

**1. Clone Repository**

```bash
git clone LINK_REPOSITORY
```

**2. Masuk ke Folder Project**

```bash
cd mise-table
```

**3. Install Dependency**

```bash
composer install
```

**4. Salin File Konfigurasi**

Buat file `.env` berdasarkan `.env.example`.

```bash
cp .env.example .env
```

**5. Generate Application Key**

```bash
php artisan key:generate
```

**6. Atur Konfigurasi Database**

Buka file `.env`, kemudian sesuaikan konfigurasi database dengan MySQL lokal masing-masing.

Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mise_table
DB_USERNAME=root
DB_PASSWORD=
```

**7. Jalankan Migration**

```bash
php artisan migrate
```

Jika project menggunakan seeder untuk mengisi data awal:

```bash
php artisan db:seed
```

**8. Jalankan Server Laravel**

```bash
php artisan serve
```

Kemudian buka alamat berikut melalui browser:

`http://127.0.0.1:8000`

## 🔄 Panduan Penggunaan GitHub (Kolaborasi)

Bagian ini menjelaskan alur kerja Git dan GitHub yang digunakan oleh seluruh anggota kelompok dalam mengembangkan Mise Table.

**1. Mengambil Perubahan Terbaru (Pull)**

Sebelum mulai mengerjakan fitur, pastikan project sudah menggunakan versi terbaru dari GitHub.

```bash
git pull origin main
```

Perintah ini digunakan untuk mengambil dan menggabungkan perubahan terbaru dari branch `main` ke project lokal.

**2. Memeriksa Perubahan (Status)**

Setelah melakukan perubahan pada file project, periksa file apa saja yang mengalami perubahan.

```bash
git status
```

Perintah ini digunakan untuk melihat file yang dimodifikasi, ditambahkan, atau dihapus.

**3. Memasukkan Perubahan ke Staging (Add)**

Sebelum melakukan commit, masukkan file yang ingin disimpan ke staging.

Untuk memasukkan semua perubahan:

```bash
git add .
```

Jika hanya ingin memasukkan file tertentu:

```bash
git add nama_file
```

Staging merupakan tempat untuk menyiapkan perubahan sebelum disimpan melalui commit.

**4. Menyimpan Perubahan (Commit)**

Setelah melakukan staging, simpan perubahan dengan commit.

```bash
git commit -m "deskripsi perubahan"
```

Contoh:

```bash
git commit -m "Menambahkan halaman menu"
```

Gunakan pesan commit yang singkat dan menjelaskan perubahan yang dilakukan.

**5. Mengirim Perubahan ke GitHub (Push)**

Setelah commit berhasil, kirim perubahan ke repository GitHub.

```bash
git push origin main
```

Perubahan yang sudah di-push akan tersedia di GitHub dan dapat diambil oleh anggota kelompok lainnya.

**6. Melihat Riwayat Commit**

Untuk melihat riwayat perubahan yang pernah dilakukan:

```bash
git log --oneline
```

Perintah ini menampilkan daftar commit beserta pesan dan identitas singkat commit.

### 📌 Alur Kerja GitHub

Berikut urutan yang harus dilakukan ketika mengerjakan fitur:

```bash
# 1. Ambil perubahan terbaru
git pull origin main

# 2. Kerjakan atau ubah file project

# 3. Periksa perubahan
git status

# 4. Masukkan perubahan ke staging
git add .

# 5. Simpan perubahan
git commit -m "deskripsi perubahan"

# 6. Kirim perubahan ke GitHub
git push origin main
```

### ⚠️ Hal yang Perlu Diperhatikan

- Biasakan melakukan `git pull` sebelum mulai bekerja agar tidak tertinggal perubahan anggota lain.
- Lakukan commit setiap kali menyelesaikan satu bagian pekerjaan atau fitur.
- Gunakan pesan commit yang jelas dan sesuai dengan perubahan.
- Jangan melakukan push sebelum memastikan perubahan yang dikirim sudah benar.
- Jika terjadi conflict, koordinasikan dengan anggota yang mengerjakan file terkait sebelum menyelesaikannya.
- Hindari mengerjakan dan melakukan push pada bagian yang sama secara bersamaan tanpa koordinasi.

## 📌 Catatan Penting

- Setiap penambahan halaman baru harus memiliki route yang didaftarkan di `routes/web.php`.
- Semua file tampilan website diletakkan di `resources/views/`.
- Pisahkan logika aplikasi ke dalam controller, jangan menumpuk seluruh proses di file view.
- Gunakan model untuk berinteraksi dengan database.
- File migration dan seeder harus ikut di-push ke GitHub.
- Database MySQL lokal tidak perlu diekspor dan diunggah ke GitHub. Gunakan migration dan seeder agar anggota kelompok memiliki struktur dan data awal yang sama.
- Jangan mengunggah file `.env` ke GitHub karena berisi konfigurasi dan informasi sensitif.
- Jangan mengunggah folder `vendor/` ke repository karena dependency dapat dipasang kembali menggunakan Composer.
- Jangan mengunggah API Key, Secret Key Midtrans, SMTP credentials, atau informasi rahasia lainnya ke GitHub. Gunakan konfigurasi `.env` masing-masing.

---

**Mise Table — Campus Food Ordering System**
