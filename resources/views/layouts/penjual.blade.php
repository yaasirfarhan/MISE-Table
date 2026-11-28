<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') · Mise Table</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('gaya')
</head>
<body class="bg-isian font-sans text-navy-900 antialiased">
@php
    $u = auth()->user();
    $namaKantin = \App\Models\Kantin::query()->value('nama') ?? 'Kantin';
    $inisial = mb_strtoupper(collect(preg_split('/\s+/', trim($u->name)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode(''));
    $lapakSaya = $u->lapak;
    // Jumlah pesanan yang masih berjalan, untuk lencana "Pesanan masuk"
    $antre = $lapakSaya
        ? \Illuminate\Support\Facades\DB::table('pesanan_lapak')->where('lapak_id', $lapakSaya->id)->whereIn('status', ['diterima', 'dimasak', 'siap'])->count()
        : 0;

    $navPenjual = [
        ['label' => 'Pesanan masuk', 'ikon' => 'nav-pesanan', 'url' => route('penjual.pesanan.index'), 'aktif' => request()->routeIs('penjual.pesanan.*')],
        ['label' => 'Pindai QR', 'ikon' => 'nav-pindai', 'url' => route('penjual.pindai.index'), 'aktif' => request()->routeIs('penjual.pindai.*')],
        ['label' => 'Kasir', 'ikon' => 'nav-kasir', 'url' => route('penjual.kasir.index'), 'aktif' => request()->routeIs('penjual.kasir.*', 'penjual.struk*')],
        ['label' => 'Menu & stok', 'ikon' => 'nav-menu', 'url' => route('penjual.menu.index'), 'aktif' => request()->routeIs('penjual.menu.*')],
        ['label' => 'Rekap harian', 'ikon' => 'nav-rekap', 'url' => route('penjual.rekap'), 'aktif' => request()->routeIs('penjual.rekap*')],
    ];
@endphp

<div class="flex min-h-screen">
    {{-- Sidebar: tetap di layar (desktop), geser masuk lewat tombol menu (HP/tablet) --}}
    <aside id="sisi" class="fixed inset-y-0 left-0 z-40 flex h-dvh w-60 shrink-0 -translate-x-full flex-col overflow-y-auto bg-navy-800 py-4 transition-transform duration-200 print:hidden lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="px-4">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('img/ikon/logo-mise.svg') }}" alt="" class="size-9">
                <span class="text-[19px] font-extrabold tracking-[-0.01em] text-teks-di-gelap">Mise Table</span>
            </div>
            @if ($lapakSaya)
                <p class="mt-3 truncate rounded-full bg-white/10 px-3.5 py-1.5 text-[0.78rem] font-semibold text-white">Lapak {{ $lapakSaya->nomor }} · {{ $lapakSaya->nama }}</p>
            @endif
        </div>

        <nav class="mt-4 flex flex-col gap-1 px-2" aria-label="Menu penjual">
            @foreach ($navPenjual as $item)
                <a href="{{ $item['url'] }}" @if ($item['aktif']) aria-current="page" @endif
                   class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold tracking-[0.01em] {{ $item['aktif'] ? 'bg-navy-900 text-latar' : 'text-teks-redup hover:bg-white/5' }}">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        @switch($item['ikon'])
                            @case('nav-pesanan') <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/> @break
                            @case('nav-pindai') <path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/> @break
                            @case('nav-kasir') <rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/> @break
                            @case('nav-menu') <path d="M5 3l7 7M12 3L5 10M8.5 10.5V21M18 3c-2.2 1.6-3 5-2 8h2v10"/> @break
                            @case('nav-rekap') <rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 16v-4M12 16V8M16 16v-6"/> @break
                        @endswitch
                    </svg>
                    {{ $item['label'] }}
                    @if ($item['ikon'] === 'nav-pesanan' && $antre > 0)
                        <em class="ml-auto grid h-6 min-w-6 place-items-center rounded-full bg-[#5a1d06] px-1.5 text-[0.78rem] font-bold not-italic text-[#ffb59a]">{{ $antre }}</em>
                    @endif
                </a>
            @endforeach
        </nav>
    </aside>

    {{-- Tirai gelap di belakang sidebar (HP/tablet) --}}
    <div id="tirai" class="fixed inset-0 z-30 hidden bg-navy-900/50 print:hidden lg:hidden"></div>

    {{-- Area konten --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between gap-4 px-4 py-[18px] print:hidden sm:px-6">
            <button type="button" id="buka-menu" aria-label="Buka menu"
                    class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-navy-800 lg:hidden">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="ml-auto flex items-center gap-3 sm:gap-4">
                {{-- Notifikasi (belum berfungsi, sama seperti di panel pengelola) --}}
                <button type="button" aria-label="Notifikasi"
                        class="grid h-[38px] w-9 place-items-center rounded-[10px] text-navy-800 hover:bg-isian focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-oranye">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                </button>

                <span class="hidden h-9 w-px bg-[#d8d6d1] sm:block"></span>

                {{-- Profil + dropdown --}}
                <details class="relative" data-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-3.5 text-right [&::-webkit-details-marker]:hidden">
                        <span class="hidden sm:block">
                            <b class="block text-base font-bold">{{ $u->name }}</b>
                            <small class="block text-[0.8rem] font-semibold text-teks-sekunder">
                                Penjual{{ $lapakSaya ? ' · Lapak ' . $lapakSaya->nomor : '' }}
                            </small>
                        </span>
                        <i class="grid size-12 place-items-center rounded-full bg-navy-900 font-bold not-italic text-white">{{ $inisial }}</i>
                    </summary>

                    <div role="menu" class="absolute right-0 top-[calc(100%+10px)] z-30 w-60 rounded-[18px] bg-white p-2 text-left shadow-[0_18px_48px_rgba(4,12,30,0.18)]">
                        <span class="flex cursor-default items-start gap-3.5 rounded-xl px-3.5 py-3 opacity-60">
                            <svg class="mt-0.5 size-5 shrink-0 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <span>
                                <b class="block text-[0.98rem] font-semibold">Ganti kata sandi</b>
                                <small class="mt-0.5 block text-[0.82rem] leading-[1.4] text-teks-sekunder">Segera hadir</small>
                            </span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="flex w-full items-start gap-3.5 rounded-xl px-3.5 py-3 text-left hover:bg-isian">
                                <svg class="mt-0.5 size-5 shrink-0 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/></svg>
                                <span><b class="block text-[0.98rem] font-semibold">Keluar</b></span>
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="flex-1 px-4 pb-10 print:p-0 sm:px-6">
            @if (session('sukses'))
                <div class="mb-4 rounded-xl bg-[#ecfdf5] px-4 py-3 text-sm font-semibold text-[#065f46] print:hidden" role="status">{{ session('sukses') }}</div>
            @endif
            @yield('konten')
        </main>
    </div>
</div>

<script>
    // Sidebar HP/tablet: buka lewat tombol menu, tutup lewat tirai atau Esc
    const sisi = document.getElementById('sisi');
    const tirai = document.getElementById('tirai');
    const atur = (buka) => {
        sisi.classList.toggle('-translate-x-full', !buka);
        tirai.classList.toggle('hidden', !buka);
    };
    document.getElementById('buka-menu').addEventListener('click', () => atur(true));
    tirai.addEventListener('click', () => atur(false));

    // Tutup dropdown kalau klik di luar dropdown
    document.addEventListener('click', (e) => {
        document.querySelectorAll('details[data-dropdown][open]').forEach((d) => {
            if (!d.contains(e.target)) d.removeAttribute('open');
        });
    });

    // Tutup dropdown dan sidebar kalau tekan Esc
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('details[data-dropdown][open]').forEach((d) => d.removeAttribute('open'));
        atur(false);
    });
</script>
@stack('skrip')
</body>
</html>