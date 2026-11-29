<?php

namespace Tests\Feature;

use App\Console\Commands\FotoMenuContoh;
use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

// Command menu:foto-contoh: unduh foto, isi kolom foto, tulis kredit. Jaringan dipalsukan (Http::fake).
class FotoMenuContohTest extends TestCase
{
    use RefreshDatabase;

    private array $cadangan = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // Simpan file asli (kalau ada) supaya test tidak merusak foto yang sudah di-commit.
        foreach (glob(public_path('img/menu/*')) ?: [] as $f) {
            $this->cadangan[$f] = File::get($f);
        }
    }

    protected function tearDown(): void
    {
        foreach (glob(public_path('img/menu/*')) ?: [] as $f) {
            if (! isset($this->cadangan[$f])) {
                File::delete($f);
            }
        }
        foreach ($this->cadangan as $f => $isi) {
            File::put($f, $isi);
        }
        parent::tearDown();
    }

    public function test_foto_diunduh_dan_kolom_foto_terisi(): void
    {
        Http::fake([
            'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => ['1' => [
                'title' => 'File:Contoh.jpg',
                'imageinfo' => [[
                    'url' => 'https://upload.wikimedia.org/contoh.jpg',
                    'thumburl' => 'https://upload.wikimedia.org/contoh-800.jpg',
                    'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Contoh.jpg',
                    'extmetadata' => ['Artist' => ['value' => '<a>Fotografer</a>'], 'LicenseShortName' => ['value' => 'CC BY-SA 4.0']],
                ]],
            ]]]]),
            'upload.wikimedia.org/*' => Http::response('JPEGDATA'),
        ]);

        Menu::query()->update(['foto' => null]);
        $this->artisan('menu:foto-contoh', ['--paksa' => true])->assertSuccessful();

        foreach (array_keys(FotoMenuContoh::SUMBER) as $nama) {
            $slug = Str::slug($nama);
            $this->assertSame("img/menu/{$slug}.jpg", Menu::where('nama', $nama)->value('foto'));
            $this->assertFileExists(public_path("img/menu/{$slug}.jpg"));
        }
        $this->assertStringContainsString('Fotografer, lisensi CC BY-SA 4.0', File::get(public_path('img/menu/KREDIT.md')));
    }

    public function test_satu_foto_gagal_tidak_menghentikan_yang_lain(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        Menu::query()->update(['foto' => null]);

        // Semua gagal → command melapor gagal, tapi tidak error fatal dan tidak mengisi foto palsu.
        $this->artisan('menu:foto-contoh', ['--paksa' => true])->assertFailed();
        $this->assertSame(0, Menu::whereNotNull('foto')->count());
    }
}
