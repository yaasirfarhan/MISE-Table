<?php

namespace Tests\Feature;

use App\Models\AnggotaGrup;
use App\Models\Kantin;
use App\Models\KeranjangGrup;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\Grup\GrupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\MembuatPesananUji;
use Tests\TestCase;

// [DANI · Tugas 3] M-05 Keranjang grup, CheckoutGrup, split bill, M-07 Pembayaran,
// webhook Midtrans, talangan, Batalkan bagianku, dan CekBatasBayar.
class GrupPembayaranTest extends TestCase
{
    use RefreshDatabase;
    use MembuatPesananUji;

    private const KUNCI = 'SB-Mid-server-uji';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Mail::fake();

        config(['services.midtrans.server_key' => self::KUNCI, 'services.midtrans.base_url' => 'https://api.sandbox.midtrans.com']);
        Http::fake([
            '*/v2/charge' => Http::response([
                'transaction_status' => 'pending', 'transaction_id' => 'trx-uji', 'qr_string' => '00020101021226QRIS-UJI', 'actions' => [],
            ]),
            '*/cancel' => Http::response(['transaction_status' => 'cancel']),
        ]);
    }

    // ===== Pembantu =====

    /** @return array{0: KeranjangGrup, 1: AnggotaGrup, 2: AnggotaGrup} [grup, pembuat, anggota] */
    private function grup(bool $talangan = false): array
    {
        $svc = app(GrupService::class);
        Kantin::query()->update(['izinkan_talangan' => true]);
        $pembuat = $svc->buat('Andi', 'andi@uji.test', $talangan);
        $nadia = $svc->gabung($pembuat->grup->kode, 'Nadia', 'nadia@uji.test');

        return [$pembuat->grup->fresh('kantin'), $pembuat, $nadia];
    }

    private function sebagai(AnggotaGrup $a): static
    {
        return $this->withCookie(GrupService::namaCookie($a->grup->kode), $a->token);
    }

    private function tambah(AnggotaGrup $a, string $menu, int $jumlah = 1)
    {
        return $this->sebagai($a)->post(route('grup.item.tambah', $a->grup->kode), [
            'menu_id' => $this->menuUji($menu)->id, 'jumlah' => $jumlah,
        ]);
    }

    // Andi: 2 Nasi Ayam Goreng (30.000). Nadia: 1 Es Teh Manis (4.000) + 1 Bakso Urat (15.000).
    private function checkoutGrup(bool $talangan = false): array
    {
        [$grup, $andi, $nadia] = $this->grup($talangan);
        $this->tambah($andi, 'Nasi Ayam Goreng', 2)->assertRedirect();
        $this->tambah($nadia, 'Es Teh Manis')->assertRedirect();
        $this->tambah($nadia, 'Bakso Urat')->assertRedirect();
        $this->sebagai($andi)->post(route('grup.checkout', $grup->kode))->assertRedirect();

        return [Pesanan::where('keranjang_grup_id', $grup->id)->firstOrFail(), $andi, $nadia];
    }

    private function webhook(Pembayaran $t, string $status = 'settlement', ?int $nominal = null)
    {
        $t->refresh();
        $kotor = number_format($nominal ?? $t->jumlah, 2, '.', '');
        $data = ['order_id' => $t->midtrans_order_id, 'status_code' => '200', 'gross_amount' => $kotor, 'transaction_status' => $status];
        $data['signature_key'] = hash('sha512', $data['order_id'] . '200' . $kotor . self::KUNCI);

        return $this->postJson(route('midtrans.notifikasi'), $data);
    }

    private function bukaQr(Pesanan $p, ?AnggotaGrup $a = null): void
    {
        ($a ? $this->sebagai($a) : $this)->get(route('pembayaran.show', $p->token_akses))->assertOk();
    }

    // ===== M-05 =====

    public function test_anggota_hanya_bisa_mengubah_item_miliknya_dan_hanya_pembuat_yang_mengunci(): void
    {
        [$grup, $andi, $nadia] = $this->grup();
        $this->tambah($andi, 'Nasi Ayam Goreng');
        $itemAndi = $grup->item()->firstOrFail();

        $this->sebagai($nadia)->post(route('grup.item.ubah', [$grup->kode, $itemAndi->id]), ['jumlah' => 5])
            ->assertSessionHasErrors('grup');
        $this->assertSame(1, $itemAndi->fresh()->jumlah);

        $this->sebagai($nadia)->get(route('grup.keranjang', $grup->kode))
            ->assertOk()->assertSee('Nasi Ayam Goreng')->assertSee('Hanya lihat')->assertDontSee('Checkout grup');
        $this->sebagai($andi)->get(route('grup.keranjang', $grup->kode))->assertSee('Checkout grup')->assertDontSee('Kunci grup');

        // Tidak ada langkah kunci: hanya pembuat yang bisa checkout, setelah itu menu tidak bisa diubah.
        $this->sebagai($nadia)->post(route('grup.checkout', $grup->kode))->assertSessionHasErrors('grup');
        $this->sebagai($andi)->post(route('grup.checkout', $grup->kode))->assertRedirect();
        $this->tambah($nadia, 'Es Teh Manis')->assertSessionHasErrors('grup');
    }

    public function test_stok_grup_tidak_boleh_melebihi_stok_menu(): void
    {
        [$grup, $andi, $nadia] = $this->grup();
        Menu::where('nama', 'Nasi Ikan Bakar')->update(['stok' => 3]);

        $this->tambah($andi, 'Nasi Ikan Bakar', 2)->assertSessionHasNoErrors();
        $this->tambah($nadia, 'Nasi Ikan Bakar', 2)->assertSessionHasErrors('grup');
    }

    // ===== CheckoutGrup + split bill =====

    public function test_checkout_grup_membuat_tagihan_per_anggota_dan_mengurangi_stok(): void
    {
        $stokAwal = $this->menuUji('Nasi Ayam Goreng')->stok;
        [$p, $andi, $nadia] = $this->checkoutGrup();

        $this->assertSame('grup', $p->jenis);
        $this->assertSame(49000, $p->total);
        $tagihan = $p->pembayaran()->pluck('jumlah', 'anggota_grup_id')->all();
        $this->assertSame([$andi->id => 30000, $nadia->id => 19000], $tagihan);
        $this->assertSame($stokAwal - 2, $this->menuUji('Nasi Ayam Goreng')->stok);
        $this->assertSame('checkout', $andi->grup->fresh()->status);

        // Setelah checkout, keranjang grup mengarah ke pembayaran.
        $this->sebagai($nadia)->get(route('grup.keranjang', $andi->grup->kode))
            ->assertRedirect(route('pembayaran.show', $p->token_akses));
    }

    public function test_checkout_ditolak_bila_keranjang_kosong(): void
    {
        [$grup, $andi] = $this->grup();

        $this->sebagai($andi)->post(route('grup.checkout', $grup->kode))->assertSessionHasErrors('grup');
        $this->assertSame(0, Pesanan::count());
    }

    // ===== M-07 + webhook =====

    public function test_halaman_bayar_menampilkan_qr_milik_sendiri_dan_status_anggota(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup();

        $this->sebagai($nadia)->get(route('pembayaran.show', $p->token_akses))
            ->assertOk()->assertSee('Bagian Nadia')->assertSee('Rp 19.000')->assertSee('Status anggota')
            ->assertSee('Batalkan bagianku')->assertSee('aria-label="QR kode pengambilan"', false);

        $t = $p->pembayaran()->where('anggota_grup_id', $nadia->id)->first();
        $this->assertNotNull($t->midtrans_order_id);
        $this->assertSame('00020101021226QRIS-UJI', $t->qris_string);
        // Tagihan Andi belum dibuka → belum ada QRIS di Midtrans.
        $this->assertNull($p->pembayaran()->where('anggota_grup_id', $andi->id)->value('midtrans_order_id'));
    }

    public function test_webhook_lunas_semua_anggota_meneruskan_pesanan_sekali(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup();
        $this->bukaQr($p, $andi);
        $this->bukaQr($p, $nadia);
        [$tAndi, $tNadia] = [$p->pembayaran()->where('anggota_grup_id', $andi->id)->first(), $p->pembayaran()->where('anggota_grup_id', $nadia->id)->first()];

        $this->webhook($tAndi)->assertOk();
        $this->assertSame('menunggu_bayar', $p->fresh()->status); // Nadia belum bayar

        $this->webhook($tNadia)->assertOk();
        $this->webhook($tNadia)->assertOk(); // notifikasi dikirim ulang Midtrans

        $p->refresh();
        $this->assertSame('diteruskan', $p->status);
        $this->assertNotNull($p->nomor_antrean);
        $this->assertSame(['diterima'], $p->bagianLapak()->pluck('status')->unique()->values()->all());
        $this->assertSame(2, Pembayaran::where('pesanan_id', $p->id)->where('status', 'lunas')->count());
        Mail::assertQueuedCount(1); // struk (StrukService Tugas 5) sekali, setelah pesanan diteruskan
    }

    public function test_webhook_palsu_atau_nominal_berbeda_ditolak(): void
    {
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1]]);
        $p = Pesanan::find($p->id);
        $this->bukaQr($p);
        $t = $p->pembayaran()->first();

        $this->postJson(route('midtrans.notifikasi'), [
            'order_id' => $t->midtrans_order_id, 'status_code' => '200', 'gross_amount' => '15000.00',
            'transaction_status' => 'settlement', 'signature_key' => 'palsu',
        ])->assertForbidden();
        $this->webhook($t, 'settlement', 1000)->assertStatus(422);

        $this->assertSame('menunggu', $t->fresh()->status);
    }

    public function test_pesanan_solo_lunas_lewat_webhook_masuk_ke_lapak(): void
    {
        $p = Pesanan::find($this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]])->id);
        $this->bukaQr($p);

        $this->webhook($p->pembayaran()->first())->assertOk();

        $this->assertSame('diteruskan', $p->fresh()->status);
        $this->get(route('pembayaran.show', $p->token_akses))->assertRedirect(route('pembayaran.hasil', $p->token_akses));
        $this->get(route('pembayaran.hasil', $p->token_akses))->assertOk()
            ->assertSee('Pembayaran berhasil')->assertSee('Lihat status pesanan');
        $this->get(route('pesanan.show', $p->token_akses))->assertOk();
    }

    public function test_cek_status_menampilkan_halaman_hasil(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup();
        $this->bukaQr($p, $nadia);
        $t = $p->pembayaran()->where('anggota_grup_id', $nadia->id)->first();

        // Belum dibayar di Midtrans
        Http::fake(['*/status' => Http::response(['transaction_status' => 'pending'])]);
        $this->sebagai($nadia)->post(route('pembayaran.cek', $p->token_akses))
            ->assertRedirect(route('pembayaran.hasil', $p->token_akses));
        $this->sebagai($nadia)->get(route('pembayaran.hasil', $p->token_akses))
            ->assertOk()->assertSee('Pembayaran belum masuk')->assertSee('Kembali ke QR');

        // Sudah dibayar: bagian Nadia lunas, Andi belum → menunggu anggota lain
        $this->webhook($t)->assertOk();
        $this->sebagai($nadia)->get(route('pembayaran.hasil', $p->token_akses))
            ->assertOk()->assertSee('Bagianmu sudah lunas')->assertSee('1 dari 2 lunas');
    }

    public function test_waktu_tersisa_ditampilkan_dalam_menit_dan_detik_bulat(): void
    {
        [$p, , $nadia] = $this->checkoutGrup();
        $html = $this->sebagai($nadia)->get(route('pembayaran.show', $p->token_akses))->getContent();

        $this->assertMatchesRegularExpression('/data-sisa="\d+"/', $html);
        $this->assertMatchesRegularExpression('/>\d{2}:\d{2}</', $html);
        $this->assertStringNotContainsString('Midtrans Sandbox', $html);
    }

    // ===== Batas bayar =====

    public function test_batas_lewat_bagian_belum_lunas_dibatalkan_dan_stok_kembali_sekali(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup();
        $stokEsTeh = $this->menuUji('Es Teh Manis')->stok;
        $this->bukaQr($p, $andi);
        $this->webhook($p->pembayaran()->where('anggota_grup_id', $andi->id)->first())->assertOk();

        $this->travel(11)->minutes();
        $this->artisan('pembayaran:cek-batas')->assertSuccessful();
        $this->artisan('pembayaran:cek-batas')->assertSuccessful(); // dijalankan lagi: tidak dobel

        $p->refresh();
        $this->assertSame('diteruskan', $p->status);
        $this->assertSame(30000, $p->total);
        $this->assertSame($stokEsTeh + 1, $this->menuUji('Es Teh Manis')->stok);
        $this->assertSame('kedaluwarsa', $p->pembayaran()->where('anggota_grup_id', $nadia->id)->value('status'));
        // Lapak 5 (Es Teh) hanya berisi item Nadia → bagiannya batal. Lapak 2 (Andi) diterima.
        $status = $p->bagianLapak()->with('lapak')->get()->mapWithKeys(fn ($b) => [$b->lapak->nomor => $b->status])->all();
        $this->assertSame('diterima', $status[2]);
        $this->assertSame('batal', $status[5]);
    }

    public function test_batas_lewat_tanpa_ada_yang_lunas_membatalkan_seluruh_pesanan(): void
    {
        [$p] = $this->checkoutGrup();
        $stok = $this->menuUji('Nasi Ayam Goreng')->stok;

        $this->travel(11)->minutes();
        $this->artisan('pembayaran:cek-batas')->assertSuccessful();

        $this->assertSame('batal', $p->fresh()->status);
        $this->assertSame($stok + 2, $this->menuUji('Nasi Ayam Goreng')->stok);
    }

    public function test_grup_yang_tidak_checkout_60_menit_ditutup(): void
    {
        [$grup] = $this->grup();
        $this->travel(61)->minutes();
        $this->artisan('pembayaran:cek-batas')->assertSuccessful();

        $this->assertSame('batal', $grup->fresh()->status);
    }

    // ===== Batalkan bagianku =====

    public function test_batalkan_bagianku_mengembalikan_stok_dan_meneruskan_sisa_yang_lunas(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup();
        $stokBakso = $this->menuUji('Bakso Urat')->stok;
        $this->bukaQr($p, $andi);
        $this->webhook($p->pembayaran()->where('anggota_grup_id', $andi->id)->first())->assertOk();

        // Andi sudah lunas → tidak bisa membatalkan bagiannya.
        $this->sebagai($andi)->post(route('pembayaran.batal', $p->token_akses))->assertSessionHasErrors('bayar');

        $this->sebagai($nadia)->post(route('pembayaran.batal', $p->token_akses))->assertRedirect(route('pesanan.show', $p->token_akses));
        $this->sebagai($nadia)->post(route('pembayaran.batal', $p->token_akses)); // klik dua kali

        $this->assertSame($stokBakso + 1, $this->menuUji('Bakso Urat')->stok);
        $this->assertSame('diteruskan', $p->fresh()->status);
        $this->assertSame(30000, $p->fresh()->total);
    }

    // ===== Talangan =====

    public function test_talangan_hanya_jika_diizinkan_dan_memblokir_pembatalan(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup(talangan: false);
        $tNadia = $p->pembayaran()->where('anggota_grup_id', $nadia->id)->first();
        $this->sebagai($andi)->post(route('pembayaran.talangi', [$p->token_akses, $tNadia->id]))->assertSessionHasErrors('bayar');
        $this->assertNull($tNadia->fresh()->dibayar_oleh_anggota_id);
    }

    public function test_pembuat_menalangi_bagian_anggota(): void
    {
        [$p, $andi, $nadia] = $this->checkoutGrup(talangan: true);
        $tNadia = $p->pembayaran()->where('anggota_grup_id', $nadia->id)->first();

        // Anggota biasa tidak bisa menalangi.
        $tAndi = $p->pembayaran()->where('anggota_grup_id', $andi->id)->first();
        $this->sebagai($nadia)->post(route('pembayaran.talangi', [$p->token_akses, $tAndi->id]))->assertSessionHasErrors('bayar');

        $this->sebagai($andi)->post(route('pembayaran.talangi', [$p->token_akses, $tNadia->id]))
            ->assertRedirect(route('pembayaran.show', [$p->token_akses, 'tagihan' => $tNadia->id]));
        $this->assertSame($andi->id, $tNadia->fresh()->dibayar_oleh_anggota_id);

        // Pemilik tidak bisa membatalkan bagian yang sudah ditalangi, dan tidak melihat QR lagi.
        $this->sebagai($nadia)->post(route('pembayaran.batal', $p->token_akses))->assertSessionHasErrors('bayar');
        $this->sebagai($nadia)->get(route('pembayaran.show', $p->token_akses))->assertSee('ditalangi');

        // Pembuat membayar QR tagihan Nadia; kepemilikan item tetap milik Nadia.
        $this->sebagai($andi)->get(route('pembayaran.show', [$p->token_akses, 'tagihan' => $tNadia->id]))->assertOk()->assertSee('Kamu menalangi');
        $this->webhook($tNadia)->assertOk();
        $t = $tNadia->fresh();
        $this->assertSame('lunas', $t->status);
        $this->assertSame($nadia->id, $t->anggota_grup_id);
        $this->assertSame($andi->id, $t->dibayar_oleh_anggota_id);
    }
}
