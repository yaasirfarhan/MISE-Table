<?php

namespace Tests\Feature;

use App\Mail\StrukPesanan;
use App\Models\Pembayaran;
use App\Models\PesananLapak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\MembuatPesananUji;
use Tests\TestCase;

// [FAHRY] Integrasi kasir/P-01 (Tugas 4) dengan struk & rekap (Tugas 5, versi Yaasir), dan Tugas 1.
class StrukDanRekapTest extends TestCase
{
    use RefreshDatabase;
    use MembuatPesananUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    private function penjual(string $email = 'ani@mise.test'): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function jualTunai(array $isi, ?string $email = null)
    {
        $items = collect($isi)->mapWithKeys(fn ($j, $nama) => [$this->menuUji($nama)->id => $j])->all();

        return $this->actingAs($this->penjual())->post(route('penjual.kasir.store'), [
            'items' => $items, 'nama_pemesan' => 'Pak Hasan', 'email_pemesan' => $email,
            'metode' => 'tunai', 'uang_diterima' => 100000,
        ]);
    }

    public function test_kasir_tunai_membuka_struk_dan_mengirim_email_sekali(): void
    {
        Mail::fake();

        $res = $this->jualTunai(['Nasi Ayam Goreng' => 2, 'Nasi Ikan Bakar' => 1], 'hasan@contoh.test');
        $bagian = PesananLapak::firstOrFail();

        $res->assertRedirect(route('penjual.struk', $bagian->id));
        Mail::assertQueued(StrukPesanan::class, fn ($m) => $m->hasTo('hasan@contoh.test'));

        $this->get(route('penjual.struk', $bagian->id))
            ->assertOk()
            ->assertSee($bagian->pesanan->nomor_transaksi)
            ->assertSee($bagian->kode_ambil)
            ->assertSee('Nasi Ayam Goreng')
            ->assertSee('48.000')
            ->assertSee('52.000'); // kembalian

        // Email otomatis setelah lunas hanya sekali per pesanan.
        app(\App\Services\StrukService::class)->kirimSetelahLunas($bagian->pesanan_id);
        Mail::assertQueuedCount(1);

        // Kirim ulang dari halaman struk tetap bisa (tombol "Kirim ke email").
        $this->post(route('penjual.struk.email', $bagian->id))->assertSessionHas('sukses');
        Mail::assertQueuedCount(2);
        $this->assertSame(1, DB::table('pesanan')->count()); // mencetak/mengirim tidak membuat transaksi baru
    }

    public function test_email_gagal_tidak_membatalkan_transaksi(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP mati'));
        Mail::shouldReceive('queue')->andThrow(new \RuntimeException('SMTP mati'));

        $this->jualTunai(['Nasi Ayam Goreng' => 1], 'hasan@contoh.test')->assertRedirect();

        $this->assertSame('diteruskan', DB::table('pesanan')->value('status'));
        $this->assertNull(DB::table('pembayaran')->value('email_terkirim_pada'));
    }

    public function test_penjual_lain_tidak_bisa_membuka_struk(): void
    {
        $this->jualTunai(['Nasi Ayam Goreng' => 1]);
        $bagian = PesananLapak::firstOrFail();

        $this->actingAs($this->penjual('wulan@mise.test'))
            ->get(route('penjual.struk', $bagian->id))->assertForbidden();
    }

    public function test_rekap_lintas_lapak_hanya_menghitung_item_lapak_sendiri(): void
    {
        // Pesanan online lintas lapak: Rp15.000 (lapak 2) + Rp4.000 (lapak 5), dibayar QRIS.
        $p = $this->buatPesanan([['Nasi Ayam Goreng', 1], ['Es Teh Manis', 1]]);
        $this->lunas($p);
        // Penjualan kasir tunai lapak 2: Rp30.000.
        $this->jualTunai(['Nasi Ayam Goreng' => 2]);
        // Pesanan kasir yang kemudian dibatalkan tidak dihitung.
        $this->jualTunai(['Nasi Telur Balado' => 1]);
        $batal = PesananLapak::latest('id')->first();
        $this->post(route('penjual.pesanan.batal', $batal), ['alasan' => 'Stok habis']);

        $r = $this->get(route('penjual.rekap'))->assertOk();
        $d = $r->viewData('d');

        $this->assertSame(45000, $d['total']);
        $this->assertSame(15000, $d['qris']['total']);
        $this->assertSame(30000, $d['tunai']['total']);
        $this->assertSame(2, $d['trx']);
        $this->assertSame('Nasi Ayam Goreng', $d['terlaris'][0]['nama']);
        $this->assertSame(3, $d['terlaris'][0]['porsi']);
        $r->assertDontSee('Es Teh Manis');

        // CSV memakai data yang sama.
        $this->get(route('penjual.rekap.unduh'))->assertOk();
    }

    public function test_rekap_tanggal_lain_kosong_dan_tanggal_rusak_diabaikan(): void
    {
        $this->jualTunai(['Nasi Ayam Goreng' => 1]);

        $this->assertSame(0, $this->get(route('penjual.rekap', ['tanggal' => now()->subDay()->toDateString()]))->assertOk()->viewData('d')['total']);
        $this->get(route('penjual.rekap', ['tanggal' => 'bukan-tanggal']))->assertOk();
    }

    public function test_halaman_pesanan_masuk_punya_tombol_cetak_dan_suara(): void
    {
        $this->jualTunai(['Nasi Ayam Goreng' => 1]);
        $bagian = PesananLapak::firstOrFail();

        $this->get(route('penjual.pesanan.index'))
            ->assertOk()
            ->assertSee('id="tombol-suara"', false)
            ->assertSee('data-bagian="' . $bagian->id . '"', false)
            ->assertSee(route('penjual.struk', $bagian->id), false);

        // Keamanan: kode ambil tidak tampil di layar penjual, juga saat pesanan sudah siap.
        $bagian->update(['status' => 'siap']);
        $this->get(route('penjual.pesanan.index'))->assertOk()->assertDontSee($bagian->kode_ambil)->assertSee('Pindai QR Pelanggan');
    }

    public function test_ganti_kata_sandi(): void
    {
        $u = $this->penjual();
        $this->actingAs($u)->get(route('akun.sandi'))->assertOk()->assertSee('Ganti kata sandi');

        $this->put(route('akun.sandi.ubah'), ['sandi_lama' => 'salah', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHasErrors('sandi_lama');

        $lama = DB::table('users')->where('id', $u->id)->value('password');
        $sandiSeeder = collect(['password', 'mise12345', 'rahasia123'])->first(fn ($s) => Hash::check($s, $lama));
        $this->assertNotNull($sandiSeeder, 'Sesuaikan sandi seeder di test ini.');

        $this->put(route('akun.sandi.ubah'), ['sandi_lama' => $sandiSeeder, 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertRedirect(route('akun.sandi'));
        $this->assertTrue(Hash::check('sandibaru123', $u->fresh()->password));
        $this->assertNotNull($u->fresh()->email_verified_at); // A-01 tidak lagi menandai "perlu atur kata sandi"

        // Pengelola juga bisa membuka halaman yang sama (layout staf).
        $this->actingAs(User::where('peran', 'pengelola')->first())->get(route('akun.sandi'))->assertOk();
    }

    public function test_register_publik_sudah_tidak_ada_dan_beranda_untuk_pelanggan(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.test', 'password' => '12345678', 'peran' => 'pengelola'])
            ->assertNotFound();
        $this->assertSame(0, User::where('email', 'x@x.test')->count());
        $this->get('/')->assertOk();
    }
}
