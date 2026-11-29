{{-- [MAGFIRAH · Tugas 2 · M-01] Kartu horizontal untuk daftar Favorit di beranda.
     Wajib berada di dalam x-data="beranda(...)" karena memakai tambah() dan sibuk. --}}
@php $alasan = $menu->alasan_tidak_bisa; @endphp

<article @class(['kartu-favorit flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-garis', 'opacity-60' => $alasan])>
    <a href="{{ route('menu.show', $menu) }}" class="size-16 shrink-0 overflow-hidden rounded-xl bg-isian">
        @if ($menu->foto_url)
            <img src="{{ $menu->foto_url }}" alt="{{ $menu->nama }}" loading="lazy" class="size-full object-cover">
        @else
            <div class="grid size-full place-items-center text-xl font-extrabold text-teks-redup/40">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($menu->nama, 0, 1)) }}
            </div>
        @endif
    </a>

    <div class="min-w-0 flex-1">
        <p class="flex items-center gap-1 text-[10px] font-semibold uppercase tracking-wide text-teks-redup">
            <span>Lapak {{ $menu->lapak->nomor }}</span>
            @if ($menu->jumlah_rating > 0)
                <span class="text-bintang">★</span>
                <span class="text-navy-900">{{ number_format($menu->rating_rata, 1) }}</span>
            @endif
            {{-- atribut "terjual" hanya ada pada daftar Paling laris --}}
            @isset($menu->terjual)
                <span>· {{ $menu->terjual }} terjual</span>
            @endisset
        </p>
        <a href="{{ route('menu.show', $menu) }}" class="block truncate text-sm font-bold text-navy-900">{{ $menu->nama }}</a>
        <p class="text-sm font-extrabold text-navy-900">Rp {{ number_format($menu->harga, 0, ',', '.') }}</p>
    </div>

    @if ($alasan)
        <span class="rounded-full bg-isian px-2 py-1 text-[10px] font-semibold text-teks-redup">{{ $alasan }}</span>
    @else
        <button type="button" @click="tambah({{ $menu->id }})" :disabled="sibuk"
                class="tombol-tambah grid size-9 shrink-0 place-items-center rounded-full bg-navy-800 text-lg font-bold leading-none text-teks-di-gelap disabled:opacity-50"
                aria-label="Tambah {{ $menu->nama }}">+</button>
    @endif
</article>