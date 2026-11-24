<?php

namespace Tests\Concerns;

use App\Models\Menu;
use App\Services\Checkout\CheckoutSolo;
use Illuminate\Support\Facades\DB;

// [MAGFIRAH · Tugas 2 · M-08 & M-09] Pembantu test: membuat pesanan lewat CheckoutSolo lalu
// menggeser statusnya seperti yang akan dilakukan pembayaran (Dani) dan penjual (Fahry).
trait MembuatPesananUji
{
    // Nomor antrean uji dibuat tinggi agar tidak bentrok dengan data buatan tangan
    // (kolom unik kantin + tanggal + nomor_antrean).
    private int $antreanUji = 900;

    protected function menuUji(string $nama): Menu
    {
        return Menu::query()->where('nama', $nama)->firstOrFail();
    }

    // $isi = [['Nasi Ayam Goreng', 2, 'catatan'], ['Es Teh Manis', 1]]
    protected function buatPesanan(array $isi, string $nama = 'Nadia'): object
    {
        $baris = collect($isi)->map(fn ($i) => [
            'menu_id' => $this->menuUji($i[0])->id,
            'jumlah' => $i[1],
            'catatan' => $i[2] ?? '',
        ])->all();

        return app(CheckoutSolo::class)->proses([
            'nama' => $nama,
            'email' => 'nadia@mise.test',
            'baris' => $baris,
        ]);
    }

    // Pembayaran lunas dan pesanan diteruskan ke semua lapak (status Diterima, dapat nomor antrean).
    protected function lunas(object $pesanan): void
    {
        DB::table('pembayaran')->where('pesanan_id', $pesanan->id)
            ->update(['status' => 'lunas', 'dibayar_pada' => now()]);
        DB::table('pesanan')->where('id', $pesanan->id)
            ->update(['status' => 'diteruskan', 'nomor_antrean' => ++$this->antreanUji, 'diteruskan_pada' => now()]);
        DB::table('pesanan_lapak')->where('pesanan_id', $pesanan->id)
            ->update(['status' => 'diterima', 'diterima_pada' => now()]);
    }

    protected function ubahBagian(object $pesanan, int $nomorLapak, array $ubah): void
    {
        $lapakId = DB::table('lapak')->where('nomor', $nomorLapak)->value('id');
        DB::table('pesanan_lapak')->where('pesanan_id', $pesanan->id)->where('lapak_id', $lapakId)->update($ubah);
    }

    protected function selesaikan(object $pesanan, int $nomorLapak): void
    {
        $this->ubahBagian($pesanan, $nomorLapak, [
            'status' => 'selesai', 'kode_dipakai_pada' => now(), 'selesai_pada' => now(),
        ]);
    }

    protected function kodeAmbil(object $pesanan, int $nomorLapak): string
    {
        $lapakId = DB::table('lapak')->where('nomor', $nomorLapak)->value('id');

        return (string) DB::table('pesanan_lapak')
            ->where('pesanan_id', $pesanan->id)->where('lapak_id', $lapakId)->value('kode_ambil');
    }

    protected function itemId(object $pesanan, string $namaMenu): int
    {
        return (int) DB::table('item_pesanan as ip')
            ->join('pesanan_lapak as pl', 'pl.id', '=', 'ip.pesanan_lapak_id')
            ->where('pl.pesanan_id', $pesanan->id)
            ->where('ip.nama_menu', $namaMenu)
            ->value('ip.id');
    }
}