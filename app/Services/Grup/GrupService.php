<?php

namespace App\Services\Grup;

use App\Models\AnggotaGrup;
use App\Models\Kantin;
use App\Models\KeranjangGrup;
use App\Support\KodeGenerator;
use Illuminate\Support\Facades\DB;

// [DANI · Tugas 3 · M-02 dan M-06] Logika membuat grup dan bergabung.
// Semua aturan (kode, batas 10 anggota, grup tertutup, izin talangan) dijalankan di sini,
// di server, bukan hanya di tampilan (PRD 9).
class GrupService
{
    // Cookie token anggota hidup 1 hari: cukup untuk checkout, pembayaran, dan pengambilan.
    public const MASA_COOKIE_MENIT = 1440;

    // Pola kode undangan: 6 karakter dari alfabet KodeGenerator (tanpa I, O, 0, 1).
    private const POLA_KODE = '/^[A-HJ-NP-Z2-9]{6}$/';

    // Nama cookie per grup, supaya satu perangkat bisa ikut lebih dari satu grup.
    public static function namaCookie(string $kode): string
    {
        return 'mise_anggota_'.$kode;
    }

    // Kode dari input pelanggan: huruf kecil, spasi, dan tanda hubung dimaklumi.
    public static function normalisasiKode(?string $mentah): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', (string) $mentah));
    }

    public static function kodeValid(string $kode): bool
    {
        return preg_match(self::POLA_KODE, $kode) === 1;
    }

    // M-02: buat grup. Pembuat otomatis menjadi anggota pertama.
    // Talangan aktif hanya jika kantin mengizinkan DAN pembuat memilihnya (PRD 8.5).
    // $kodeDraf: kode yang sudah ditampilkan di formulir M-02 (sesuai Figma, kode terlihat sebelum
    // grup dibuat). Dipakai bila formatnya benar dan belum dipakai grup lain; selain itu dibuat baru.
    public function buat(string $nama, string $email, bool $talangan, ?string $kodeDraf = null): AnggotaGrup
    {
        $kantin = Kantin::query()->firstOrFail();

        return DB::transaction(function () use ($kantin, $nama, $email, $talangan, $kodeDraf) {
            $kode = $kodeDraf && self::kodeValid($kodeDraf)
                && ! KeranjangGrup::query()->where('kode', $kodeDraf)->lockForUpdate()->exists()
                ? $kodeDraf : $this->kodeUnik();

            $grup = KeranjangGrup::create([
                'kantin_id'        => $kantin->id,
                'kode'             => $kode,
                'status'           => KeranjangGrup::STATUS_TERBUKA,
                'izinkan_talangan' => $talangan && $kantin->izinkan_talangan,
                'kedaluwarsa_pada' => now()->addMinutes(KeranjangGrup::MASA_BERLAKU_MENIT),
            ]);

            $anggota = $grup->anggota()->create([
                'nama'           => $nama,
                'email'          => $email,
                'token'          => KodeGenerator::token(),
                'adalah_pembuat' => true,
            ]);
            $anggota->setRelation('grup', $grup);

            return $anggota;
        });
    }

    // M-06: periksa kode. Melempar GrupGagal (salah/tertutup) bila tidak bisa dipakai.
    // Grup yang penuh tetap "ditemukan"; penuhnya dicek lewat jumlahAnggota().
    public function cekKode(?string $kodeMentah): KeranjangGrup
    {
        $kode = self::normalisasiKode($kodeMentah);

        if (! self::kodeValid($kode)) {
            throw $this->kodeSalah();
        }

        $grup = KeranjangGrup::query()->with('kantin')->where('kode', $kode)->first();
        if ($grup === null) {
            throw $this->kodeSalah();
        }

        if (! $grup->bisaDigabungi()) {
            throw $this->grupTertutup();
        }

        return $grup;
    }

    // M-06: bergabung. Pemeriksaan dilakukan lagi di dalam transaksi dengan baris grup dikunci,
    // sehingga dua orang yang menekan Gabung bersamaan tidak bisa menembus batas 10 anggota.
    public function gabung(?string $kodeMentah, string $nama, string $email): AnggotaGrup
    {
        $kode = self::normalisasiKode($kodeMentah);

        if (! self::kodeValid($kode)) {
            throw $this->kodeSalah();
        }

        return DB::transaction(function () use ($kode, $nama, $email) {
            $grup = KeranjangGrup::query()->where('kode', $kode)->lockForUpdate()->first();

            if ($grup === null) {
                throw $this->kodeSalah();
            }
            if (! $grup->bisaDigabungi()) {
                throw $this->grupTertutup();
            }
            if ($this->jumlahAnggota($grup) >= KeranjangGrup::MAKS_ANGGOTA) {
                throw new GrupGagal(
                    GrupGagal::PENUH,
                    'Grup ini sudah penuh. Maksimal '.KeranjangGrup::MAKS_ANGGOTA.' anggota per grup.'
                );
            }

            $anggota = $grup->anggota()->create([
                'nama'           => $nama,
                'email'          => $email,
                'token'          => KodeGenerator::token(),
                'adalah_pembuat' => false,
            ]);
            $anggota->setRelation('grup', $grup);

            return $anggota;
        });
    }

    // Anggota yang masih dihitung terhadap batas 10 (bagian yang dibatalkan tidak dihitung).
    public function jumlahAnggota(KeranjangGrup $grup): int
    {
        return $grup->anggota()->aktif()->count();
    }

    // Mengenali anggota dari token di cookie perangkat. Token milik grup lain tidak berlaku.
    public function anggotaDariToken(KeranjangGrup $grup, mixed $token): ?AnggotaGrup
    {
        if (! is_string($token) || strlen($token) !== 64) {
            return null;
        }

        return $grup->anggota()->where('token', $token)->first();
    }

    // Kode unik di tabel keranjang_grup. KodeGenerator::kode() tidak memeriksa tabel ini.
    public function kodeUnik(): string
    {
        do {
            $kode = KodeGenerator::kode(6);
        } while (KeranjangGrup::query()->where('kode', $kode)->exists());

        return $kode;
    }

    private function kodeSalah(): GrupGagal
    {
        return new GrupGagal(
            GrupGagal::SALAH,
            'Kode grup tidak ditemukan. Periksa lagi: kode terdiri dari 6 huruf besar dan angka.'
        );
    }

    private function grupTertutup(): GrupGagal
    {
        return new GrupGagal(
            GrupGagal::TERTUTUP,
            'Grup ini sudah ditutup dan tidak menerima anggota baru.'
        );
    }
}
