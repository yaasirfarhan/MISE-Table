{{-- [MAGFIRAH · Tugas 2 · M-03] Halaman Detail menu (mengikuti frame M-03 HP dan Desktop). --}}
@extends('layouts.pelanggan')

@section('judul', $menu->nama)

@section('header')
    <x-header-pelanggan judul="Detail menu"
        :keterangan="'Lapak '.$lapak->nomor.' · '.$lapak->nama"
        :kembali="route('beranda')"
        :keranjang="route('keranjang.index')"
        :jumlah="$ringkasan['jumlah']" />
@endsection

@section('konten')
@php
    $alasan = $menu->alasan_tidak_bisa;                  // lapak tutup / tidak tersedia / habis
    $penuh = ! $alasan && $sisaBisaDitambah <= 0;        // stok semua sudah ada di keranjang
    $nonaktif = $alasan || $penuh;
@endphp

<div class="mt-4 grid gap-4 md:grid-cols-2">

    {{-- [MAGFIRAH · M-03] Foto menu (placeholder bila belum ada foto) --}}
    <div class="aspect-[4/3] overflow-hidden rounded-3xl bg-isian">
        @if ($menu->foto_url)
            <img src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}" class="size-full object-cover">
        @else
            <div class="grid size-full place-items-center text-6xl font-extrabold text-teks-redup/40">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($menu->nama, 0, 1)) }}
            </div>
        @endif
    </div>

    {{-- [MAGFIRAH · M-03] Kartu info + form tambah ke keranjang --}}
    <form method="POST" action="{{ route('keranjang.tambah') }}"
          x-data="{ jumlah: 1, catatan: @js(old('catatan', '')), harga: {{ (int) $menu->harga }}, maks: {{ $maks }},
                    rupiah(n) { return 'Rp ' + Number(n).toLocaleString('id-ID') } }"
          class="rounded-3xl bg-teks-sekunder p-5 text-teks-di-gelap">
        @csrf
        <input type="hidden" name="menu_id" value="{{ $menu->id }}">
        <input type="hidden" name="jumlah" :value="jumlah">

        <p class="text-[10px] font-bold uppercase tracking-wide text-oranye-muda">
            Lapak {{ $lapak->nomor }} · {{ $lapak->nama }}
        </p>
        <h2 class="mt-1 text-2xl font-extrabold">{{ $menu->nama }}</h2>

        <div class="mt-2 flex flex-wrap gap-2 text-[11px] font-semibold">
            <span class="rounded-full bg-white/15 px-3 py-1">
                @if ($menu->jumlah_rating > 0)
                    <span class="text-bintang">★</span> {{ number_format($menu->rating_rata, 1) }} ({{ $menu->jumlah_rating }} rating)
                @else
                    Belum ada rating
                @endif
            </span>
            @if ($alasan)
                <span class="rounded-full bg-white px-3 py-1 text-navy-900">{{ $alasan }}</span>
            @else
                <span class="rounded-full bg-white/15 px-3 py-1">Sisa {{ $menu->stok }} porsi</span>
            @endif
        </div>

        @if ($menu->deskripsi)
            <p class="mt-3 text-sm text-teks-di-gelap/90">{{ $menu->deskripsi }}</p>
        @endif

        {{-- Pesan galat dari server (stok, lapak tutup, catatan terlalu panjang, dan sebagainya) --}}
        @if ($errors->any())
            <div role="alert" class="mt-4 rounded-xl bg-oranye-muda px-3 py-2 text-xs font-semibold text-merah">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($sudahDiKeranjang > 0)
            <p class="mt-3 text-[11px] text-teks-di-gelap/80">{{ $sudahDiKeranjang }} porsi menu ini sudah ada di keranjangmu.</p>
        @endif

        {{-- [MAGFIRAH · M-03] Catatan untuk penjual, maksimal 120 karakter --}}
        <label for="catatan" class="mt-4 flex justify-between text-[11px] font-bold uppercase tracking-wide">
            <span>Catatan untuk penjual</span>
            <span><span x-text="catatan.length"></span>/120</span>
        </label>
        <textarea id="catatan" name="catatan" rows="3" maxlength="120" x-model="catatan"
                  placeholder="Contoh: tanpa daun bawang, kuah dipisah"
                  class="mt-1 w-full rounded-xl border-0 bg-latar p-3 text-sm text-navy-900 placeholder:text-teks-redup"></textarea>

        {{-- [MAGFIRAH · M-03] Jumlah dan tombol tambah (satu-satunya tombol oranye di halaman) --}}
        <div class="mt-4 flex items-center gap-3">
            <div @class(['flex items-center gap-3 rounded-full bg-navy-900 px-3 py-2', 'opacity-50' => $nonaktif])>
                <button type="button" @click="jumlah = Math.max(1, jumlah - 1)" @disabled($nonaktif)
                        class="px-1 text-lg leading-none" aria-label="Kurangi jumlah">−</button>
                <span class="w-6 text-center text-sm font-bold" x-text="jumlah"></span>
                <button type="button" @click="jumlah = Math.min(maks, jumlah + 1)" @disabled($nonaktif)
                        class="px-1 text-lg leading-none" aria-label="Tambah jumlah">+</button>
            </div>

            <button type="submit" @disabled($nonaktif)
                    class="flex-1 rounded-full bg-oranye px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-50">
                @if ($alasan)
                    {{ $alasan }}
                @elseif ($penuh)
                    Stok sudah di keranjang
                @else
                    <span x-text="'Tambah · ' + rupiah(jumlah * harga)"></span>
                @endif
            </button>
        </div>
    </form>
</div>
@endsection