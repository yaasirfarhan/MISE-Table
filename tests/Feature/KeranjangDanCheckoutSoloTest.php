<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Services\Checkout\CheckoutGagal;
use App\Services\Checkout\CheckoutSolo;
use App\Support\KodeGenerator;
#use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// [MAGFIRAH · Tugas 2 · M-04] Test keranjang solo dan CheckoutSolo.
// Memakai DatabaseTransactions: semua perubahan data selama test dibatalkan otomatis.
class KeranjangDanCheckoutSoloTest extends TestCase
{
    #use DatabaseTransactions;
    use RefreshDatabase;


    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        if (DB::table('kantin')->count() === 0) {
            $this->seed();
        }
    }

    private function menu(string $nama): Menu
    {
        return Menu::query()->where('nama', $nama)->firstOrFail();
    }

    private function tambah(Menu $menu, int $jumlah = 1, string $catatan = '')
    {
        return $this->postJson(route('keranjang.tambah'), [
            'menu_id' => $menu->id, 'jumlah' => $jumlah, 'catatan' => $catatan,
        ])->assertOk();
    }

    private function bayar(array $data = [])
    {
        return $this->post(route('keranjang.bayar'), $data + ['nama' => 'Nadia', 'email' => 'nadia@mise.test']);
    }

    // ---------- Halaman keranjang ----------

    public function test_halaman_keranjang_mengelompokkan_item_per_lapak(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $esTeh = $this->menu('Es Teh Manis');
        $this->tambah($ayam, 2, 'tanpa sambal');
        $this->tambah($esTeh, 1);

        $this->get(route('keranjang.index'))
            ->assertOk()
            ->assertSee('Lapak 2 · Nasi & Lauk')
            ->assertSee('Lapak 5 · Minuman')
            ->assertSee('tanpa sambal')
            ->assertSee('dibagi otomatis ke 2 lapak')
            ->assertViewHas('jumlahLapak', 2)
            ->assertViewHas('total', 2 * $ayam->harga + $esTeh->harga);
    }

    public function test_keranjang_kosong_menampilkan_keadaan_kosong(): void
    {
        $this->get(route('keranjang.index'))->assertOk()->assertSee('Belum ada menu di keranjang');
    }

    public function test_ubah_jumlah_dan_hapus_baris(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam, 1);
        $kunci = md5($ayam->id.'|'); // kunci baris = md5(menu_id|catatan)

        $this->patch(route('keranjang.ubah', $kunci), ['jumlah' => 3])->assertRedirect(route('keranjang.index'));
        $this->get(route('keranjang.index'))->assertViewHas('total', 3 * $ayam->harga);

        $this->patch(route('keranjang.ubah', $kunci), ['jumlah' => 0]); // jumlah 0 = hapus
        $this->get(route('keranjang.index'))->assertViewHas('jumlahItem', 0);
    }

    public function test_ubah_jumlah_melebihi_stok_ditolak(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam, 1);
        $ayam->forceFill(['stok' => 2])->save();

        $this->patch(route('keranjang.ubah', md5($ayam->id.'|')), ['jumlah' => 3])->assertSessionHasErrors('jumlah');
    }

    public function test_hapus_baris(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam, 2);

        $this->delete(route('keranjang.hapus', md5($ayam->id.'|')))->assertRedirect(route('keranjang.index'));
        $this->get(route('keranjang.index'))->assertViewHas('jumlahItem', 0);
    }

    // ---------- Checkout ----------

    public function test_checkout_dua_lapak_membuat_dua_bagian_total_server_dan_stok_berkurang(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');   // Lapak 2
        $esTeh = $this->menu('Es Teh Manis');      // Lapak 5
        $stokAyam = $ayam->stok;
        $stokTeh = $esTeh->stok;
        $this->tambah($ayam, 2, 'tanpa sambal');
        $this->tambah($esTeh, 1);

        // total, harga, dan subtotal palsu dari browser harus diabaikan
        $this->bayar(['total' => 1, 'harga' => 1, 'subtotal' => 1])->assertRedirect();

        $pesanan = DB::table('pesanan')->where('email_pemesan', 'nadia@mise.test')->first();
        $this->assertNotNull($pesanan);
        $this->assertSame(2 * $ayam->harga + $esTeh->harga, (int) $pesanan->total);
        $this->assertSame('menunggu_bayar', $pesanan->status);
        $this->assertSame('solo', $pesanan->jenis);
        $this->assertSame('online', $pesanan->sumber);
        $this->assertSame(64, strlen($pesanan->token_akses));
        $this->assertNull($pesanan->nomor_antrean); // diisi saat pesanan diteruskan (setelah lunas)
        $this->assertMatchesRegularExpression('/^MT-\d{8}-\d{4}$/', $pesanan->nomor_transaksi);

        // 2 lapak = 2 baris pesanan_lapak, masing-masing punya kode ambil sendiri
        $bagian = DB::table('pesanan_lapak')->where('pesanan_id', $pesanan->id)->get();
        $this->assertCount(2, $bagian);
        $this->assertCount(2, $bagian->pluck('kode_ambil')->unique());
        $this->assertSame((int) $pesanan->total, (int) $bagian->sum('subtotal'));

        // satu tagihan QRIS sebesar total
        $bayar = DB::table('pembayaran')->where('pesanan_id', $pesanan->id)->get();
        $this->assertCount(1, $bayar);
        $this->assertSame('qris', $bayar->first()->metode);
        $this->assertSame('menunggu', $bayar->first()->status);
        $this->assertSame((int) $pesanan->total, (int) $bayar->first()->jumlah);

        // stok berkurang, keranjang kosong
        $this->assertSame($stokAyam - 2, $ayam->fresh()->stok);
        $this->assertSame($stokTeh - 1, $esTeh->fresh()->stok);
        $this->get(route('keranjang.index'))->assertViewHas('jumlahItem', 0);
    }

    public function test_item_menyimpan_salinan_harga_dan_catatan(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam, 2, 'tanpa sambal');
        $this->bayar();

        $hargaLama = $ayam->harga;
        $ayam->forceFill(['harga' => 99000])->save(); // harga menu berubah setelah transaksi

        $item = DB::table('item_pesanan')->where('nama_menu', 'Nasi Ayam Goreng')->latest('id')->first();
        $this->assertSame($hargaLama, (int) $item->harga_satuan);
        $this->assertSame(2 * $hargaLama, (int) $item->subtotal);
        $this->assertSame('tanpa sambal', $item->catatan);
    }

    public function test_stok_berubah_saat_checkout_ditolak_dan_tidak_ada_data_tersimpan(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $esTeh = $this->menu('Es Teh Manis');
        $stokTeh = $esTeh->stok;
        $this->tambah($ayam, 3);
        $this->tambah($esTeh, 1);

        $ayam->forceFill(['stok' => 2])->save(); // stok berubah setelah dimasukkan ke keranjang

        $this->bayar()
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHasErrors('checkout');

        $this->assertSame(0, DB::table('pesanan')->where('email_pemesan', 'nadia@mise.test')->count());
        $this->assertSame(2, $ayam->fresh()->stok);
        $this->assertSame($stokTeh, $esTeh->fresh()->stok); // menu lain yang valid tidak ikut berkurang
        $this->get(route('keranjang.index'))->assertViewHas('jumlahItem', 4); // keranjang utuh
    }

    public function test_stok_terakhir_hanya_bisa_diambil_satu_checkout(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $ayam->forceFill(['stok' => 1])->save();
        $data = ['nama' => 'A', 'email' => 'a@mise.test', 'baris' => [['menu_id' => $ayam->id, 'jumlah' => 1, 'catatan' => '']]];

        app(CheckoutSolo::class)->proses($data);

        try {
            app(CheckoutSolo::class)->proses($data);
            $this->fail('Checkout kedua seharusnya ditolak.');
        } catch (CheckoutGagal $e) {
            $this->assertStringContainsString('Nasi Ayam Goreng', $e->getMessage());
        }
        $this->assertSame(0, $ayam->fresh()->stok); // tidak pernah minus
    }

    public function test_lapak_tutup_saat_checkout_ditolak(): void
    {
        $ayam = $this->menu('Nasi Ayam Goreng');
        $this->tambah($ayam, 1);
        $ayam->lapak->forceFill(['status' => 'tutup'])->save();

        $this->bayar()->assertSessionHasErrors('checkout');
        $this->assertSame(0, DB::table('pesanan')->where('email_pemesan', 'nadia@mise.test')->count());
    }

    public function test_checkout_dengan_keranjang_kosong_ditolak(): void
    {
        $this->bayar()->assertSessionHasErrors('keranjang');
    }

    public function test_nama_dan_email_wajib_valid(): void
    {
        $this->tambah($this->menu('Nasi Ayam Goreng'), 1);

        $this->bayar(['nama' => ''])->assertSessionHasErrors('nama');
        $this->bayar(['email' => 'abc'])->assertSessionHasErrors('email');
        $this->assertSame(0, DB::table('pesanan')->where('nama_pemesan', 'Nadia')->count());
    }

    public function test_kode_generator_membuat_format_yang_benar(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', KodeGenerator::kode(6));
        }
        $this->assertSame(64, strlen(KodeGenerator::token()));
        $this->assertMatchesRegularExpression('/^MT-\d{8}-0001$/', KodeGenerator::nomorTransaksi());
    }
}