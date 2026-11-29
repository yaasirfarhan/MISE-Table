{{-- [MAGFIRAH · Tugas 2 · M-01] Kartu satu menu di grid beranda.
     Tombol "+" baru berfungsi di Langkah 4 (keranjang session). --}}
@php
    $alasan = $menu->alasan_tidak_bisa;
    $menipis = ! $alasan && $menu->stokMenipis(); // method milik model Menu (Fahry/Tugas 1)
@endphp

<article @class(['kartu-menu overflow-hidden rounded-2xl bg-white ring-1 ring-garis', 'opacity-60' => $alasan])>
    {{-- [MAGFIRAH · M-03] Foto menu menuju halaman detail --}}
    <a href="{{ route('menu.show', $menu) }}" class="relative block aspect-[4/3] bg-isian">
        @if ($menu->foto_url)
            <img src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}" loading="lazy" class="size-full object-cover">
        @else
            {{-- Placeholder bila menu belum punya foto --}}
            <div class="grid size-full place-items-center text-4xl font-extrabold text-teks-redup/40">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($menu->nama, 0, 1)) }}
            </div>
        @endif

        @if ($menipis)
            <span class="absolute left-2 top-2 rounded-full bg-oranye px-2 py-0.5 text-[10px] font-bold text-white">Sisa {{ $menu->stok }}</span>
        @endif

        @if ($alasan)
            <span class="absolute inset-0 grid place-items-center">
                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-navy-900">{{ $alasan }}</span>
            </span>
        @endif
    </a>

    <div class="p-3">
        {{-- [MAGFIRAH · M-03] Nama menu menuju halaman detail --}}
        <a href="{{ route('menu.show', $menu) }}">
            <h3 class="truncate text-sm font-bold text-navy-900">{{ $menu->nama }}</h3>
        </a>
        @if ($menu->deskripsi)
            <p class="truncate text-xs text-teks-redup">{{ $menu->deskripsi }}</p>
        @endif
        @if ($menu->jumlah_rating > 0)
            <p class="mt-0.5 text-[11px] font-semibold text-teks-sekunder">
                <span class="text-bintang">★</span> {{ number_format($menu->rating_rata, 1) }}
            </p>
        @endif

        <div class="mt-2 flex items-center justify-between">
            <span class="text-sm font-extrabold text-navy-900">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>

            @if ($alasan)
                <span class="grid size-8 place-items-center rounded-lg bg-isian text-teks-redup" aria-label="{{ $alasan }}">⊘</span>
            @else
               {{-- [MAGFIRAH · M-01] Tombol tambah: memanggil tambah() milik komponen Alpine 'beranda' --}}
                <button type="button" @click="tambah({{ $menu->id }})" :disabled="sibuk"
                        class="tombol-tambah grid size-8 place-items-center rounded-lg bg-navy-800 text-lg font-bold leading-none text-teks-di-gelap disabled:opacity-50"
                        aria-label="Tambah {{ $menu->nama }}">+</button>
            @endif
        </div>
    </div>
</article>