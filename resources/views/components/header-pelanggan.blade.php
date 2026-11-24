{{-- [MAGFIRAH · Tugas 2 · M-01] Header navy halaman pelanggan (PRD 12).
     Props: judul, keterangan, merek (khusus beranda), kembali (url), keranjang (url), jumlah. --}}
@props(['judul', 'keterangan' => null, 'merek' => false, 'kembali' => null, 'keranjang' => null, 'jumlah' => 0])

<header class="rounded-b-[28px] bg-navy-800 px-4 pb-6 pt-5 text-teks-di-gelap">
    <div class="mx-auto max-w-5xl">
        <div class="flex items-center justify-between">
            @if ($kembali)
                <a href="{{ $kembali }}" class="grid size-9 place-items-center rounded-full bg-white/12" aria-label="Kembali">←</a>
            @elseif ($merek)
                <span class="text-[10px] font-bold tracking-[0.2em]">MISE TABLE</span>
            @else
                <span></span>
            @endif

            @if ($keranjang)
                <a href="{{ $keranjang }}" class="relative grid size-9 place-items-center rounded-full bg-white/12" aria-label="Keranjang">
                    🛒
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
    </div>
</header>