{{-- [DANI · Tugas 3 · M-07] Hasil "Cek status pembayaran". Empat keadaan:
     berhasil (pesanan diteruskan ke lapak), menunggu_lain (bagianmu lunas, anggota lain belum),
     belum (pembayaran belum masuk), batal (waktu bayar habis / semua bagian dibatalkan). --}}
@extends('layouts.pelanggan')

@section('judul', 'Status pembayaran')

@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $grup = $pesanan->keranjangGrup;
    $tampil = [
        'berhasil'      => ['Pembayaran berhasil', 'Pesananmu sudah diteruskan ke lapak.', 'bg-[#dcfce7] text-[#166534]', 'M5 12l5 5L20 7'],
        'menunggu_lain' => ['Bagianmu sudah lunas', 'Pesanan grup diteruskan ke lapak setelah semua bagian lunas atau waktu bayar habis.', 'bg-[#dcfce7] text-[#166534]', 'M5 12l5 5L20 7'],
        'belum'         => ['Pembayaran belum masuk', 'Kalau kamu sudah membayar, tunggu beberapa detik lalu cek lagi.', 'bg-[#fef3c7] text-[#92400e]', 'M12 7v5l3 3'],
        'batal'         => ['Pesanan dibatalkan', 'Waktu bayar habis sebelum ada pembayaran. Stok menu sudah dikembalikan.', 'bg-[#FFDAD6] text-merah', 'M6 6l12 12M18 6L6 18'],
    ][$keadaan];
@endphp

@section('header')
    <x-header-pelanggan lebar="max-w-md" judul="Status pembayaran" :keterangan="$pesanan->nomor_transaksi . ($grup ? ' · grup ' . $grup->kode : '')"
        :kembali="$keadaan === 'belum' ? route('pembayaran.show', $token) : route('beranda')" />
@endsection

@section('konten')
<div class="mx-auto mt-6 max-w-md pb-10">
    <section class="rounded-2xl bg-white p-6 text-center ring-1 ring-garis">
        <span class="mx-auto grid size-16 place-items-center rounded-full {{ $tampil[2] }}">
            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                @if ($keadaan === 'belum')<circle cx="12" cy="12" r="9"/>@endif
                <path d="{{ $tampil[3] }}"/>
            </svg>
        </span>
        <h2 class="mt-4 text-xl font-extrabold text-navy-900">{{ $tampil[0] }}</h2>
        <p class="mt-1 text-sm text-teks-sekunder">{{ $tampil[1] }}</p>

        @if ($keadaan === 'berhasil')
            <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Nomor antrean</p>
            <p class="text-5xl font-extrabold text-navy-900">#{{ $pesanan->nomor_antrean }}</p>
        @endif

        @if ($tagihan)
            <div class="mt-5 flex items-center justify-between rounded-xl bg-latar-2 px-4 py-3 text-sm">
                <span class="text-teks-sekunder">{{ $grup ? 'Bagian ' . $tagihan->anggota?->nama : 'Total' }}</span>
                <b>{{ $rp($tagihan->jumlah) }}</b>
            </div>
        @endif
    </section>

    @if ($grup && $semua->isNotEmpty())
        <section class="mt-4 rounded-2xl bg-white p-5 ring-1 ring-garis">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="font-bold">Status anggota</h3>
                <span class="text-xs text-teks-sekunder">{{ $semua->where('status', 'lunas')->count() }} dari {{ $semua->where('status', '!=', 'batal')->count() }} lunas</span>
            </div>
            <ul class="flex flex-col gap-2">
                @foreach ($semua as $t)
                    @php
                        [$label, $warna] = match ($t->status) {
                            'lunas' => ['Lunas', 'bg-[#dcfce7] text-[#166534]'],
                            'batal' => ['Dibatalkan', 'bg-isian text-teks-sekunder'],
                            'kedaluwarsa' => ['Kedaluwarsa', 'bg-[#FFDAD6] text-merah'],
                            default => [$t->dibayar_oleh_anggota_id ? 'Ditalangi' : 'Menunggu', 'bg-[#fef3c7] text-[#92400e]'],
                        };
                    @endphp
                    <li class="flex items-center justify-between rounded-xl bg-latar-2 px-3 py-2.5 text-sm">
                        <span>
                            <b>{{ $t->anggota?->nama }}</b>
                            @if ((int) $t->anggota_grup_id === (int) $saya?->id)<span class="text-oranye">(Kamu)</span>@endif
                            <span class="block text-xs text-teks-sekunder">{{ $rp($t->jumlah) }}</span>
                        </span>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $warna }}">{{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-5 flex flex-col gap-3">
        @if ($keadaan === 'berhasil')
            <a href="{{ route('pesanan.show', $token) }}" class="flex h-12 items-center justify-center rounded-full bg-oranye text-sm font-bold text-white">Lihat status pesanan →</a>
        @elseif ($keadaan === 'belum')
            <form method="POST" action="{{ route('pembayaran.cek', $token) }}">
                @csrf
                @if (request('tagihan'))<input type="hidden" name="tagihan" value="{{ request('tagihan') }}">@endif
                <button class="h-12 w-full rounded-full bg-navy-900 text-sm font-bold text-white"><span class="inline-flex items-center gap-2"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></svg> Cek lagi</span></button>
            </form>
            <a href="{{ route('pembayaran.show', array_filter([$token, 'tagihan' => request('tagihan')])) }}" class="flex h-12 items-center justify-center rounded-full bg-latar-2 text-sm font-bold ring-1 ring-garis">Kembali ke QR</a>
        @elseif ($keadaan === 'menunggu_lain')
            <a href="{{ route('pembayaran.show', $token) }}" class="flex h-12 items-center justify-center rounded-full bg-latar-2 text-sm font-bold ring-1 ring-garis">Lihat halaman bayar grup</a>
            <p class="text-center text-xs text-teks-sekunder">Halaman ini diperbarui otomatis.</p>
        @else
            <a href="{{ route('beranda') }}" class="flex h-12 items-center justify-center rounded-full bg-navy-900 text-sm font-bold text-white">Kembali ke menu</a>
        @endif
    </div>
</div>
@endsection

@if ($keadaan === 'menunggu_lain')
    @push('scripts')
        <script>
            // Tunggu anggota lain: begitu pesanan diteruskan/dibatalkan, muat ulang halaman ini.
            setInterval(async () => {
                try {
                    const r = await fetch(@js(route('pembayaran.status', $token)), { cache: 'no-store' });
                    if (r.ok && (await r.json()).selesai) location.reload();
                } catch (_) {}
            }, 5000);
        </script>
    @endpush
@endif
