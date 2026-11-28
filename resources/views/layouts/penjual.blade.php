<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · Mise Table</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-isian font-sans text-navy-900 antialiased">
@php
    // Halaman struk (P-06) menyalakan menu asal pembukanya: kasir, pesanan, atau rekap.
    $asalStruk = request()->routeIs('penjual.struk.*') ? (request('dari') ?: 'kasir') : null;
    $navPenjual = [
        ['label' => 'Pesanan masuk', 'ikon' => 'nav-pesanan', 'url' => route('penjual.pesanan.index'), 'aktif' => request()->routeIs('penjual.pesanan.*') || $asalStruk === 'pesanan'],
        ['label' => 'Pindai QR', 'ikon' => 'nav-pindai', 'url' => route('penjual.pindai.index'), 'aktif' => request()->routeIs('penjual.pindai.*')],
        ['label' => 'Kasir', 'ikon' => 'nav-kasir', 'url' => route('penjual.kasir.index'), 'aktif' => request()->routeIs('penjual.kasir.*') || $asalStruk === 'kasir'],
        ['label' => 'Menu & stok', 'ikon' => 'nav-menu', 'url' => route('penjual.menu.index'), 'aktif' => request()->routeIs('penjual.menu.*')],
        ['label' => 'Rekap harian', 'ikon' => 'nav-rekap', 'url' => route('penjual.rekap.index'), 'aktif' => request()->routeIs('penjual.rekap.*') || $asalStruk === 'rekap'],
    ];
    $u = auth()->user();
    $namaKantin = \App\Models\Kantin::query()->value('nama') ?? 'Kantin';
    $inisial = mb_strtoupper(collect(preg_split('/\s+/', trim($u->name)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode(''));
    $lapakSaya = $u->lapak;
@endphp

<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="sticky top-0 flex h-screen w-60 shrink-0 flex-col bg-navy-800 py-4">
        <div class="px-4">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('img/ikon/logo-mise.svg') }}" alt="" class="size-9">
                <span class="text-[19px] font-extrabold tracking-[-0.01em] text-teks-di-gelap">Mise Table</span>
            </div>
        </div>

        <nav class="mt-4 flex flex-col gap-1 px-2">
            @foreach ($navPenjual as $item)
                <a href="{{ $item['url'] }}"
                   class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold tracking-[0.01em] {{ $item['aktif'] ? 'bg-navy-900 text-latar' : 'text-teks-redup hover:bg-white/5' }}">
                    {{-- Semua ikon dibuat putih (brightness-0 invert); yang tidak aktif diredupkan supaya sewarna teks. --}}
                    <img src="{{ asset('img/ikon/' . $item['ikon'] . '.svg') }}" alt="" class="size-4 brightness-0 invert {{ $item['aktif'] ? '' : 'opacity-50' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </aside>

    {{-- Area konten --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between gap-4 px-6 py-[18px]">
            {{-- Breadcrumb --}}
            <div class="flex items-center gap-2 text-sm font-medium text-teks-sekunder">
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V4h10v17M14 9h6v12M8 8h2M8 12h2M8 16h2M3 21h18"/></svg>
                {{ $namaKantin }}
                <span class="text-teks-redup">/</span>
                <b class="font-semibold text-navy-900">Panel Penjual</b>
            </div>

            <div class="flex items-center gap-4">
                {{-- Notifikasi (belum berfungsi, sama seperti di panel pengelola) --}}
                <button type="button" aria-label="Notifikasi"
                        class="grid h-[38px] w-9 place-items-center rounded-[10px] text-navy-800 hover:bg-isian focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-oranye">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                </button>

                <span class="h-9 w-px bg-[#d8d6d1]"></span>

                {{-- Profil + dropdown --}}
                <details class="relative" data-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-3.5 text-right [&::-webkit-details-marker]:hidden">
                        <span>
                            <b class="block text-base font-bold">{{ $u->name }}</b>
                            <small class="block text-[0.8rem] font-semibold text-teks-sekunder">
                                Penjual{{ $lapakSaya ? ' · Lapak ' . $lapakSaya->nomor : '' }}
                            </small>
                        </span>
                        <i class="grid size-12 place-items-center rounded-full bg-navy-900 font-bold not-italic text-white">{{ $inisial }}</i>
                    </summary>

                    <div role="menu" class="absolute right-0 top-[calc(100%+10px)] z-30 w-60 rounded-[18px] bg-white p-2 text-left shadow-[0_18px_48px_rgba(4,12,30,0.18)]">
                        <a href="{{ route('akun.sandi') }}" role="menuitem" class="flex items-start gap-3.5 rounded-xl px-3.5 py-3 hover:bg-isian">
                            <svg class="mt-0.5 size-5 shrink-0 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            <span><b class="block text-[0.98rem] font-semibold">Ganti kata sandi</b></span>
                        </a>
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

        <main class="flex-1 px-6 pb-10">
            @yield('konten')
        </main>
    </div>
</div>
</body>
    <script>
        // Tutup dropdown kalau klik di luar dropdown
        document.addEventListener('click', (e) => {
            document.querySelectorAll('details[data-dropdown][open]').forEach((d) => {
                if (!d.contains(e.target)) d.removeAttribute('open');
            });
        });

        // Tutup dropdown kalau tekan Esc
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('details[data-dropdown][open]').forEach((d) => d.removeAttribute('open'));
        });
    </script>
</body>
</html>