<?php

namespace Tests\Feature;

use App\Services\RatingGagal;
use App\Services\RatingService;
#use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatPesananUji;
use Tests\TestCase;

// [MAGFIRAH · Tugas 2 · M-09] Test halaman Rating dan RatingService.
class RatingMenuTest extends TestCase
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

    // Pesanan Nasi Ayam Goreng (Lapak 2) + Es Teh Manis (Lapak 5); hanya Lapak 2 yang selesai.
    private function pesananSebagianSelesai(): object
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 2], ['Es Teh Manis', 1]]);
        $this->lunas($p);
        $this->selesaikan($p, 2);

        return $p;
    }

    private function kirim(object $p, int $itemId, array $isi)
    {
        return $this->post(route('rating.simpan', $p->token_akses), ['ratings' => [$itemId => $isi]]);
    }

    // ---------- Halaman ----------

    public function test_token_salah_404(): void
    {
        $this->get('/pesanan/'.str_repeat('a', 64).'/rating')->assertNotFound();
        $this->post('/pesanan/'.str_repeat('a', 64).'/rating', ['ratings' => [1 => ['bintang' => 5]]])->assertNotFound();
        $this->get('/pesanan/abc/rating')->assertNotFound();
    }

    public function test_item_selesai_bisa_dinilai_dan_item_belum_selesai_tidak(): void
    {
        $p = $this->pesananSebagianSelesai();

        $this->get(route('rating.show', $p->token_akses))
            ->assertOk()
            ->assertSee('Gimana makanannya?')
            ->assertSee('Ketuk untuk menilai')                       // Nasi Ayam Goreng: form aktif
            ->assertSee('Belum bisa dinilai: pesanan di Lapak 5')    // Es Teh Manis: belum selesai
            ->assertSee('Kirim rating')
            ->assertDontSee('nadia@mise.test');
    }

    public function test_tidak_ada_tombol_kirim_bila_semua_item_belum_selesai(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $this->lunas($p);

        $this->get(route('rating.show', $p->token_akses))
            ->assertOk()
            ->assertSee('Belum bisa dinilai')
            ->assertDontSee('Kirim rating');
    }

    public function test_item_dibatalkan_tidak_ikut_ditampilkan(): void
    {
        $p = $this->pesananSebagianSelesai();
        DB::table('item_pesanan')->where('id', $this->itemId($p, 'Es Teh Manis'))->update(['dibatalkan' => true]);

        $this->get(route('rating.show', $p->token_akses))->assertOk()->assertDontSee('Es Teh Manis');
    }

    // ---------- Simpan ----------

    public function test_item_belum_selesai_ditolak_server_dan_tidak_tersimpan(): void
    {
        $p = $this->pesananSebagianSelesai();
        $esTeh = $this->itemId($p, 'Es Teh Manis');

        $this->kirim($p, $esTeh, ['bintang' => 5])->assertSessionHasErrors('ratings');

        $this->assertSame(0, DB::table('rating')->count());
        $this->assertSame(0, $this->menuUji('Es Teh Manis')->jumlah_rating);
    }

    public function test_rating_item_selesai_tersimpan_dan_rata_rata_menu_berubah(): void
    {
        $p = $this->pesananSebagianSelesai();
        $ayam = $this->itemId($p, 'Nasi Ayam Goreng');

        $this->kirim($p, $ayam, ['bintang' => 4, 'tag' => ['Enak', 'Porsi pas'], 'catatan' => 'Kuahnya mantap.'])
            ->assertRedirect(route('rating.show', $p->token_akses))
            ->assertSessionHas('status');

        $baris = DB::table('rating')->where('item_pesanan_id', $ayam)->first();
        $this->assertSame(4, (int) $baris->bintang);
        $this->assertSame(['Enak', 'Porsi pas'], json_decode($baris->tag, true));
        $this->assertSame('Kuahnya mantap.', $baris->catatan);

        $menu = $this->menuUji('Nasi Ayam Goreng');
        $this->assertEquals(4.0, $menu->rating_rata);
        $this->assertSame(1, $menu->jumlah_rating);
    }

    public function test_rating_kedua_untuk_item_yang_sama_ditolak(): void
    {
        $p = $this->pesananSebagianSelesai();
        $ayam = $this->itemId($p, 'Nasi Ayam Goreng');

        $this->kirim($p, $ayam, ['bintang' => 4])->assertSessionHas('status');
        $this->kirim($p, $ayam, ['bintang' => 1])->assertSessionHasErrors('ratings');

        $this->assertSame(1, DB::table('rating')->count());
        $this->assertSame(4, (int) DB::table('rating')->value('bintang')); // nilai pertama tidak tertimpa
        $this->assertEquals(4.0, $this->menuUji('Nasi Ayam Goreng')->rating_rata);
    }

    public function test_halaman_setelah_dinilai_tampil_read_only(): void
    {
        $p = $this->pesananSebagianSelesai();
        $this->kirim($p, $this->itemId($p, 'Nasi Ayam Goreng'), ['bintang' => 4, 'tag' => ['Enak'], 'catatan' => 'Mantap sekali']);

        $this->get(route('rating.show', $p->token_akses))
            ->assertOk()
            ->assertSee('Sudah dinilai')
            ->assertSee('Mantap sekali')
            ->assertSee('Sangat enak!')
            ->assertDontSee('Ketuk untuk menilai')
            ->assertDontSee('Kirim rating');
    }

    public function test_rata_rata_dihitung_dari_semua_rating_menu(): void
    {
        $p1 = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'A');
        $p2 = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'B');
        foreach ([$p1, $p2] as $p) {
            $this->lunas($p);
            $this->selesaikan($p, 2);
        }

        $this->kirim($p1, $this->itemId($p1, 'Nasi Ayam Goreng'), ['bintang' => 4]);
        $this->kirim($p2, $this->itemId($p2, 'Nasi Ayam Goreng'), ['bintang' => 5]);

        $menu = $this->menuUji('Nasi Ayam Goreng');
        $this->assertEquals(4.5, $menu->rating_rata);
        $this->assertSame(2, $menu->jumlah_rating);
    }

    public function test_item_milik_pesanan_lain_tidak_bisa_dinilai_lewat_token_ini(): void
    {
        $milikku = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'Aku');
        $orangLain = $this->buatPesanan([['Nasi Ayam Goreng', 1]], 'Orang lain');
        foreach ([$milikku, $orangLain] as $p) {
            $this->lunas($p);
            $this->selesaikan($p, 2);
        }

        $this->kirim($milikku, $this->itemId($orangLain, 'Nasi Ayam Goreng'), ['bintang' => 1])
            ->assertSessionHasErrors('ratings');

        $this->assertSame(0, DB::table('rating')->count());
    }

    // ---------- Validasi ----------

    public function test_validasi_bintang_catatan_dan_tag(): void
    {
        $p = $this->pesananSebagianSelesai();
        $ayam = $this->itemId($p, 'Nasi Ayam Goreng');

        $this->kirim($p, $ayam, ['bintang' => 6])->assertSessionHasErrors("ratings.$ayam.bintang");
        $this->kirim($p, $ayam, ['bintang' => null, 'catatan' => 'x'])->assertSessionHasErrors('ratings'); // tanpa bintang
        $this->kirim($p, $ayam, ['bintang' => 5, 'catatan' => str_repeat('a', 201)])->assertSessionHasErrors("ratings.$ayam.catatan");
        $this->kirim($p, $ayam, ['bintang' => 5, 'tag' => ['Tag palsu']])->assertSessionHasErrors("ratings.$ayam.tag.0");
        $this->post(route('rating.simpan', $p->token_akses), [])->assertSessionHasErrors('ratings');

        $this->assertSame(0, DB::table('rating')->count());
    }

    public function test_service_menolak_bintang_di_luar_rentang(): void
    {
        $p = $this->pesananSebagianSelesai();

        $this->expectException(RatingGagal::class);
        app(RatingService::class)->simpan($p->id, $this->itemId($p, 'Nasi Ayam Goreng'), 6);
    }

    public function test_tag_yang_bukan_milik_kategori_menu_dibuang(): void
    {
        // Es Teh Manis = kategori Minuman: "Enak" bukan tag minuman, "Segar & dingin" iya.
        $p = $this->buatPesanan([['Es Teh Manis', 1]]);
        $this->lunas($p);
        $this->selesaikan($p, 5);
        $item = $this->itemId($p, 'Es Teh Manis');

        app(RatingService::class)->simpan($p->id, $item, 5, ['Enak', 'Segar & dingin', 'Tag palsu']);

        $this->assertSame(['Segar & dingin'], json_decode(DB::table('rating')->where('item_pesanan_id', $item)->value('tag'), true));
    }

    // ---------- Nilai tampil di beranda dan detail menu ----------

    public function test_nilai_rating_tampil_di_beranda_dan_detail_menu(): void
    {
        $p = $this->pesananSebagianSelesai();
        $this->kirim($p, $this->itemId($p, 'Nasi Ayam Goreng'), ['bintang' => 4]);

        $menu = $this->menuUji('Nasi Ayam Goreng');
        $this->get(route('menu.show', $menu))->assertOk()->assertSee('4.0 (1 rating)');
        $this->get(route('beranda'))->assertOk()->assertSee('★</span> 4.0', false);
    }
}