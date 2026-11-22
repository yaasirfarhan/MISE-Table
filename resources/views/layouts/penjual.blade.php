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
    $navPenjual = [
        ['label' => 'Pesanan masuk', 'ikon' => 'nav-pesanan', 'url' => '#', 'aktif' => request()->routeIs('penjual.pesanan.*')],
        ['label' => 'Pindai QR', 'ikon' => 'nav-pindai', 'url' => '#', 'aktif' => request()->routeIs('penjual.pindai.*')],
        ['label' => 'Kasir', 'ikon' => 'nav-kasir', 'url' => '#', 'aktif' => request()->routeIs('penjual.kasir.*')],
        ['label' => 'Menu & stok', 'ikon' => 'nav-menu', 'url' => route('penjual.menu.index'), 'aktif' => request()->routeIs('penjual.menu.*')],
        ['label' => 'Rekap harian', 'ikon' => 'nav-rekap', 'url' => '#', 'aktif' => request()->routeIs('penjual.rekap.*')],
    ];
    $namaPengguna = auth()->user()?->name ?? ($lapak->penjual->name ?? 'Penjual');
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
                    <img src="{{ asset('img/ikon/' . $item['ikon'] . '.svg') }}" alt="" class="size-4">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </aside>

    {{-- Area konten --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-end px-6">
            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-sm font-semibold leading-[18px]">{{ $namaPengguna }}</p>
                    <p class="text-[11px] font-bold leading-[14px] tracking-[0.04em] text-teks-sekunder">
                        Penjual{{ isset($lapak) ? ' · Lapak ' . $lapak->nomor : '' }}
                    </p>
                </div>
                <span class="flex size-8 items-center justify-center rounded-full bg-navy-900">
                    <img src="{{ asset('img/ikon/akun.svg') }}" alt="" class="size-3">
                </span>
            </div>
        </header>

        <main class="flex-1 px-6 pb-10">
            @yield('konten')
        </main>
    </div>
</div>
</body>
</html>