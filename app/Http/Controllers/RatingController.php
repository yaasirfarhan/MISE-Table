<?php

namespace App\Http\Controllers;

use App\Services\RatingGagal;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// [MAGFIRAH · Tugas 2 · M-09] Halaman rating menu pelanggan, dibuka lewat token pesanan (sama seperti M-08).
// Token salah = 404. Aturan rating (item selesai, satu kali per item) dijaga RatingService di server.
class RatingController extends Controller
{
    // [MAGFIRAH · M-09] Tampilkan form rating untuk semua item pesanan.
    public function show(string $token, RatingService $rating)
    {
        $pesanan = $this->pesanan($token);
        $items = $rating->itemPesanan($pesanan->id);

        return view('pelanggan.rating', [
            'pesanan' => $pesanan,
            'items' => $items,
            'token' => $token,
            'adaYangBisaDinilai' => $items->contains('bisa_dinilai', true),
        ]);
    }

    // [MAGFIRAH · M-09] Simpan rating. Hanya menu yang diberi bintang yang dikirim; tiap menu
    // disimpan sendiri-sendiri, jadi satu menu yang ditolak tidak membatalkan yang lain.
    public function simpan(Request $request, string $token, RatingService $rating)
    {
        $pesanan = $this->pesanan($token);

        $data = $request->validate([
            'ratings' => ['required', 'array'],
            'ratings.*.bintang' => ['nullable', 'integer', 'between:1,5'],
            'ratings.*.tag' => ['nullable', 'array'],
            'ratings.*.tag.*' => ['string', Rule::in(RatingService::semuaTag())],
            'ratings.*.catatan' => ['nullable', 'string', 'max:200'],
        ], [
            'ratings.required' => 'Pilih bintang untuk minimal satu menu.',
            'ratings.*.bintang.between' => 'Bintang harus antara 1 dan 5.',
            'ratings.*.catatan.max' => 'Catatan maksimal 200 karakter.',
        ]);

        $dikirim = collect($data['ratings'])->filter(fn ($r) => ! empty($r['bintang']));
        if ($dikirim->isEmpty()) {
            return back()->withInput()->withErrors(['ratings' => 'Pilih bintang untuk minimal satu menu.']);
        }

        $berhasil = 0;
        $galat = [];
        foreach ($dikirim as $itemId => $r) {
            try {
                $rating->simpan($pesanan->id, (int) $itemId, (int) $r['bintang'], $r['tag'] ?? [], $r['catatan'] ?? null);
                $berhasil++;
            } catch (RatingGagal $e) {
                $galat[] = $e->getMessage();
            }
        }

        $kembali = redirect()->route('rating.show', $token);
        if ($berhasil > 0) {
            $kembali->with('status', $berhasil === 1 ? 'Terima kasih! Ratingmu terkirim.' : "Terima kasih! {$berhasil} rating terkirim.");
        }
        if ($galat) {
            $kembali->withInput()->withErrors(['ratings' => $galat]);
        }

        return $kembali;
    }

    // [MAGFIRAH · M-09] Cari pesanan lewat token. Tidak ada = 404. Email tidak dikirim ke tampilan.
    private function pesanan(string $token): object
    {
        $pesanan = DB::table('pesanan')->where('token_akses', $token)->first();
        abort_if($pesanan === null, 404);
        unset($pesanan->email_pemesan);

        return $pesanan;
    }
}