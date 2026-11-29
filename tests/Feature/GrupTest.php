<?php

namespace Tests\Feature;

use App\Models\AnggotaGrup;
use App\Models\Kantin;
use App\Models\KeranjangGrup;
use App\Services\Grup\GrupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

// [DANI · Tugas 3 · M-02 Buat grup dan M-06 Gabung grup]
class GrupTest extends TestCase
{
    use RefreshDatabase;

    private const KODE = 'ABC234'; // valid: tanpa I, O, 0, 1

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        if (DB::table('kantin')->count() === 0) {
            $this->seed();
        }
    }

    // Grup siap pakai dengan satu pembuat. Mengembalikan [grup, token pembuat].
    private function grupUji(array $ubah = [], string $pembuat = 'Budi'): array
    {
        $grup = KeranjangGrup::create(array_merge([
            'kantin_id' => Kantin::query()->value('id'),
            'kode' => self::KODE,
            'status' => 'terbuka',
            'izinkan_talangan' => false,
            'kedaluwarsa_pada' => now()->addMinutes(60),
        ], $ubah));

        $token = Str::random(64);
        $grup->anggota()->create([
            'nama' => $pembuat, 'email' => 'budi@mise.test', 'token' => $token, 'adalah_pembuat' => true,
        ]);

        return [$grup, $token];
    }

    private function tambahAnggota(KeranjangGrup $grup, int $jumlah): void
    {
        for ($i = 1; $i <= $jumlah; $i++) {
            $grup->anggota()->create([
                'nama' => "Anggota $i", 'email' => "a$i@mise.test",
                'token' => Str::random(64), 'adalah_pembuat' => false,
            ]);
        }
    }

    private function data(array $ubah = []): array
    {
        return array_merge(['nama' => 'Sari', 'email' => 'sari@mise.test'], $ubah);
    }

    // ===== M-02 Buat grup =====

    public function test_form_buat_grup_tampil_dengan_pilihan_talangan(): void
    {
        $this->get(route('grup.buat'))
            ->assertOk()
            ->assertSee('data-keadaan="form"', false)
            ->assertSee('Izinkan talangi pesanan'); // label mengikuti Figma M-02
    }

    // Figma M-02: kode terlihat sebelum grup dibuat, dan grup yang dibuat memakai kode itu.
    public function test_kode_di_formulir_sama_dengan_kode_grup_yang_dibuat(): void
    {
        $kode = $this->get(route('grup.buat'))->viewData('kodeDraf');
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $kode);
        $this->assertSame($kode, $this->get(route('grup.buat'))->viewData('kodeDraf')); // tetap sama saat dimuat ulang

        $this->post(route('grup.simpan'), ['nama' => 'Andi', 'email' => 'andi@uji.test'])->assertRedirect();
        $this->assertSame($kode, \App\Models\KeranjangGrup::latest('id')->value('kode'));

        // Setelah dipakai, formulir berikutnya mendapat kode baru.
        $this->assertNotSame($kode, $this->get(route('grup.buat'))->viewData('kodeDraf'));
    }

    public function test_form_buat_grup_menjelaskan_talangan_tidak_tersedia_bila_kantin_tidak_mengizinkan(): void
    {
        Kantin::query()->update(['izinkan_talangan' => false]);

        $this->get(route('grup.buat'))
            ->assertOk()
            ->assertDontSee('Izinkan talangan')
            ->assertSee('Talangan tidak tersedia di kantin ini');
    }

    public function test_buat_grup_menyimpan_grup_pembuat_dan_cookie_token(): void
    {
        $r = $this->post(route('grup.simpan'), $this->data(['nama' => 'Dani', 'email' => 'dani@mise.test']));

        $grup = KeranjangGrup::query()->firstOrFail();
        $r->assertRedirect(route('grup.keranjang', $grup->kode)); // langsung ke keranjang grup

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{6}$/', $grup->kode);
        $this->assertSame('terbuka', $grup->status);
        $this->assertFalse($grup->izinkan_talangan);
        $this->assertEqualsWithDelta(60, now()->diffInMinutes($grup->kedaluwarsa_pada, false), 1);

        $anggota = AnggotaGrup::query()->firstOrFail();
        $this->assertSame($grup->id, $anggota->keranjang_grup_id);
        $this->assertSame('Dani', $anggota->nama);
        $this->assertTrue($anggota->adalah_pembuat);
        $this->assertSame(64, strlen($anggota->token));

        // Token disimpan di cookie perangkat, HttpOnly.
        $r->assertCookie(GrupService::namaCookie($grup->kode), $anggota->token);
        $cookie = collect($r->headers->getCookies())->first(fn ($c) => $c->getName() === GrupService::namaCookie($grup->kode));
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_halaman_undangan_menampilkan_kode_tautan_dan_qr(): void
    {
        $this->post(route('grup.simpan'), $this->data());
        $grup = KeranjangGrup::query()->firstOrFail();
        $token = AnggotaGrup::query()->firstOrFail()->token;

        // Test Laravel tidak membawa cookie antar-request, jadi cookie dikirim manual.
        $this->withCookie(GrupService::namaCookie($grup->kode), $token)
            ->get(route('grup.undangan', $grup->kode))
            ->assertOk()
            ->assertSee('data-keadaan="undangan"', false)
            ->assertSee($grup->kode)
            ->assertSee(route('grup.gabung.kode', $grup->kode))
            ->assertSee('aria-label="QR undangan grup"', false)
            ->assertDontSee('QR kode pengambilan');
    }

    public function test_halaman_undangan_tanpa_cookie_diarahkan_ke_gabung(): void
    {
        [$grup] = $this->grupUji();

        $this->get(route('grup.undangan', $grup->kode))
            ->assertRedirect(route('grup.gabung.kode', $grup->kode));
    }

    public function test_cookie_grup_lain_tidak_membuka_undangan(): void
    {
        [$grup] = $this->grupUji();
        $tokenLain = Str::random(64);

        $this->withCookie(GrupService::namaCookie($grup->kode), $tokenLain)
            ->get(route('grup.undangan', $grup->kode))
            ->assertRedirect(route('grup.gabung.kode', $grup->kode));
    }

    public function test_buat_grup_menolak_data_tidak_valid(): void
    {
        $this->from(route('grup.buat'))
            ->post(route('grup.simpan'), ['nama' => '', 'email' => 'bukan-email'])
            ->assertRedirect(route('grup.buat'))
            ->assertSessionHasErrors(['nama', 'email']);

        $this->assertSame(0, KeranjangGrup::count());
    }

    public function test_talangan_aktif_hanya_jika_kantin_mengizinkan_dan_pembuat_memilih(): void
    {
        // Kantin izinkan + dipilih
        $this->post(route('grup.simpan'), $this->data(['talangan' => '1']));
        $this->assertTrue(KeranjangGrup::query()->latest('id')->first()->izinkan_talangan);

        // Kantin izinkan, tidak dipilih
        $this->post(route('grup.simpan'), $this->data());
        $this->assertFalse(KeranjangGrup::query()->latest('id')->first()->izinkan_talangan);

        // Kantin tidak izinkan: pilihan dari form diabaikan
        Kantin::query()->update(['izinkan_talangan' => false]);
        $this->post(route('grup.simpan'), $this->data(['talangan' => '1']));
        $this->assertFalse(KeranjangGrup::query()->latest('id')->first()->izinkan_talangan);
    }

    // ===== M-06 Gabung grup: tiga tampilan berbeda =====

    public function test_halaman_gabung_tanpa_kode_menampilkan_kotak_kode(): void
    {
        $this->get(route('grup.gabung'))
            ->assertOk()
            ->assertSee('data-keadaan="kosong"', false)
            ->assertSee('Kode undangan');
    }

    public function test_kode_ditemukan_menampilkan_ringkasan_dan_form(): void
    {
        $this->grupUji(['izinkan_talangan' => true]);

        $this->get(route('grup.gabung.kode', self::KODE))
            ->assertOk()
            ->assertSee('data-keadaan="ditemukan"', false)
            ->assertSee('Grup ditemukan')
            ->assertSee('Grup dari Budi')
            ->assertSee('1 / 10')
            ->assertSee('name="nama"', false) // formulir gabung tampil
            ->assertDontSee('budi@mise.test') // email anggota tidak tampil
            ->assertDontSee('Kode tidak ditemukan')
            ->assertDontSee('Grup sudah ditutup');
    }

    public function test_kode_salah_menampilkan_pesan_kode_tidak_ditemukan(): void
    {
        $this->grupUji();

        $this->get(route('grup.gabung', ['kode' => 'ZZZZ22']))
            ->assertOk()
            ->assertSee('data-keadaan="salah"', false)
            ->assertSee('Kode tidak ditemukan')
            ->assertDontSee('Grup ditemukan')
            ->assertDontSee('Grup sudah ditutup')
            ->assertDontSee('name="nama"', false);
    }

    public function test_kode_berformat_salah_diperlakukan_sebagai_kode_salah(): void
    {
        $this->grupUji();

        foreach (['ABC', 'ABCDEFG', 'ABC10O', '<script>'] as $kode) {
            $this->get(route('grup.gabung', ['kode' => $kode]))
                ->assertOk()
                ->assertSee('data-keadaan="salah"', false);
        }
    }

    public function test_grup_tertutup_menampilkan_pesan_berbeda_dari_kode_salah_dan_ditemukan(): void
    {
        $kasus = [
            'terkunci' => ['status' => 'terkunci'],
            'checkout' => ['status' => 'checkout'],
            'batal' => ['status' => 'batal'],
            'kedaluwarsa' => ['kedaluwarsa_pada' => now()->subMinute()],
        ];

        foreach ($kasus as $nama => $ubah) {
            KeranjangGrup::query()->delete();
            $this->grupUji($ubah);

            $this->get(route('grup.gabung.kode', self::KODE))
                ->assertOk()
                ->assertSee('data-keadaan="tertutup"', false)
                ->assertSee('Grup sudah ditutup')
                ->assertDontSee('Grup ditemukan')
                ->assertDontSee('Kode tidak ditemukan');
        }
    }

    public function test_kode_huruf_kecil_dan_spasi_dikenali(): void
    {
        $this->grupUji();

        $this->get(route('grup.gabung', ['kode' => ' abc 234 ']))
            ->assertOk()
            ->assertSee('data-keadaan="ditemukan"', false);
    }

    public function test_nama_pembuat_di_ringkasan_di_escape(): void
    {
        $this->grupUji([], '<script>alert(1)</script>');

        $this->get(route('grup.gabung.kode', self::KODE))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    // ===== M-06 Gabung grup: bergabung =====

    public function test_gabung_berhasil_membuat_anggota_dan_cookie_token(): void
    {
        [$grup] = $this->grupUji();

        $r = $this->post(route('grup.gabung.simpan', self::KODE), $this->data());

        $r->assertRedirect(route('grup.keranjang', self::KODE));
        $this->assertSame(2, $grup->anggota()->count());

        $baru = $grup->anggota()->where('adalah_pembuat', false)->firstOrFail();
        $this->assertSame('Sari', $baru->nama);
        $this->assertSame('sari@mise.test', $baru->email);
        $this->assertSame(64, strlen($baru->token));
        $r->assertCookie(GrupService::namaCookie(self::KODE), $baru->token);
    }

    public function test_gabung_lewat_kode_huruf_kecil_tetap_berhasil(): void
    {
        [$grup] = $this->grupUji();

        $this->post(route('grup.gabung.simpan', 'abc234'), $this->data())
            ->assertRedirect(route('grup.keranjang', self::KODE));

        $this->assertSame(2, $grup->anggota()->count());
    }

    public function test_anggota_ke_11_ditolak(): void
    {
        [$grup] = $this->grupUji();
        $this->tambahAnggota($grup, 9); // pembuat + 9 = 10 anggota (penuh)

        // Tampilan: grup ditemukan tetapi penuh, tanpa formulir gabung
        $this->get(route('grup.gabung.kode', self::KODE))
            ->assertOk()
            ->assertSee('10 / 10')
            ->assertSee('Grup sudah penuh')
            ->assertDontSee('name="nama"', false);

        // Server: pengiriman paksa tetap ditolak, tidak ada anggota baru, tidak ada cookie
        $r = $this->post(route('grup.gabung.simpan', self::KODE), $this->data(['nama' => 'Anggota Sebelas']));

        $r->assertRedirect(route('grup.gabung.kode', self::KODE))
            ->assertSessionHasErrors('grup')
            ->assertCookieMissing(GrupService::namaCookie(self::KODE));
        $this->assertSame(10, $grup->anggota()->count());
        $this->assertDatabaseMissing('anggota_grup', ['nama' => 'Anggota Sebelas']);
    }

    public function test_anggota_ke_10_masih_diterima(): void
    {
        [$grup] = $this->grupUji();
        $this->tambahAnggota($grup, 8); // 9 anggota

        $this->post(route('grup.gabung.simpan', self::KODE), $this->data())
            ->assertRedirect(route('grup.keranjang', self::KODE));

        $this->assertSame(10, $grup->anggota()->count());
    }

    public function test_bagian_yang_dibatalkan_tidak_dihitung_terhadap_batas(): void
    {
        [$grup] = $this->grupUji();
        $this->tambahAnggota($grup, 9);
        $grup->anggota()->where('nama', 'Anggota 1')->update(['dibatalkan_pada' => now()]);

        $this->post(route('grup.gabung.simpan', self::KODE), $this->data())
            ->assertRedirect(route('grup.keranjang', self::KODE));

        $this->assertSame(11, $grup->anggota()->count()); // baris tetap ada, 10 yang aktif
        $this->assertSame(10, $grup->anggota()->aktif()->count());
    }

    public function test_gabung_ke_kode_salah_atau_grup_tertutup_ditolak(): void
    {
        [$grup] = $this->grupUji(['status' => 'terkunci']);

        $this->post(route('grup.gabung.simpan', self::KODE), $this->data())
            ->assertRedirect(route('grup.gabung.kode', self::KODE))
            ->assertCookieMissing(GrupService::namaCookie(self::KODE));
        $this->assertSame(1, $grup->anggota()->count());

        $this->post(route('grup.gabung.simpan', 'ZZZZ22'), $this->data())
            ->assertRedirect(route('grup.gabung.kode', 'ZZZZ22'));
        $this->assertSame(1, $grup->anggota()->count());
    }

    public function test_gabung_menolak_data_tidak_valid(): void
    {
        [$grup] = $this->grupUji();

        $this->from(route('grup.gabung.kode', self::KODE))
            ->post(route('grup.gabung.simpan', self::KODE), ['nama' => '', 'email' => 'salah'])
            ->assertSessionHasErrors(['nama', 'email']);

        $this->assertSame(1, $grup->anggota()->count());
    }

    public function test_perangkat_yang_sudah_anggota_tidak_membuat_anggota_ganda(): void
    {
        [$grup, $token] = $this->grupUji();

        // Kirim ulang dari perangkat pembuat (cookie token ada)
        $this->withCookie(GrupService::namaCookie(self::KODE), $token)
            ->post(route('grup.gabung.simpan', self::KODE), $this->data())
            ->assertRedirect(route('grup.keranjang', self::KODE));
        $this->assertSame(1, $grup->anggota()->count());

        // Memindai QR lagi dari perangkat yang sama: langsung masuk ke grup
        $this->withCookie(GrupService::namaCookie(self::KODE), $token)
            ->get(route('grup.gabung.kode', self::KODE))
            ->assertRedirect(route('grup.keranjang', self::KODE));
    }

    public function test_cookie_token_mengenali_anggota_di_halaman_grup(): void
    {
        [$grup, $token] = $this->grupUji();

        $this->get(route('grup.keranjang', self::KODE))
            ->assertRedirect(route('grup.gabung.kode', self::KODE));

        $this->withCookie(GrupService::namaCookie(self::KODE), $token)
            ->get(route('grup.keranjang', self::KODE))
            ->assertOk()
            ->assertSee('Budi')->assertSee('(kamu)'); // M-05: kartu milik sendiri ditandai
    }

    // ===== Throttle =====

    public function test_route_gabung_grup_dibatasi_throttle(): void
    {
        $this->grupUji();

        for ($i = 1; $i <= 30; $i++) {
            $this->get(route('grup.gabung', ['kode' => 'ZZZZ22']))->assertOk();
        }

        // Percobaan ke-31 dalam semenit: GET maupun POST sama-sama diblokir
        $this->get(route('grup.gabung', ['kode' => 'ZZZZ23']))->assertStatus(429);
        $this->post(route('grup.gabung.simpan', self::KODE), $this->data())->assertStatus(429);
    }

    public function test_route_buat_grup_dibatasi_throttle(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post(route('grup.simpan'), $this->data())->assertRedirect();
        }

        $this->post(route('grup.simpan'), $this->data())->assertStatus(429);
    }
}
