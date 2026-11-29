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
  <link rel="stylesheet" href="{{ asset('css/staf.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animasi.css') }}">
  <link rel="stylesheet" href="{{ asset('css/lonceng.css') }}">
  <script defer src="{{ asset('js/lonceng.js') }}"></script>
  <script defer src="{{ asset('js/animasi.js') }}"></script>
  @stack('skrip')
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</head>
<body @if (auth()->user()?->adalahPenjual()) class="peran-penjual" @endif>
@php
    $u = auth()->user();
    $namaKantin = \App\Models\Kantin::query()->value('nama') ?? 'Kantin';
    $lapakSaya = $u->adalahPenjual() ? \App\Models\Lapak::query()->where('penjual_id', $u->id)->first(['id', 'nomor', 'nama']) : null;
    $antre = $lapakSaya ? \Illuminate\Support\Facades\DB::table('pesanan_lapak')->where('lapak_id', $lapakSaya->id)->whereIn('status', ['diterima', 'dimasak', 'siap'])->count() : 0;
    $inisial = mb_strtoupper(collect(preg_split('/\s+/', trim($u->name)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode(''));
    $menu = $u->adalahPengelola()
        ? [['Laporan kantin', route('pengelola.laporan'), 'pengelola/laporan*', 'chart'],
           ['Kelola lapak', route('pengelola.lapak.index'), 'pengelola/lapak*', 'store'],
           ['Pengaturan', route('pengelola.pengaturan'), 'pengelola/pengaturan*', 'gear']]
        : [['Pesanan masuk', url('/penjual/pesanan'), 'penjual/pesanan*', 'list'],
           ['Pindai QR', url('/penjual/pindai'), 'penjual/pindai*', 'scan'],
           ['Kasir', url('/penjual/kasir'), 'penjual/kasir*', 'cash'],
           ['Menu & stok', url('/penjual/menu'), 'penjual/menu*', 'utensils'],
           ['Rekap harian', url('/penjual/rekap'), 'penjual/rekap*', 'chart']];
@endphp

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-logo" viewBox="0 0 24 24"><path d="M5 9V6a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"/><path d="M3 9h18v3H3z"/><path d="M5 12v7M19 12v7M8 12v3M16 12v3"/></symbol>
  <symbol id="i-chart" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 16v-4M12 16V8M16 16v-6"/></symbol>
  <symbol id="i-store" viewBox="0 0 24 24"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-3 3 3 3 0 0 1-3-3 3 3 0 0 1-3 3 3 3 0 0 1-3-3 3 3 0 0 1-3 3 3 3 0 0 1-3-3z"/><path d="M5 14v6h14v-6"/></symbol>
  <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/></symbol>
  <symbol id="i-list" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></symbol>
  <symbol id="i-scan" viewBox="0 0 24 24"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/></symbol>
  <symbol id="i-cash" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></symbol>
  <symbol id="i-utensils" viewBox="0 0 24 24"><path d="M5 3l7 7M12 3L5 10M8.5 10.5V21M18 3c-2.2 1.6-3 5-2 8h2v10"/></symbol>
  <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></symbol>
  <symbol id="i-building" viewBox="0 0 24 24"><path d="M4 21V4h10v17M14 9h6v12M8 8h2M8 12h2M8 16h2M3 21h18"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12M7 11l5 5 5-5M4 21h16"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="M12 3l2.4 1.8 3-.2 1 2.8 2.4 1.8-.9 2.9.9 2.9-2.4 1.8-1 2.8-3-.2L12 21l-2.4-1.8-3 .2-1-2.8-2.4-1.8.9-2.9-.9-2.9 2.4-1.8 1-2.8 3 .2z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></symbol>
  <symbol id="i-ok" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.8v.1"/></symbol>
  <symbol id="i-useralert" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0M19 5v4M19 12v.01"/></symbol>
  <symbol id="i-more" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
  <symbol id="i-reset" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></symbol>
  <symbol id="i-report" viewBox="0 0 24 24"><path d="M4 4v16h16"/><path d="M9 16v-5M13 16V8M17 16v-3"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
  <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/></symbol>
</svg>

<div class="app" x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
  <aside class="side" x-bind:class="{ buka: menu }">
    <div class="logo"><i><svg class="ic"><use href="#i-logo"/></svg></i>Mise Table</div>
    @if ($lapakSaya)<p class="chip-lapak">Lapak {{ $lapakSaya->nomor }} · {{ $lapakSaya->nama }}</p>@endif
    <nav class="nav" aria-label="Menu utama">
      @foreach ($menu as [$label, $href, $pola, $ikon])
        <a href="{{ $href }}" @class(['on' => request()->is($pola)]) @if (request()->is($pola)) aria-current="page" @endif>
          <svg class="ic"><use href="#i-{{ $ikon }}"/></svg>{{ $label }}@if ($ikon === 'list' && $antre > 0)<em class="lencana">{{ $antre }}</em>@endif
        </a>
      @endforeach
    </nav>
  </aside>
  <div class="tirai" x-show="menu" x-cloak x-transition.opacity x-on:click="menu = false"></div>

  <div class="main">
    <header class="top">
      <div class="kiri">
        <button type="button" class="burger" x-on:click="menu = true" aria-label="Buka menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        @if ($u->adalahPengelola())
        <div class="crumb">
        <svg class="ic"><use href="#i-building"/></svg>{{ $namaKantin }}<span>/</span><b>{{ $u->adalahPengelola() ? 'Panel Pengelola' : 'Panel Penjual' }}</b>
      </div>
        @endif
      </div>

      <div class="akun" x-data="{ o: false }" x-on:click.outside="o = false" x-on:keydown.escape.window="o = false">
        <x-lonceng />
        <span class="garis-v"></span>
        <button type="button" class="profil" x-on:click="o = !o" x-bind:aria-expanded="o" aria-haspopup="menu">
          <span><b>{{ $u->name }}</b><small>{{ $u->adalahPengelola() ? 'Pengelola '.$namaKantin : 'Penjual'.($lapakSaya ? ' · Lapak '.$lapakSaya->nomor : '') }}</small></span>
          <i class="avatar">{{ $inisial }}</i>
        </button>
        <div class="pop kecil" x-show="o" x-cloak x-transition.opacity role="menu">
          <a class="it" href="{{ route('akun.sandi') }}" role="menuitem"><svg class="ic"><use href="#i-lock"/></svg><span><b>Ganti kata sandi</b></span></a>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="it" type="submit" role="menuitem"><svg class="ic"><use href="#i-logout"/></svg><span><b>Keluar</b></span></button>
          </form>
        </div>
      </div>
    </header>

    <main class="content">
      @if (session('sukses'))
        <div class="flash" role="status">{{ session('sukses') }}</div>
      @endif
      @yield('isi')
    </main>
  </div>
</div>
</body>
</html>