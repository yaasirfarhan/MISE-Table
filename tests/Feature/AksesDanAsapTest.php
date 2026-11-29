<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\PesananLapak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatPesananUji;
use Tests\TestCase;

// Uji akses lintas peran dan "uji asap": setiap halaman utama bisa dibuka oleh peran yang benar.
class AksesDanAsapTest extends TestCase
{
    use RefreshDatabase;
    use MembuatPesananUji;

    private const PENJUAL = ['/penjual/pesanan', '/penjual/pindai', '/penjual/kasir', '/penjual/menu', '/penjual/menu/tambah', '/penjual/rekap', '/penjual/rekap/unduh'];
    private const PENGELOLA = ['/pengelola/lapak', '/pengelola/laporan', '/pengelola/pengaturan', '/pengelola/laporan/unduh', '/pengelola/lapak/unduh'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        foreach ([...self::PENJUAL, ...self::PENGELOLA, '/akun/kata-sandi'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_setiap_halaman_staf_terbuka_untuk_peran_yang_benar(): void
    {
        $this->actingAs($this->user('ani@mise.test'));
        foreach (self::PENJUAL as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::where('peran', 'pengelola')->firstOrFail());
        foreach (self::PENGELOLA as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_peran_tidak_bisa_membuka_panel_peran_lain(): void
    {
        $this->actingAs($this->user('ani@mise.test'));
        foreach (self::PENGELOLA as $url) {
            $this->assertContains($this->get($url)->status(), [302, 403], $url);
        }

        $this->actingAs(User::where('peran', 'pengelola')->firstOrFail());
        foreach (self::PENJUAL as $url) {
            $this->assertContains($this->get($url)->status(), [302, 403], $url);
        }
    }

    public function test_penjual_tidak_bisa_mengubah_menu_atau_pesanan_lapak_lain(): void
    {
        $menuWulan = Menu::where('nama', 'Es Teh Manis')->firstOrFail();
        $p = $this->buatPesanan([['Es Teh Manis', 1]]);
        $this->lunas($p);
        $bagianWulan = PesananLapak::where('pesanan_id', $p->id)->firstOrFail();

        $this->actingAs($this->user('ani@mise.test'));
        $this->assertContains($this->get("/penjual/menu/{$menuWulan->id}/ubah")->status(), [403, 404]);
        $this->assertContains($this->post("/penjual/menu/{$menuWulan->id}/habis")->status(), [403, 404]);
        $this->assertContains($this->post("/penjual/pesanan/{$bagianWulan->id}/majukan")->status(), [403, 404]);
        $this->assertContains($this->post("/penjual/pindai/{$bagianWulan->id}/serahkan")->status(), [403, 404]);
        $this->assertSame('diterima', $bagianWulan->fresh()->status);
    }

    public function test_halaman_pelanggan_utama_terbuka(): void
    {
        foreach (['/', '/keranjang', '/grup/buat', '/gabung', '/masuk', '/menu/' . Menu::first()->id] as $url) {
            $this->get($url)->assertOk();
        }
        // Token acak tidak membuka pesanan siapa pun.
        $this->get('/pesanan/' . str_repeat('a', 64))->assertNotFound();
        $this->get('/bayar/' . str_repeat('a', 64))->assertNotFound();
    }
}
