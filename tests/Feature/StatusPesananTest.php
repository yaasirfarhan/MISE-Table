<?php

namespace Tests\Feature;

#use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatPesananUji;
use Tests\TestCase;

// [MAGFIRAH · Tugas 2 · M-08] Test halaman Status & pengambilan.
// Memakai DatabaseTransactions: semua perubahan data dibatalkan otomatis setelah tiap test.
class StatusPesananTest extends TestCase
{
    #use DatabaseTransactions;
    use RefreshDatabase;
    use MembuatPesananUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        if (DB::table('kantin')->count() === 0) {
            $this->seed();
        }
    }

    public function test_token_salah_menghasilkan_404(): void
    {
        $this->get('/pesanan/'.str_repeat('a', 64))->assertNotFound();
        $this->get('/pesanan/'.str_repeat('a', 64).'/status')->assertNotFound();
        $this->get('/pesanan/abc')->assertNotFound();          // bukan 64 karakter
        $this->get('/pesanan/'.str_repeat('!', 64))->assertNotFound();
    }

    public function test_token_yang_diubah_satu_karakter_tidak_membuka_pesanan(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $palsu = substr($p->token_akses, 0, 63).($p->token_akses[63] === 'a' ? 'b' : 'a');

        $this->get(route('pesanan.show', $p->token_akses))->assertOk();
        $this->get(route('pesanan.show', $palsu))->assertNotFound();
    }

    public function test_pesanan_belum_dibayar_menunggu_pembayaran_tanpa_qr_dan_tanpa_email(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]]);

        $this->get(route('pesanan.show', $p->token_akses))
            ->assertOk()
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Lapak 2')
            ->assertSee('Lapak 5')
            ->assertDontSee('aria-label="QR kode pengambilan"', false)
            ->assertDontSee('nadia@mise.test'); // PRD 10.2: email tidak tampil di halaman status
    }

    public function test_setelah_lunas_header_menampilkan_antrean_dan_qr_belum_muncul(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $this->lunas($p);
        $kode = $this->kodeAmbil($p, 2);

        $r = $this->get(route('pesanan.show', $p->token_akses))->assertOk();
        $nomor = DB::table('pesanan')->where('id', $p->id)->value('nomor_antrean');

        $r->assertSee('Antrean #'.$nomor)
            ->assertSee('QR muncul saat pesanan siap')
            ->assertSee('Diterima')
            ->assertDontSee($kode)
            ->assertDontSee('aria-label="QR kode pengambilan"', false);
    }

    public function test_qr_dan_kode_ambil_hanya_tampil_saat_siap(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]]);
        $this->lunas($p);
        $this->ubahBagian($p, 2, ['status' => 'siap', 'siap_pada' => now()]);
        $kodeSiap = $this->kodeAmbil($p, 2);
        $kodeBelum = $this->kodeAmbil($p, 5);

        $this->get(route('pesanan.show', $p->token_akses))
            ->assertOk()
            ->assertSee('Siap diambil')
            ->assertSee('aria-label="QR kode pengambilan"', false)
            ->assertSee($kodeSiap)
            ->assertDontSee($kodeBelum); // lapak yang belum siap tidak membocorkan kodenya
    }

    public function test_qr_tetap_sama_setelah_dibuka_dua_kali(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $this->lunas($p);
        $this->ubahBagian($p, 2, ['status' => 'siap', 'siap_pada' => now()]);
        $url = route('pesanan.status', $p->token_akses);

        $pertama = $this->get($url)->assertOk()->getContent();
        $kedua = $this->get($url)->assertOk()->getContent();

        $this->assertSame($pertama, $kedua);                                        // sama persis (QR digambar ulang dari kode_ambil)
        $this->assertStringContainsString($this->kodeAmbil($p, 2), $pertama);
        $this->get(route('pesanan.show', $p->token_akses))->assertOk();            // halaman penuh juga tidak mengalihkan
    }

    public function test_status_berubah_tampil_di_partial_polling(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $this->lunas($p);
        $url = route('pesanan.status', $p->token_akses);

        $this->get($url)->assertSee('Diterima')->assertDontSee('Siap diambil');
        $this->ubahBagian($p, 2, ['status' => 'dimasak', 'dimasak_pada' => now()]);
        $this->get($url)->assertSee('Dimasak');
        $this->ubahBagian($p, 2, ['status' => 'siap', 'siap_pada' => now()]);
        $this->get($url)->assertSee('Siap diambil');
    }

    public function test_partial_polling_hanya_potongan_html_dan_tidak_di_cache(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);

        $r = $this->get(route('pesanan.status', $p->token_akses))->assertOk();

        $r->assertSee('data-status-root', false)->assertDontSee('<html', false);
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_perkiraan_siap_memakai_waktu_masak_terlama_ditambah_antrean(): void
    {
        // Nasi Ayam Goreng = 10 menit. Pesanan A diterima 10.00.
        $a = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'A');
        $this->lunas($a);
        $this->ubahBagian($a, 2, ['diterima_pada' => '2026-11-23 10:00:00']);

        $url = route('pesanan.status', $a->token_akses);
        $this->get($url)->assertSee('Perkiraan siap 10.10')->assertSee('Antrean lapak: 1 pesanan');

        // Pesanan B masuk ke lapak yang sama LEBIH DULU (09.55): +2 menit untuk satu antrean di depan.
        $b = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'B');
        $this->lunas($b);
        $this->ubahBagian($b, 2, ['diterima_pada' => '2026-11-23 09:55:00']);

        $this->get($url)->assertSee('Perkiraan siap 10.12')->assertSee('Antrean lapak: 2 pesanan');
    }

    public function test_bagian_selesai_menampilkan_sudah_diambil_dan_polling_berhenti(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]]);
        $this->lunas($p);
        $this->selesaikan($p, 2);

        $this->get(route('pesanan.status', $p->token_akses))
            ->assertSee('data-selesai="0"', false);   // lapak 5 masih berjalan

        $this->selesaikan($p, 5);

        $this->get(route('pesanan.status', $p->token_akses))
            ->assertOk()
            ->assertSee('Sudah diambil')
            ->assertSee('data-selesai="1"', false)     // sinyal untuk browser: hentikan polling
            ->assertDontSee('aria-label="QR kode pengambilan"', false);
    }

    public function test_tombol_beri_rating_muncul_setelah_ada_bagian_selesai(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $this->lunas($p);

        $this->get(route('pesanan.show', $p->token_akses))->assertDontSee('Beri rating makananmu');

        $this->selesaikan($p, 2);
        $this->get(route('pesanan.show', $p->token_akses))->assertSee('Beri rating makananmu');
    }

    public function test_bagian_dibatalkan_penjual_menampilkan_alasan(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]]);
        $this->lunas($p);
        $this->ubahBagian($p, 5, ['status' => 'batal', 'alasan_batal' => 'Bahan habis', 'dibatalkan_pada' => now()]);

        $this->get(route('pesanan.status', $p->token_akses))
            ->assertSee('Pesanan di lapak ini dibatalkan.')
            ->assertSee('Alasan: Bahan habis')
            ->assertSee('Pengembalian dana diurus manual');
    }

    public function test_polling_dibatasi_throttle(): void
    {
        $url = route('pesanan.status', str_repeat('z', 64));

        for ($i = 0; $i < 30; $i++) {
            $this->get($url)->assertNotFound(); // batas 30 permintaan per menit per IP + token
        }

        $this->get($url)->assertStatus(429);
    }

    public function test_semua_pesanan_belum_selesai_di_browser_ini_tampil(): void
    {
        $satu = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'Fahry');
        $dua = $this->buatPesanan([['Es Teh Manis', 1]], 'Fahry');
        $this->lunas($satu);
        $this->lunas($dua);
        $nomorSatu = DB::table('pesanan')->where('id', $satu->id)->value('nomor_antrean');
        $nomorDua = DB::table('pesanan')->where('id', $dua->id)->value('nomor_antrean');

        // Kedua halaman pesanan pernah dibuka dari browser yang sama.
        $this->get(route('pesanan.show', $satu->token_akses))->assertOk();
        $this->get(route('pesanan.show', $dua->token_akses))->assertOk()
            ->assertSee('Pesananmu yang belum selesai')
            ->assertSee('Antrean #'.$nomorSatu)
            ->assertSee(route('pesanan.show', $satu->token_akses), false);

        // Beranda menampilkan keduanya, bukan hanya yang terakhir.
        $this->get(route('beranda'))->assertOk()
            ->assertSee('Antrean #'.$nomorSatu)
            ->assertSee('Antrean #'.$nomorDua);

        // Pesanan yang sudah diambil hilang dari daftar.
        $this->selesaikan($satu, 2);
        $this->get(route('beranda'))->assertOk()
            ->assertDontSee('Antrean #'.$nomorSatu)
            ->assertSee('Antrean #'.$nomorDua);
    }

    public function test_pesanan_dari_browser_lain_tidak_ikut_tampil(): void
    {
        $orangLain = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'Orang lain');
        $this->lunas($orangLain);
        $nomor = DB::table('pesanan')->where('id', $orangLain->id)->value('nomor_antrean');

        // Browser ini belum pernah membuka pesanan tersebut.
        $this->get(route('beranda'))->assertOk()->assertDontSee('Antrean #'.$nomor);
    }
}
