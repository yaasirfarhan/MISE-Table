<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\Pembayaran\PembayaranQris;
use App\Services\Pembayaran\PenyelesaianPesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * [DANI · Tugas 3] Notifikasi pembayaran dari Midtrans (HTTP notification / webhook).
 *
 * Urutan pemeriksaan:
 *  1. signature_key cocok   → notifikasi benar dari Midtrans (bukan dipalsukan pelanggan),
 *  2. order_id dikenal      → identitas transaksi milik kita,
 *  3. gross_amount sama     → nominal tidak diubah,
 *  4. catatHasil()          → hanya tagihan "menunggu" yang berubah, jadi notifikasi yang
 *                              dikirim ulang Midtrans tidak menggandakan pesanan/email/stok.
 * Controller ini invokable (satu method __invoke) karena hanya punya satu tugas.
 */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, PenyelesaianPesanan $penyelesaian): JsonResponse
    {
        $data = $request->all();

        try {
            $sah = (new PembayaranQris())->tandaTanganSah($data);
        } catch (RuntimeException) {
            return response()->json(['pesan' => 'Server key belum diatur.'], 500);
        }

        if (! $sah) {
            return response()->json(['pesan' => 'Tanda tangan tidak valid.'], 403);
        }

        $pembayaran = Pembayaran::where('midtrans_order_id', (string) ($data['order_id'] ?? ''))->first();
        if (! $pembayaran) {
            return response()->json(['pesan' => 'Transaksi tidak dikenal.'], 404);
        }

        if ((int) round((float) ($data['gross_amount'] ?? 0)) !== (int) $pembayaran->jumlah) {
            report(new RuntimeException("Nominal Midtrans tidak cocok untuk {$pembayaran->midtrans_order_id}."));

            return response()->json(['pesan' => 'Nominal tidak cocok.'], 422);
        }

        $penyelesaian->catatHasil($pembayaran, PembayaranQris::statusDari((string) ($data['transaction_status'] ?? '')));

        // 200 = Midtrans berhenti mengirim ulang notifikasi ini.
        return response()->json(['pesan' => 'OK']);
    }
}
