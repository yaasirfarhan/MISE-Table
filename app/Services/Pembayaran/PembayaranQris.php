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

    // Minta Midtrans membuat QRIS, lalu catat pembayaran berstatus "menunggu".
    public function bayar(Pesanan $pesanan): Pembayaran
    {
        // order_id di Midtrans harus unik setiap kali charge,
        // jadi diberi akhiran jam supaya QRIS ulang (setelah kedaluwarsa) tidak bentrok.
        $orderId = $pesanan->nomor_transaksi . '-Q' . now()->format('His');

        $data = $this->kirim('post', '/v2/charge', [
            'payment_type'        => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $pesanan->total],
            'qris'                => ['acquirer' => 'gopay'],
            'custom_expiry'       => ['expiry_duration' => self::MASA_BERLAKU_MENIT, 'unit' => 'minute'],
        ]);

        $this->urlGambarQr = $this->ambilUrlQr($data['actions'] ?? []);

        return $pesanan->pembayaran()->create([
            'metode'                  => $this->metode(),
            'jumlah'                  => $pesanan->total,
            'status'                  => Pembayaran::STATUS_MENUNGGU,
            'midtrans_order_id'       => $orderId,
            'midtrans_transaction_id' => $data['transaction_id'] ?? null,
            'qris_string'             => $data['qr_string'] ?? null,
            'batas_bayar'             => now()->addMinutes(self::MASA_BERLAKU_MENIT),
        ]);
    }

    // Tanya Midtrans: QRIS ini sudah dibayar belum? Lalu perbarui catatannya.
    public function cekStatus(Pembayaran $pembayaran): Pembayaran
    {
        if ($pembayaran->status !== Pembayaran::STATUS_MENUNGGU) {
            return $pembayaran; // sudah final, tidak perlu tanya lagi
        }

        $data = $this->kirim('get', "/v2/{$pembayaran->midtrans_order_id}/status");

        $pembayaran->status = match ($data['transaction_status']) {
            'settlement', 'capture'     => Pembayaran::STATUS_LUNAS,
            'expire'                    => Pembayaran::STATUS_KEDALUWARSA,
            'cancel', 'deny', 'failure' => Pembayaran::STATUS_BATAL,
            default                     => Pembayaran::STATUS_MENUNGGU,
        };

        if ($pembayaran->status === Pembayaran::STATUS_LUNAS) {
            $pembayaran->dibayar_pada = now();
            $pembayaran->nomor_struk  = 'ST-' . $pembayaran->pesanan->nomor_transaksi;
        }

        $pembayaran->save();

        return $pembayaran;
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