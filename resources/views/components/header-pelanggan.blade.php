{{-- [MAGFIRAH · Tugas 2 · M-01] Header navy halaman pelanggan (PRD 12).
     Props: judul, keterangan, merek (khusus beranda), kembali (url), keranjang (url), jumlah,
     lebar (kelas max-w isi header, supaya sejajar dengan konten halaman yang lebih sempit).
     Slot: isi bebas di bawah judul (misal kode grup); slot 'kanan' untuk elemen di pojok kanan atas. --}}
@props(['judul', 'keterangan' => null, 'merek' => false, 'kembali' => null, 'keranjang' => null, 'jumlah' => 0, 'lebar' => 'max-w-5xl'])

<header class="hdr-pelanggan rounded-b-[28px] bg-navy-800 px-4 pb-6 pt-5 text-teks-di-gelap">
    <div class="mx-auto {{ $lebar }}">
        <div class="flex items-center justify-between">
            @if ($kembali)
                <a href="{{ $kembali }}" class="grid size-9 place-items-center rounded-full bg-white/12" aria-label="Kembali">←</a>
            @elseif ($merek)
                <span class="text-[10px] font-bold tracking-[0.2em]">MISE TABLE</span>
            @else
                <span></span>
            @endif

            @isset($kanan)
                {{ $kanan }}
            @endisset

            @if ($keranjang)
                <a href="{{ $keranjang }}" class="relative grid size-9 place-items-center rounded-full bg-white/12" aria-label="Keranjang">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    @if ($jumlah > 0)
                        <span class="absolute -right-1 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-oranye px-1 text-[9px] font-bold text-white">{{ $jumlah }}</span>
                    @endif
                </a>
            @endif
        </div>

        <h1 class="mt-4 text-2xl font-extrabold">{{ $judul }}</h1>
        @if ($keterangan)
            <p class="mt-1 text-xs text-teks-di-gelap/70">{{ $keterangan }}</p>
        @endif

        {{ $slot }}
    </div>
</header>