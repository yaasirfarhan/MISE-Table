<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Services\RatingService;
// use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

// [MAGFIRAH · Tugas 2 · M-01 & M-03] Test otomatis beranda, daftar favorit, detail menu,
// dan tambah ke keranjang solo. Memakai DatabaseTransactions: semua perubahan data
// selama test dibatalkan otomatis, jadi database lokal tidak rusak.
class BerandaDanDetailMenuTest extends TestCase
{
    // use DatabaseTransactions;
	use RefreshDatabase;

    private int $antrean = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // test tidak butuh hasil build Vite

        // Isi data seeder bila database masih kosong (ikut dibatalkan di akhir test).
        if (DB::table('kantin')->count() === 0) {
            $this->seed();
        }
    }

    // ---------- Pembantu ----------

    // [MAGFIRAH] Ambil menu seeder berdasarkan nama.
    private function menu(string $nama): Menu
    {
        return Menu::query()->where('nama', $nama)->firstOrFail();
    }

    // [MAGFIRAH] Kosongkan data pesanan agar hitungan "Paling laris" bersih (dibatalkan di akhir test).
    private function kosongkanPesanan(): void
    {
        foreach (['rating', 'item_pesanan', 'pembayaran', 'pesanan_lapak', 'pesanan'] as $tabel) {
            DB::table($tabel)->delete();
        }
    }

    // [MAGFIRAH] Buat satu pesanan uji. $bagian = [[lapakId, statusLapak, [[Menu, jumlah, dibatalkan?], ...]], ...]
    private function buatPesanan(array $bagian, ?string $tanggal = null): void
    {
        $now = now();
        $pesananId = DB::table('pesanan')->insertGetId([
            'kantin_id' => DB::table('kantin')->value('id'),
            'sumber' => 'online', 'jenis' => 'solo',
            'nomor_transaksi' => 'MT-T-'.Str::upper(Str::random(8)),
            'tanggal' => $tanggal ?? $now->toDateString(),
            'nomor_antrean' => ++$this->antrean,
            'token_akses' => Str::random(64),
            'nama_pemesan' => 'Uji', 'email_pemesan' => 'uji@mise.test',
            'total' => 0, 'status' => 'diteruskan',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach ($bagian as [$lapakId, $status, $daftarItem]) {
            $bagianId = DB::table('pesanan_lapak')->insertGetId([
                'pesanan_id' => $pesananId, 'lapak_id' => $lapakId, 'subtotal' => 0,
                'status' => $status, 'kode_ambil' => Str::upper(Str::random(6)),
                'created_at' => $now, 'updated_at' => $now,
            ]);

            foreach ($daftarItem as $item) {
                [$menu, $jumlah] = $item;
                DB::table('item_pesanan')->insert([
                    'pesanan_lapak_id' => $bagianId, 'menu_id' => $menu->id, 'nama_menu' => $menu->nama,
                    'harga_satuan' => $menu->harga, 'jumlah' => $jumlah, 'subtotal' => $menu->harga * $jumlah,
                    'dibatalkan' => $item[2] ?? false,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    private function tambah(int $menuId, int $jumlah = 1, array $tambahan = [])
    {
        return $this->postJson(route('keranjang.tambah'), ['menu_id' => $menuId, 'jumlah' => $jumlah] + $tambahan);
    }

    // ---------- M-01 Beranda ----------

    public function test_beranda_menampilkan_menu_dari_database(): void
    {
        $kantin = DB::table('kantin')->first();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee($kantin->nama)
            ->assertSee('Nasi Ayam Goreng')
            ->assertSee('Es Teh Manis');
    }

    public function test_menu_stok_nol_dan_lapak_tutup_diberi_label(): void
    {
        $this->menu('Mie Goreng Spesial')->forceFill(['stok' => 0])->save();
        $this->menu('Pisang Goreng')->lapak->forceFill(['status' => 'tutup'])->save();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Habis')
            ->assertSee('Lapak tutup');
    }

    public function test_filter_lapak_hanya_menampilkan_menu_lapak_itu(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->get(route('beranda', ['lapak' => $ayam->lapak_id]))
            ->assertOk()
            ->assertSee('Nasi Ayam Goreng')
            ->assertDontSee('Bakso Urat')
            ->assertDontSee('Es Teh Manis');
    }

    public function test_daftar_favorit_kosong_menampilkan_keadaan_kosong(): void
    {
        $this->kosongkanPesanan();
        DB::table('menu')->update(['rating_rata' => 0, 'jumlah_rating' => 0]);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Belum ada penjualan')
            ->assertSee('Belum ada menu yang dirating');
    }

    // ---------- RatingService ----------

    public function test_paling_laris_urut_dan_mengabaikan_batal_lama_dan_belum_dibayar(): void
    {
        $this->kosongkanPesanan();
        $ayam = $this->menu('Nasi Ayam Goreng');
        $mie = $this->menu('Mie Ayam');
        $esTeh = $this->menu('Es Teh Manis');
        $kopi = $this->menu('Kopi Susu');
        $esJeruk = $this->menu('Es Jeruk');
        $bakso = $this->menu('Bakso Urat');

        $this->buatPesanan([
            [$ayam->lapak_id, 'diterima', [[$ayam, 5]]],     // dihitung
            [$mie->lapak_id, 'selesai', [[$mie, 2]]],        // dihitung
            [$esTeh->lapak_id, 'batal', [[$esTeh, 9]]],      // bagian batal: tidak dihitung
        ]);
        $this->buatPesanan([[$kopi->lapak_id, 'diterima', [[$kopi, 20]]]], now()->subDays(10)->toDateString()); // lebih dari 7 hari
        $this->buatPesanan([[$esJeruk->lapak_id, 'diterima', [[$esJeruk, 30, true]]]]);                          // item batal
        $this->buatPesanan([[$bakso->lapak_id, 'menunggu_bayar', [[$bakso, 50]]]]);                              // belum dibayar

        $hasil = app(RatingService::class)->palingLaris((int) DB::table('kantin')->value('id'));

        $this->assertSame(['Nasi Ayam Goreng', 'Mie Ayam'], $hasil->pluck('nama')->all());
        $this->assertEquals(5, $hasil->first()->terjual);
    }

    public function test_rating_terbaik_urut_rata_rata_lalu_jumlah_rating(): void
    {
        DB::table('menu')->update(['rating_rata' => 0, 'jumlah_rating' => 0]);
        $this->menu('Es Teh Manis')->forceFill(['rating_rata' => 4.8, 'jumlah_rating' => 25])->save();
        $this->menu('Es Jeruk')->forceFill(['rating_rata' => 4.8, 'jumlah_rating' => 3])->save();
        $this->menu('Kopi Susu')->forceFill(['rating_rata' => 5.0, 'jumlah_rating' => 1])->save();   // satu rating cukup

        $hasil = app(RatingService::class)->ratingTerbaik((int) DB::table('kantin')->value('id'));

        // Menu yang belum pernah dirating tidak ikut.
        $this->assertSame(['Kopi Susu', 'Es Teh Manis', 'Es Jeruk'], $hasil->pluck('nama')->all());
    }

    // ---------- Tambah ke keranjang ----------

    public function test_tambah_menambah_jumlah_dan_total_dihitung_server(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $esTeh = $this->menu('Es Teh Manis');

        $this->tambah($ayam->id, 2)->assertOk()->assertJson(['jumlah_item' => 2, 'total' => 2 * $ayam->harga]);
        $this->tambah($esTeh->id, 1)->assertOk()
            ->assertJson(['jumlah_item' => 3, 'total' => 2 * $ayam->harga + $esTeh->harga]);

        // Beranda memakai ringkasan yang sama untuk bar keranjang bawah.
        $this->get(route('beranda'))->assertViewHas('ringkasan', fn ($r) => $r['jumlah'] === 3
            && $r['total'] === 2 * $ayam->harga + $esTeh->harga);
    }

    public function test_tombol_kurangi_mengurangi_satu_porsi_dan_angka_per_menu(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->tambah($ayam->id, 2)->assertOk()->assertJsonPath('per_menu.'.$ayam->id, 2);

        $this->postJson(route('keranjang.kurangi'), ['menu_id' => $ayam->id])->assertOk()
            ->assertJson(['jumlah_item' => 1, 'total' => $ayam->harga])
            ->assertJsonPath('per_menu.'.$ayam->id, 1);

        // Sampai nol: menu hilang dari keranjang, tombol kembali jadi "+" saja.
        $this->postJson(route('keranjang.kurangi'), ['menu_id' => $ayam->id])->assertOk()
            ->assertJson(['jumlah_item' => 0, 'total' => 0, 'per_menu' => []]);

        // Mengurangi menu yang tidak ada di keranjang tidak membuat jumlah negatif.
        $this->postJson(route('keranjang.kurangi'), ['menu_id' => $ayam->id])->assertOk()
            ->assertJson(['jumlah_item' => 0]);

        $this->get(route('beranda'))->assertOk()->assertSee('data-menu="'.$ayam->id.'"', false);
    }

    public function test_harga_yang_dikirim_browser_diabaikan(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->tambah($ayam->id, 1, ['harga' => 1, 'total' => 1])
            ->assertOk()->assertJson(['total' => $ayam->harga]);
    }

    public function test_menu_stok_nol_ditolak(): void
    {
        $menu = $this->menu('Mie Goreng Spesial');
        $menu->forceFill(['stok' => 0])->save();

        $this->tambah($menu->id)->assertStatus(422)->assertJsonValidationErrors('menu_id');
    }

    public function test_menu_lapak_tutup_ditolak(): void
    {
        $menu = $this->menu('Pisang Goreng');
        $menu->lapak->forceFill(['status' => 'tutup'])->save();

        $this->tambah($menu->id)->assertStatus(422)->assertJsonValidationErrors('menu_id');
    }

    public function test_menu_nonaktif_ditolak(): void
    {
        $menu = $this->menu('Nasi Ayam Goreng');
        $menu->forceFill(['tersedia' => false])->save();

        $this->tambah($menu->id)->assertStatus(422)->assertJsonValidationErrors('menu_id');
    }

    public function test_jumlah_melebihi_stok_ditolak_termasuk_yang_sudah_di_keranjang(): void
    {
        $menu = $this->menu('Mie Ayam');
        $menu->forceFill(['stok' => 2])->save();

        $this->tambah($menu->id, 2)->assertOk();
        $this->tambah($menu->id, 1)->assertStatus(422)->assertJsonValidationErrors('jumlah');
    }

    public function test_catatan_lebih_dari_120_karakter_dan_jumlah_tidak_valid_ditolak(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->tambah($ayam->id, 1, ['catatan' => str_repeat('a', 121)])->assertStatus(422)->assertJsonValidationErrors('catatan');
        $this->tambah($ayam->id, 0)->assertStatus(422)->assertJsonValidationErrors('jumlah');
        $this->tambah(99999999)->assertStatus(422)->assertJsonValidationErrors('menu_id');
    }

    public function test_catatan_tepat_120_karakter_diterima(): void
    {
        $this->tambah($this->menu('Nasi Ayam Goreng')->id, 1, ['catatan' => str_repeat('a', 120)])->assertOk();
    }

    // ---------- M-03 Detail menu ----------

    public function test_detail_menu_tampil_dan_menu_tidak_ada_404(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->get(route('menu.show', $ayam))->assertOk()->assertSee('Nasi Ayam Goreng')->assertSee('Catatan untuk penjual');
        $this->get('/menu/99999999')->assertNotFound();
        $this->get('/menu/abc')->assertNotFound();
    }

    public function test_detail_menu_habis_dan_lapak_tutup_tombol_nonaktif(): void
    {
        $habis = $this->menu('Mie Goreng Spesial');
        $habis->forceFill(['stok' => 0])->save();
        $this->get(route('menu.show', $habis))->assertOk()->assertSee('Habis')->assertSee('disabled', false);

        $tutup = $this->menu('Pisang Goreng');
        $tutup->lapak->forceFill(['status' => 'tutup'])->save();
        $this->get(route('menu.show', $tutup))->assertOk()->assertSee('Lapak tutup')->assertSee('disabled', false);
    }

    public function test_detail_menu_menampilkan_porsi_yang_sudah_di_keranjang(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam->id, 2)->assertOk();

        $this->get(route('menu.show', $ayam))->assertOk()->assertSee('2 porsi menu ini sudah ada di keranjangmu');
    }

    public function test_form_detail_menu_berhasil_kembali_ke_beranda_dengan_pesan(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->from(route('menu.show', $ayam))
            ->post(route('keranjang.tambah'), ['menu_id' => $ayam->id, 'jumlah' => 3, 'catatan' => 'tanpa sambal'])
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('status');
    }

    public function test_form_detail_menu_gagal_kembali_ke_detail_dengan_galat(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');

        $this->from(route('menu.show', $ayam))
            ->post(route('keranjang.tambah'), ['menu_id' => $ayam->id, 'jumlah' => 1, 'catatan' => str_repeat('a', 121)])
            ->assertRedirect(route('menu.show', $ayam))
            ->assertSessionHasErrors('catatan');
    }
}