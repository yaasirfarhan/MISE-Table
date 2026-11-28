<?php

namespace App\Services\Pembayaran;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PembayaranQris implements MetodePembayaran
{
    private const MASA_BERLAKU_MENIT = 15;

    private string $serverKey;
    private string $baseUrl;
    private ?string $urlGambarQr = null;

    // Constructor: ambil kunci & alamat Midtrans dari config.
    // Bisa juga diisi manual (berguna untuk pengujian).
    public function __construct(?string $serverKey = null, ?string $baseUrl = null)
    {
        $this->serverKey = $serverKey ?? (string) config('services.midtrans.server_key');
        $this->baseUrl   = $baseUrl ?? (string) config('services.midtrans.base_url');

        if ($this->serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }
    }

    public function metode(): string
    {
        return Pembayaran::METODE_QRIS;
    }

    // Kasir (Tugas 4): buat catatan pembayaran baru lalu minta QRIS ke Midtrans.
    public function bayar(Pesanan $pesanan): Pembayaran
    {
        $pembayaran = $pesanan->pembayaran()->create([
            'metode'      => $this->metode(),
            'jumlah'      => $pesanan->total,
            'status'      => Pembayaran::STATUS_MENUNGGU,
            'batas_bayar' => now()->addMinutes(self::MASA_BERLAKU_MENIT),
        ]);

        return $this->tagih($pembayaran);
    }

    // [Tugas 3 · M-07] Minta QRIS untuk tagihan yang SUDAH ada (dibuat CheckoutSolo/CheckoutGrup).
    // Masa berlaku QR disamakan dengan batas bayar tagihan, jadi QR mati bersamaan dengan batasnya.
    public function tagih(Pembayaran $pembayaran): Pembayaran
    {
        // order_id di Midtrans harus unik setiap kali charge. Grup: satu pesanan punya banyak
        // tagihan, jadi id tagihan ikut dipakai.
        $orderId = $pembayaran->pesanan->nomor_transaksi . '-' . $pembayaran->id . '-Q' . now()->format('His');
        $menit = $pembayaran->batas_bayar
            ? max(1, (int) ceil(now()->diffInSeconds($pembayaran->batas_bayar, false) / 60))
            : self::MASA_BERLAKU_MENIT;

        $data = $this->kirim('post', '/v2/charge', [
            'payment_type'        => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $pembayaran->jumlah],
            'qris'                => ['acquirer' => 'gopay'],
            'custom_expiry'       => ['expiry_duration' => $menit, 'unit' => 'minute'],
        ]);

        $this->urlGambarQr = $this->ambilUrlQr($data['actions'] ?? []);

        // URL gambar QR dari Midtrans disimpan sementara di cache (tidak ada kolomnya di tabel),
        // supaya halaman M-07 bisa memberi tautan untuk simulator Sandbox.
        if ($this->urlGambarQr) {
            \Illuminate\Support\Facades\Cache::put("qris_url_{$pembayaran->id}", $this->urlGambarQr, now()->addHours(2));
        }

        $pembayaran->update([
            'midtrans_order_id'       => $orderId,
            'midtrans_transaction_id' => $data['transaction_id'] ?? null,
            'qris_string'             => $data['qr_string'] ?? null,
            'batas_bayar'             => $pembayaran->batas_bayar ?? now()->addMinutes($menit),
        ]);

        return $pembayaran;
    }

    // Tanya Midtrans: QRIS ini sudah dibayar belum? Lalu perbarui catatannya.
    public function cekStatus(Pembayaran $pembayaran): Pembayaran
    {
        if ($pembayaran->status !== Pembayaran::STATUS_MENUNGGU) {
            return $pembayaran; // sudah final, tidak perlu tanya lagi
        }

        $data = $this->kirim('get', "/v2/{$pembayaran->midtrans_order_id}/status");

        $pembayaran->status = self::statusDari($data['transaction_status']);

        if ($pembayaran->status === Pembayaran::STATUS_LUNAS) {
            $pembayaran->dibayar_pada = now();
            $pembayaran->nomor_struk  = self::nomorStruk($pembayaran);
        }

        $pembayaran->save();

        return $pembayaran;
    }

    // [Tugas 3] Tanya status ke Midtrans TANPA menyimpan apa pun. Penyimpanan diserahkan ke
    // PenyelesaianPesanan::catatHasil(), yang mengunci baris dan menolak perubahan ganda.
    public function statusMidtrans(Pembayaran $pembayaran): string
    {
        $data = $this->kirim('get', "/v2/{$pembayaran->midtrans_order_id}/status");

        return self::statusDari($data['transaction_status']);
    }

    // Batalkan QRIS di Midtrans (dipakai "Batalkan bagianku"), supaya QR lama tidak bisa dibayar lagi.
    // Gagal membatalkan tidak apa-apa: QR tetap mati sendiri saat batas bayar habis.
    public function batalkan(Pembayaran $pembayaran): void
    {
        if (! $pembayaran->midtrans_order_id) {
            return;
        }

        try {
            $this->kirim('post', "/v2/{$pembayaran->midtrans_order_id}/cancel");
        } catch (RuntimeException) {
            // sudah kedaluwarsa / sudah dibatalkan di Midtrans
        }
    }

    // Satu tempat yang menerjemahkan status Midtrans ke status pembayaran kita.
    // Dipakai cekStatus() dan webhook, supaya keduanya pasti sama.
    public static function statusDari(string $statusMidtrans): string
    {
        return match ($statusMidtrans) {
            'settlement', 'capture'     => Pembayaran::STATUS_LUNAS,
            'expire'                    => Pembayaran::STATUS_KEDALUWARSA,
            'cancel', 'deny', 'failure' => Pembayaran::STATUS_BATAL,
            default                     => Pembayaran::STATUS_MENUNGGU,
        };
    }

    // Nomor struk unik per tagihan. Grup punya beberapa tagihan dalam satu pesanan.
    public static function nomorStruk(Pembayaran $pembayaran): string
    {
        return 'ST-' . $pembayaran->pesanan->nomor_transaksi
            . ($pembayaran->anggota_grup_id ? '-' . $pembayaran->anggota_grup_id : '');
    }

    // Webhook asli dari Midtrans membawa signature_key =
    // SHA512(order_id + status_code + gross_amount + server key). Pihak lain tidak tahu server key,
    // jadi tidak bisa memalsukan notifikasi "lunas".
    public function tandaTanganSah(array $notifikasi): bool
    {
        $harapan = hash('sha512',
            ($notifikasi['order_id'] ?? '') . ($notifikasi['status_code'] ?? '')
            . ($notifikasi['gross_amount'] ?? '') . $this->serverKey);

        return hash_equals($harapan, (string) ($notifikasi['signature_key'] ?? ''));
    }

    // URL gambar QR dari charge terakhir (dipakai untuk simulator Sandbox).
    public function urlGambarQr(): ?string
    {
        return $this->urlGambarQr;
    }

    // Satu-satunya tempat yang berbicara langsung dengan server Midtrans.
    private function kirim(string $cara, string $alamat, array $isi = []): array
    {
        $respons = Http::withBasicAuth($this->serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->{$cara}($this->baseUrl . $alamat, $isi);

        // Balasan yang sah selalu punya transaction_status; balasan error tidak.
        if ($respons->failed() || ! $respons->json('transaction_status')) {
            throw new RuntimeException('Midtrans: ' . ($respons->json('status_message') ?? 'tidak bisa dihubungi.'));
        }

        return $respons->json();
    }

    // Utamakan URL versi 2, karena simulator Sandbox akun ini memakai versi itu.
    private function ambilUrlQr(array $actions): ?string
    {
        $daftar = collect($actions);

        return $daftar->firstWhere('name', 'generate-qr-code-v2')['url']
            ?? $daftar->firstWhere('name', 'generate-qr-code')['url']
            ?? null;
    }
}