# Mise Table (Laravel)

Aplikasi web pemesanan makanan kantin kampus. Pelanggan tanpa akun memesan dari HP, bisa memesan bersama teman dalam satu keranjang grup, membayar bagian masing-masing lewat QRIS (split bill), lalu mengambil makanan di lapak dengan QR kode ambil. Tugas kelompok 5 orang, tenggat 30 November 2026.

## Aturan utama

- Baca `PRD_MISE_TABLE.md` (di root project) sebelum menulis kode. PRD adalah sumber kebenaran untuk skema database, aturan bisnis, struktur folder, dan pembagian halaman.
- Jangan mengubah nama tabel, kolom, atau route yang sudah ada di PRD.
- Jika ada hal yang tidak tertulis di PRD, tanyakan dulu. Jangan menebak.
- Kerjakan hanya halaman milik anggota yang meminta. Jangan mengubah file milik anggota lain.
- Semua migration dan Model dibuat Anggota 1. Anggota lain hanya memakai. Perubahan skema lewat migration baru setelah disepakati, bukan dengan mengedit migration lama.
- Package di bagian "Daftar teknologi" PRD (Breeze, midtrans-php, simple-qrcode, intervention/image, html5-qrcode) sudah disetujui. Package lain tetap perlu persetujuan.

## Batas fitur

- Pelanggan bukan `User` dan tidak punya akun. Jangan menambahkan login pelanggan, riwayat pesanan, poin, atau saldo.
- Hanya `User` dengan peran `penjual` dan `pengelola` yang login (Laravel Breeze).
- Di luar lingkup: pilihan jam ambil, struk PDF, antar ke kelas, banyak kantin, pengembalian dana otomatis.
- Metode bayar di aplikasi pelanggan hanya QRIS (Midtrans sandbox). Tunai dan debit hanya di kasir lapak.

## Struktur dan penamaan

- Stack: Laravel, Blade, Tailwind CSS (Vite), Alpine.js, MySQL.
- Route dipisah per area: `routes/pelanggan.php`, `routes/penjual.php`, `routes/pengelola.php`, dimuat dari `routes/web.php`. Nama route mengikuti area, misalnya `penjual.kasir.store`.
- Controller per area: `app/Http/Controllers/Pelanggan`, `Penjual`, `Pengelola`, ditambah `MidtransWebhookController`.
- Logika bisnis ada di `app/Services`, pembayaran di `app/Payments` (interface `MetodePembayaran` dengan `PembayaranQris`, `PembayaranTunai`, `PembayaranDebit`), diskon di `app/Promos` (abstrak `Diskon` dengan `DiskonNominal`, `DiskonPersen`).
- Controller tipis: validasi di Form Request, logika uang, stok, dan status di Service.
- Nama class `PascalCase`, method dan variabel `camelCase`, tabel dan kolom `snake_case`.
- Istilah domain memakai bahasa Indonesia sesuai nama tabel: `Pesanan`, `PesananLapak`, `KeranjangGrup`, `kodeAmbil`.
- View diberi nama sesuai halaman, misalnya M-05 menjadi `pelanggan/keranjang-grup.blade.php`. Tulis kode halaman di komentar paling atas view.
- Format kode mengikuti Laravel Pint (lihat aturan Pint di bawah).

## Aturan bisnis penting (detail ada di PRD, bagian "Aturan bisnis")

- Semua logika uang, stok, dan status dijalankan di Service di server, bukan hanya di tampilan.
- Status per lapak: `menunggu_bayar` → `diterima` → `dimasak` → `siap` → `selesai`. Boleh `batal` dari `menunggu_bayar` atau `diterima`. Status tidak boleh mundur atau melompat, dan hanya diubah lewat `PesananLapak::ubahStatus()`.
- Stok hanya diubah lewat `Menu::kurangiStok()` dan `Menu::kembalikanStok()`, di dalam transaksi database dengan penguncian baris. Stok tidak boleh minus.
- Checkout dan kasir berjalan dalam satu transaksi database.
- Satu pembayaran hanya boleh memakai satu kode promo. `terpakai` bertambah saat pembayaran lunas, bukan saat kode dimasukkan.
- Keranjang grup: kode undangan 6 karakter (huruf besar dan angka, tanpa O, 0, I, 1), maksimal 10 anggota, otomatis batal setelah 60 menit tanpa checkout.
- Batas bayar grup bawaan 10 menit (`kantin.batas_bayar_grup_menit`). Bagian anggota yang belum bayar dikeluarkan setelah batas lewat.
- Pelanggan membuka status, QR, dan rating lewat link bertoken acak, bukan nomor urut. QR kode ambil hanya berisi `kode_ambil` dan sekali pakai.
- Nama dan nomor lapak hanya disimpan di tabel `lapak`. Semua layar mengambil dari sana.
- Notifikasi Midtrans wajib diverifikasi dengan signature. Data kartu tidak disimpan.

## Keamanan

- Kunci Midtrans, akun SMTP Brevo, dan password database hanya di `.env`, jangan pernah di-commit.
- Semua input divalidasi di server. Proteksi CSRF aktif. Gunakan middleware peran (`EnsureRole`) dan Policy per lapak.

## Pembagian halaman

Satu halaman, satu pemilik. Kode halaman lengkap ada di PRD.

- Anggota 1: fondasi, migration, Model, seeder, layout dan komponen Blade, middleware dan Policy, `CheckoutService`, `PesananStatusService`, `KodeGenerator`. Halaman: H-01, H-02, A-01, A-04.
- Anggota 2: pelanggan jelajah dan pesanan pribadi, `RatingService`. Halaman: M-01, M-02, M-03, M-07, M-08.
- Anggota 3: pelanggan grup dan pembayaran, `SplitBillService`, `PromoService`, `MidtransWebhookController`, command `CekBatasBayar`. Halaman: M-04, M-05, M-06.
- Anggota 4: penjual operasional lapak, `KasirService`. Halaman: P-01, P-02, P-03, P-04.
- Anggota 5: rekap, laporan, struk, promo, pengujian, `StrukService` dan email struk. Halaman: P-05, P-06, A-02, A-03.

## Pengujian

- Unit test untuk split bill, promo, checkout, dan kasir di `tests/Unit` dan `tests/Feature`.

## Git

- Satu branch per halaman atau fitur (`fitur/<nama>`), digabung ke `main` lewat pull request yang dicek minimal satu anggota lain.

## Perintah harian

`php artisan migrate --seed`, `npm run dev`, `php artisan serve`, `php artisan schedule:work`.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.2. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>