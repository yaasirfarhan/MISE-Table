<?php

namespace App\Http\Controllers\Penjual;

use App\Http\Controllers\Controller;
use App\Models\Lapak;
use App\Models\PesananLapak;
use App\Services\StrukService;
use App\Support\QrSvg;
use Illuminate\Http\Request;

// [Tugas 5] P-06 Struk cetak: pratinjau 58 mm + dialog cetak browser.
// Halaman ini hanya MEMBACA data. Membuka atau mencetak ulang berkali-kali tidak membuat
// transaksi baru, jadi aman dipakai untuk "cetak ulang" dari Rekap harian (P-05).
class StrukController extends Controller
{
    // Halaman asal yang boleh dipakai untuk tombol "Kembali".
    private const ASAL = [
        'kasir'   => ['penjual.kasir.index', 'Kasir'],
        'pesanan' => ['penjual.pesanan.index', 'Pesanan masuk'],
        'rekap'   => ['penjual.rekap.index', 'Rekap harian'],
    ];

    public function show(Request $request, PesananLapak $bagian, StrukService $struk)
    {
        $this->pastikanMilikSendiri($bagian);

        $asal = array_key_exists($request->query('dari'), self::ASAL) ? $request->query('dari') : 'kasir';
        [$rute, $label] = self::ASAL[$asal];

        $data = $struk->untukBagian($bagian);

        return view('penjual.struk.show', [
            'bagian'    => $bagian,
            's'         => $data,
            'qr'        => QrSvg::dari($bagian->kode_ambil, 160),
            'asal'      => $asal,
            'urlKembali' => $asal === 'rekap'
                ? route($rute, ['tanggal' => $bagian->pesanan->tanggal->toDateString()])
                : route($rute),
            'labelKembali' => $label,
            'cetakOtomatis' => $request->boolean('cetak'),
            'punyaEmail'   => filled($bagian->pesanan->email_pemesan)
                || $bagian->pesanan->pembayaran()->whereNotNull('anggota_grup_id')->exists(),
        ]);
    }

    // Kirim ulang struk ke email pemesan. Gagal kirim hanya menampilkan pesan, transaksi tetap.
    public function email(PesananLapak $bagian, StrukService $struk)
    {
        $this->pastikanMilikSendiri($bagian);

        $terkirim = $struk->kirimUlangEmail($bagian->pesanan);

        return back()->with(
            $terkirim > 0 ? 'pesan' : 'gagal',
            $terkirim > 0 ? 'Struk dikirim ke email pemesan.' : 'Struk belum bisa dikirim. Pastikan pesanan sudah lunas dan punya email.'
        );
    }

    private function pastikanMilikSendiri(PesananLapak $bagian): void
    {
        abort_unless((int) $bagian->lapak_id === (int) $this->lapakAktif()->id, 403);
    }

    private function lapakAktif(): Lapak
    {
        $lapak = auth()->user()->lapak;
        abort_unless($lapak, 403, 'Akun ini belum punya lapak.');

        return $lapak;
    }
}
