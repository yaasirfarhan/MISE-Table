<?php

namespace App\Console\Commands;

use App\Models\Menu;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengunduh foto contoh untuk menu demo dari Wikimedia Commons (foto berlisensi bebas: CC/GFDL),
 * menyimpannya di public/img/menu/<slug>.jpg, lalu mengisi kolom foto menu.
 *
 *   php artisan menu:foto-contoh           → hanya menu yang belum punya foto
 *   php artisan menu:foto-contoh --paksa   → timpa foto yang sudah ada
 *
 * File di public/img/menu ikut di-commit, jadi anggota tim lain tidak perlu mengunduh ulang;
 * DatabaseSeeder otomatis memakai foto itu bila filenya ada.
 * Kredit pemilik foto (wajib menurut lisensinya) dicatat di public/img/menu/KREDIT.md.
 */
class FotoMenuContoh extends Command
{
    protected $signature = 'menu:foto-contoh {--paksa : Timpa foto yang sudah ada}';

    protected $description = 'Unduh foto contoh menu demo dari Wikimedia Commons';

    private const API = 'https://commons.wikimedia.org/w/api.php';

    // nama menu => judul file Commons yang sudah dipilih, atau kata kunci pencarian (diawali "?").
    public const SUMBER = [
        'Nasi Ayam Goreng'   => 'File:NasiTimbelAyamPenyet.JPG',
        'Nasi Ikan Bakar'    => 'File:Ikan Bakar 1.jpg',
        'Nasi Telur Balado'  => 'File:Telur Balado.jpg',
        'Bakso Urat'         => 'File:Bakso mi bihun.jpg',
        'Mie Ayam'           => 'File:Wonogiri-style noodle soup mie ayam.jpg',
        'Mie Goreng Spesial' => 'File:Mi Goreng GM.jpg',
        'Es Teh Manis'       => '?es teh manis gelas',
        'Es Jeruk'           => '?es jeruk minuman',
        'Kopi Susu'          => '?kopi susu es',
        'Pisang Goreng'      => '?pisang goreng',
    ];

    public function handle(): int
    {
        $folder = public_path('img/menu');
        File::ensureDirectoryExists($folder);
        $kredit = [];
        $gagal = 0;

        foreach (self::SUMBER as $nama => $sumber) {
            $slug = Str::slug($nama);
            $path = "{$folder}/{$slug}.jpg";

            try {
                if (! is_file($path) || $this->option('paksa')) {
                    $info = $this->cariGambar($sumber);
                    $isi = $this->http()->get($info['url'])->throw()->body();
                    File::put($path, $isi);
                    $kredit[$slug] = "- **{$nama}**: [{$info['judul']}]({$info['halaman']}) oleh {$info['pembuat']}, lisensi {$info['lisensi']}";
                    $this->info("✓ {$nama} ← {$info['judul']}");
                } else {
                    $this->line("• {$nama}: file sudah ada, dilewati");
                }

                Menu::where('nama', $nama)
                    ->when(! $this->option('paksa'), fn ($q) => $q->whereNull('foto'))
                    ->update(['foto' => "img/menu/{$slug}.jpg"]);
            } catch (Throwable $e) {
                $gagal++;
                $this->warn("✗ {$nama}: {$e->getMessage()}");
            }
        }

        if ($kredit) {
            $this->tulisKredit("{$folder}/KREDIT.md", $kredit);
        }

        $this->newLine();
        $this->info('Selesai. Cek tampilannya di beranda; foto yang kurang cocok bisa diganti lewat P-04 Menu & stok.');

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{url: string, judul: string, halaman: string, pembuat: string, lisensi: string} */
    private function cariGambar(string $sumber): array
    {
        $param = [
            'action' => 'query', 'format' => 'json', 'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata', 'iiurlwidth' => 800,
        ];

        $param += str_starts_with($sumber, '?')
            ? ['generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 1, 'gsrsearch' => 'filetype:bitmap ' . substr($sumber, 1)]
            : ['titles' => $sumber];

        $halaman = collect($this->http()->get(self::API, $param)->throw()->json('query.pages', []))->first();
        $ii = $halaman['imageinfo'][0] ?? null;
        if (! $ii) {
            throw new \RuntimeException("gambar tidak ditemukan untuk \"{$sumber}\"");
        }

        $meta = $ii['extmetadata'] ?? [];

        return [
            'url'     => $ii['thumburl'] ?? $ii['url'],
            'judul'   => $halaman['title'],
            'halaman' => $ii['descriptionurl'] ?? 'https://commons.wikimedia.org',
            'pembuat' => trim(strip_tags($meta['Artist']['value'] ?? 'tidak diketahui')),
            'lisensi' => $meta['LicenseShortName']['value'] ?? 'lihat halaman sumber',
        ];
    }

    private function http()
    {
        // Wikimedia mewajibkan User-Agent yang jelas.
        return Http::withHeaders(['User-Agent' => 'MiseTable/1.0 (tugas kuliah UNM; foto contoh menu)'])
            ->timeout(30)->retry(2, 500);
    }

    private function tulisKredit(string $file, array $baris): void
    {
        $lama = is_file($file) ? File::get($file) : '';
        $tersimpan = [];
        foreach (preg_split('/\R/', $lama) as $l) {
            if (preg_match('/^- \*\*(.+?)\*\*/', $l, $m)) {
                $tersimpan[Str::slug($m[1])] = $l;
            }
        }

        $semua = array_merge($tersimpan, $baris);
        ksort($semua);

        File::put($file, "# Kredit foto contoh menu\n\n"
            . "Foto diambil dari Wikimedia Commons dengan lisensi bebas. Dipakai hanya sebagai data contoh tugas kuliah.\n\n"
            . implode("\n", $semua) . "\n");
    }
}
